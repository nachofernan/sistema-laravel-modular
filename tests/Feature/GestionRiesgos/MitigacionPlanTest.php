<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Modal\DetallePlan;
use App\Livewire\GestionRiesgos\PlanAccion\Index\Search as PlanAccionSearch;
use App\Livewire\GestionRiesgos\PlanAccion\Show\GestionTareas;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionControles;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionPlanes;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use App\Services\GestionRiesgos\EvaluacionPlan;
use Database\Factories\GestionRiesgos\PlanAccionFactory;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cubre las reglas de mitigación del residual y el gestionado (D-088):
 * 1) Sólo los controles en estado "aprobado" descuentan mitigación (del residual).
 * 2) El avance del plan promedia sólo las tareas aprobadas; las tareas en estado
 *    "borrado" quedan fuera del plan (no cuentan ni se muestran).
 * 3) Un plan aprobado reduce impacto y probabilidad según su valoración (la
 *    final si existe, si no la estimada, D-050), en proporción a su avance y
 *    hacia abajo (D-037), con tope en lo que dejaron los controles en cada eje.
 *    Bajan el gestionado, no el residual.
 */
#[Group('gestionriesgos-planes')]
class MitigacionPlanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
    }

    private function tareaConEstado(int $porcentaje, string $estado): Tarea
    {
        return Tarea::factory()->create([
            'porcentaje_avance' => $porcentaje,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ]);
    }

    /**
     * Plan aprobado, valorado en $impacto / $probabilidad, con una única tarea
     * aprobada al porcentaje dado.
     */
    private function planCon(int $porcentaje, int $impacto = 6, int $probabilidad = 0): PlanAccion
    {
        $plan = PlanAccion::factory()->valorado($impacto, $probabilidad)->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach($this->tareaConEstado($porcentaje, 'aprobado'));

        return $plan;
    }

    private function controlAprobado(int $valor = 5): Control
    {
        return Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => $valor]);
    }

    // -------------------------------------------------------
    // Regla 3 — mitigación de planes, por eje (D-050)
    // -------------------------------------------------------

    #[Test]
    public function el_plan_reduce_dos_puntos_por_cada_si_en_su_eje()
    {
        $evaluacion = PlanAccionFactory::evaluacion(6, 4);

        $this->assertSame(3, array_sum($evaluacion['impacto']));
        $this->assertSame(['impacto' => 6, 'probabilidad' => 4], EvaluacionPlan::calcular($evaluacion));
        $this->assertSame(['impacto' => 0, 'probabilidad' => 0], EvaluacionPlan::calcular(null));
    }

    #[Test]
    public function un_plan_al_100_descuenta_su_reduccion_del_valor_gestionado()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $riesgo->planesAccion()->attach($this->planCon(100, 4, 2));

        $this->assertEquals(16, $riesgo->fresh()->valor_total);
        $this->assertEquals(16, $riesgo->fresh()->valor_residual);   // el plan no toca el residual
        $this->assertEquals(10, $riesgo->fresh()->valor_gestionado); // 16 - 4 - 2
    }

    #[Test]
    public function un_plan_mitiga_por_eje_hasta_el_valor_de_cada_eje()
    {
        // El ejemplo del cliente: imp 5 / prob 5, un plan que reduce 8 de impacto y 2 de probabilidad.
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 5]);
        $riesgo->planesAccion()->attach($this->planCon(100, 8, 2));

        $riesgo = $riesgo->fresh();
        $this->assertEquals(7, $riesgo->mitigacion_planes); // 5 (tope de impacto) + 2
        $this->assertEquals(3, $riesgo->valor_gestionado);  // 0 de impacto + 3 de probabilidad
    }

    #[Test]
    public function dos_planes_que_superan_un_eje_quedan_topeados_en_ese_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 5]);
        $riesgo->planesAccion()->attach([$this->planCon(100, 4, 0)->id, $this->planCon(100, 4, 2)->id]);

        $this->assertEquals(7, $riesgo->fresh()->mitigacion_planes); // impacto 4 + 4 topeado en 5, probabilidad 2
    }

    #[Test]
    public function un_plan_al_80_reduce_cada_eje_en_proporcion_hacia_abajo()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $plan = $this->planCon(80, 6, 4);
        $riesgo->planesAccion()->attach($plan);

        // 6 × 80% = 4,8 → 4; 4 × 80% = 3,2 → 3. Cada eje se redondea por separado.
        $this->assertSame(['impacto' => 4, 'probabilidad' => 3], PlanAccion::with('tareas.estado')->find($plan->id)->reduccion_efectiva);
        $this->assertEquals(9, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function un_plan_al_99_no_mitiga_el_valor_entero()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $riesgo->planesAccion()->attach($this->planCon(99));

        $this->assertEquals(11, $riesgo->fresh()->valor_gestionado); // 6 × 99% = 5,94 → 5
    }

    #[Test]
    public function un_plan_casi_completo_no_mitiga_el_valor_entero()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $plan = PlanAccion::factory()->valorado(6, 0)->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach([
            $this->tareaConEstado(100, 'aprobado')->id,
            $this->tareaConEstado(100, 'aprobado')->id,
            $this->tareaConEstado(99, 'aprobado')->id,
        ]);
        $riesgo->planesAccion()->attach($plan->id);

        // En pantalla figura 100% (99,67 redondeado), pero no mitiga el valor entero.
        $this->assertEquals(100, PlanAccion::with('tareas.estado')->find($plan->id)->avance);
        $this->assertEquals(11, $riesgo->fresh()->valor_gestionado); // 6 × 99,67% = 5,98 → 5
    }

    #[Test]
    public function un_plan_validado_al_100_no_afecta_el_valor_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $plan = $this->planCon(100);
        $plan->update(['estado_id' => Estado::validado()->id]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->assertTrue($plan->fresh()->estaCompleto());
        $this->assertEquals(16, $riesgo->fresh()->valor_gestionado); // validado no mitiga, aunque esté completo
    }

    #[Test]
    public function al_aprobar_el_plan_completo_recien_ahi_baja_el_valor_gestionado()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $plan = $this->planCon(100);
        $plan->update(['estado_id' => Estado::validado()->id]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->assertEquals(16, $riesgo->fresh()->valor_gestionado);

        $plan->update(['estado_id' => Estado::aprobado()->id]);

        $this->assertEquals(10, $riesgo->fresh()->valor_gestionado); // 16 - 6
    }

    #[Test]
    public function un_plan_sin_evaluacion_no_mitiga()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]);
        $plan = PlanAccion::factory()->sinValorar()->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach($this->tareaConEstado(100, 'aprobado'));
        $riesgo->planesAccion()->attach($plan->id);

        $this->assertEquals(16, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function la_evaluacion_final_reemplaza_a_la_estimada()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $plan = $this->planCon(100, 6, 0);
        $riesgo->planesAccion()->attach($plan->id);

        $plan->update(['evaluacion_final' => PlanAccionFactory::evaluacion(2, 2)]); // logró menos de lo estimado
        $this->assertEquals(12, $riesgo->fresh()->valor_gestionado);

        $plan->update(['evaluacion_final' => PlanAccionFactory::evaluacion(8, 4)]); // o más
        $this->assertEquals(4, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function el_preview_en_vivo_de_planes_cuenta_los_aprobados_en_proporcion_a_su_avance()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $aprobado = $this->planCon(50, 6, 0);
        $validado = $this->planCon(100, 4, 0);
        $validado->update(['estado_id' => Estado::validado()->id]);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $aprobado->id)
            ->call('agregar', $validado->id)
            ->assertDispatched('residual-actualizado', residual: 16, gestionado: 13); // 16 - 3 (6 al 50%; el validado no descuenta)
    }

    #[Test]
    public function el_preview_en_vivo_de_planes_respeta_el_tope_por_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 5]);
        $plan = $this->planCon(100, 8, 2);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $plan->id)
            ->assertDispatched('residual-actualizado', residual: 10, gestionado: 3);
    }

    #[Test]
    public function la_preview_de_gestion_controles_usa_la_mitigacion_proporcional_de_los_planes()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $riesgo->planesAccion()->attach($this->planCon(50)->id); // descuenta 3 de impacto
        $control = Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 2]); // ambos: 1 y 1

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $control->id)
            ->assertDispatched('residual-actualizado', residual: 14, gestionado: 11); // 16 - 2, y - 3
    }

    #[Test]
    public function un_plan_sin_tareas_no_afecta_el_valor_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]);
        $plan = PlanAccion::factory()->valorado(6, 0)->create(['estado_id' => Estado::aprobado()->id]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->assertNull($plan->fresh()->avance);
        $this->assertEquals(16, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function la_mitigacion_del_plan_y_la_de_los_controles_aprobados_se_suman()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $riesgo->controles()->attach($this->controlAprobado(5)->id); // ambos: 2 y 2
        $riesgo->planesAccion()->attach($this->planCon(100)->id);    // 6 de impacto, quedaban 6

        $this->assertEquals(12, $riesgo->fresh()->valor_residual);  // 16 - 4
        $this->assertEquals(6, $riesgo->fresh()->valor_gestionado); // 12 - 6
    }

    #[Test]
    public function primero_los_controles_por_eje_y_despues_los_planes()
    {
        // El control de ambos baja 1 y 1; el plan (8 / 2) baja lo que quedó: 4 de impacto y 2 de probabilidad.
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 5]);
        $riesgo->planesAccion()->attach($this->planCon(100, 8, 2)->id);
        $riesgo->controles()->attach($this->controlAprobado(2)->id);

        $this->assertEquals(8, $riesgo->fresh()->valor_residual);   // 10 - 2
        $this->assertEquals(2, $riesgo->fresh()->valor_gestionado); // 8 - 4 - 2

        $riesgo->controles()->attach($this->controlAprobado(4)->id); // otros 2 y 2: controles 3 / 3
        $this->assertEquals(4, $riesgo->fresh()->valor_residual);
        $this->assertEquals(1, $riesgo->fresh()->valor_gestionado); // el plan baja 2 + 2: nunca menos de 1 (D-080)
    }

    #[Test]
    public function el_desglose_de_mitigacion_separa_controles_y_planes_y_cuadra_con_el_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $riesgo->controles()->attach([
            $this->controlAprobado(5)->id,
            Control::factory()->create(['estado_id' => Estado::borrador()->id, 'mitigacion_default' => 3])->id,
        ]);
        $riesgo->planesAccion()->attach([$this->planCon(100, 6, 0)->id, $this->planCon(50, 4, 0)->id]);

        $riesgo = $riesgo->fresh();
        $this->assertEquals(4, $riesgo->mitigacion_controles); // ambos 5: 2 y 2; el control en borrador no cuenta
        $this->assertEquals(6, $riesgo->mitigacion_planes);    // 6 + 4 × 50% = 8 de impacto, quedaban 6
        $this->assertEquals(12, $riesgo->valor_residual);      // 16 - 4
        $this->assertEquals(6, $riesgo->valor_gestionado);     // 12 - 6
    }

    #[Test]
    public function el_valor_residual_nunca_baja_de_uno()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 2, 'probabilidad' => 2]); // total 4
        $riesgo->controles()->attach([
            Control::factory()->deImpacto()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 10])->id,
            Control::factory()->deProbabilidad()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 10])->id,
        ]);

        // Los controles mitigan todo (4), pero el residual tiene piso 1 (D-080).
        $this->assertEquals(4, $riesgo->fresh()->mitigacion_controles);
        $this->assertEquals(1, $riesgo->fresh()->valor_residual);
        $this->assertTrue($riesgo->fresh()->residual_en_piso);
    }

    #[Test]
    public function la_preview_de_controles_tampoco_baja_de_uno()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 1, 'probabilidad' => 1]); // total 2, el mínimo
        $control = Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 10]);

        Livewire::actingAs(User::factory()->comite()->create(['area_id' => null]))
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $control->id)
            ->assertDispatched('residual-actualizado', residual: 1, gestionado: 1);
    }

    // -------------------------------------------------------
    // Regla 1 — sólo mitigan los controles aprobados
    // -------------------------------------------------------

    #[Test]
    public function un_control_no_aprobado_no_baja_el_valor_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $control = Control::factory()->create(['estado_id' => Estado::borrador()->id, 'mitigacion_default' => 5]);

        $riesgo->controles()->attach($control->id);

        $this->assertEquals(16, $riesgo->fresh()->valor_residual); // el borrador no mitiga
    }

    #[Test]
    public function al_aprobar_el_control_recien_ahi_baja_el_valor_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $control = Control::factory()->create(['estado_id' => Estado::borrador()->id, 'mitigacion_default' => 5]);
        $riesgo->controles()->attach($control->id);

        $this->assertEquals(16, $riesgo->fresh()->valor_residual);

        $control->update(['estado_id' => Estado::aprobado()->id]);

        $this->assertEquals(12, $riesgo->fresh()->valor_residual); // ambos 5: 16 - 2 - 2
    }

    #[Test]
    public function el_preview_en_vivo_de_controles_solo_cuenta_los_aprobados()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]); // total 16
        $aprobado = Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 5]);
        $borrador = Control::factory()->create(['estado_id' => Estado::borrador()->id, 'mitigacion_default' => 3]);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $aprobado->id)
            ->call('agregar', $borrador->id)
            ->assertDispatched('residual-actualizado', residual: 12, gestionado: 12); // ambos 5: 16 - 4 (el borrador no descuenta)
    }

    #[Test]
    public function la_vista_de_riesgo_solo_lista_las_tareas_aprobadas_del_plan()
    {
        $riesgo = Riesgo::factory()->create(['estado_id' => Estado::aprobado()->id, 'impacto' => 5, 'probabilidad' => 5]);
        $plan = PlanAccion::factory()->create();
        $aprobada = $this->tareaConEstado(100, 'aprobado');
        $aprobada->update(['nombre' => 'Tarea Aprobada Visible']);
        $validada = $this->tareaConEstado(50, 'validado');
        $validada->update(['nombre' => 'Tarea Validada Oculta']);
        $plan->tareas()->attach([$aprobada->id, $validada->id]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->actingAs(User::factory()->adminGestionRiesgos()->create())
            ->get(route('gestionriesgos.riesgos.show', $riesgo))
            ->assertOk()
            ->assertSee('Tarea Aprobada Visible')
            ->assertDontSee('Tarea Validada Oculta');
    }

    #[Test]
    public function el_modal_de_plan_muestra_el_avance_y_el_conteo_solo_de_tareas_aprobadas()
    {
        $plan = PlanAccion::factory()->create();
        $plan->tareas()->attach($this->tareaConEstado(100, 'aprobado'));
        $plan->tareas()->attach($this->tareaConEstado(63, 'validado'));
        $plan->tareas()->attach($this->tareaConEstado(61, 'validado'));

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(DetallePlan::class)
            ->call('abrir', $plan->id)
            ->assertSee('100%') // avance real (sólo la aprobada), no el promedio de las 3 (75%)
            ->assertDontSee('75%')
            ->assertSee('Tarea aprobada'); // singular: 1 sola tarea aprobada, no "Tareas aprobadas"
    }

    #[Test]
    public function el_listado_de_planes_muestra_el_avance_solo_de_tareas_aprobadas()
    {
        $plan = PlanAccion::factory()->create();
        $plan->tareas()->attach($this->tareaConEstado(100, 'aprobado'));
        $plan->tareas()->attach($this->tareaConEstado(63, 'validado'));
        $plan->tareas()->attach($this->tareaConEstado(61, 'validado'));

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(PlanAccionSearch::class)
            ->assertViewHas('planes', function ($planes) use ($plan) {
                $p = $planes->firstWhere('id', $plan->id);

                return $p && $p->avance === 100; // no el promedio de las 3 (75)
            });
    }

    // -------------------------------------------------------
    // Regla 2 — avance por tareas aprobadas; "borrado" fuera del plan
    // -------------------------------------------------------

    #[Test]
    public function una_tarea_aprobada_al_100_completa_el_plan()
    {
        $plan = $this->planCon(100);

        $this->assertEquals(100, $plan->fresh()->avance);
        $this->assertTrue($plan->fresh()->estaCompleto());
    }

    #[Test]
    public function el_avance_del_plan_promedia_solo_las_tareas_aprobadas()
    {
        $plan = PlanAccion::factory()->create();
        $plan->tareas()->attach($this->tareaConEstado(100, 'aprobado'));
        $plan->tareas()->attach($this->tareaConEstado(0, 'borrador'));
        $plan->tareas()->attach($this->tareaConEstado(50, 'validado'));

        // Sólo la aprobada cuenta: promedio = 100, no (100+0+50)/3.
        $this->assertEquals(100, $plan->fresh()->avance);
    }

    #[Test]
    public function un_plan_sin_tareas_aprobadas_no_tiene_avance()
    {
        $plan = PlanAccion::factory()->create();
        $plan->tareas()->attach($this->tareaConEstado(100, 'borrador'));
        $plan->tareas()->attach($this->tareaConEstado(80, 'validado'));

        $this->assertNull($plan->fresh()->avance);
        $this->assertFalse($plan->fresh()->estaCompleto());
    }

    #[Test]
    public function una_tarea_en_estado_borrado_no_cuenta_para_el_avance()
    {
        $plan = PlanAccion::factory()->create();
        $plan->tareas()->attach($this->tareaConEstado(100, 'aprobado'));
        $plan->tareas()->attach($this->tareaConEstado(0, 'borrado'));

        $this->assertEquals(100, $plan->fresh()->avance);
    }

    #[Test]
    public function una_tarea_en_estado_borrado_no_se_muestra_en_la_gestion_de_tareas_del_plan()
    {
        $plan = PlanAccion::factory()->create();
        $vigente = $this->tareaConEstado(100, 'aprobado');
        $borrada = $this->tareaConEstado(0, 'borrado');
        $plan->tareas()->attach([$vigente->id, $borrada->id]);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionTareas::class, ['plan' => $plan])
            ->assertSet('seleccionados', fn ($sel) => collect($sel)->pluck('id')->contains($vigente->id)
                && ! collect($sel)->pluck('id')->contains($borrada->id))
            ->assertSet('ocultosIds', [$borrada->id]);
    }

    #[Test]
    public function guardar_tareas_de_un_plan_borrador_preserva_las_tareas_borrado_ocultas()
    {
        $plan = PlanAccion::factory()->create(); // borrador
        $vigente = $this->tareaConEstado(100, 'aprobado');
        $borrada = $this->tareaConEstado(0, 'borrado');
        $plan->tareas()->attach([$vigente->id, $borrada->id]);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionTareas::class, ['plan' => $plan])
            ->call('activarEdicion')
            ->call('guardar');

        // La tarea borrada oculta sigue asociada al pivot, no se detachó al guardar.
        $idsPivot = $plan->fresh()->tareas->pluck('id');
        $this->assertTrue($idsPivot->contains($borrada->id));
        $this->assertTrue($idsPivot->contains($vigente->id));
    }
}
