<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Control\Show\FichaControl;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionControles;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionPlanes;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-060: el control mitiga el impacto, la probabilidad o ambos. Con D-088 los de
 * un eje restan entero en su eje y los de «ambos» (o sin eje, los de antes) la
 * mitad hacia abajo en cada eje; los planes restan después, sobre lo que dejaron.
 */
#[Group('gestionriesgos-controles')]
class EjeControlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
    }

    private function control(?string $eje, int $valor, string $estado = 'aprobado', array $extra = []): Control
    {
        return Control::factory()->create([
            'eje' => $eje,
            'mitigacion_default' => $valor,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ] + $extra);
    }

    private function planAprobado(int $impacto, int $probabilidad): PlanAccion
    {
        $plan = PlanAccion::factory()->valorado($impacto, $probabilidad)->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach(Tarea::factory()->create([
            'porcentaje_avance' => 100,
            'estado_id' => Estado::aprobado()->id,
        ]));

        return $plan;
    }

    #[Test]
    public function un_control_de_impacto_no_mitiga_mas_que_el_impacto_del_riesgo()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 7]); // total 10
        $riesgo->controles()->attach($this->control('impacto', 6));

        $riesgo = $riesgo->fresh();
        $this->assertSame(3, $riesgo->mitigacion_controles);
        $this->assertSame(7, $riesgo->valor_residual);
    }

    #[Test]
    public function un_plan_de_probabilidad_mitiga_sobre_lo_que_dejaron_los_controles_en_ese_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]); // total 12
        $riesgo->controles()->attach($this->control('probabilidad', 5)); // deja 6 / 1
        $riesgo->planesAccion()->attach($this->planAprobado(0, 4));

        $riesgo = $riesgo->fresh();
        $this->assertSame(5, $riesgo->mitigacion_controles);
        $this->assertSame(7, $riesgo->valor_residual);
        $this->assertSame(1, $riesgo->mitigacion_planes); // sólo quedaba 1 de probabilidad
        $this->assertSame(6, $riesgo->valor_gestionado);
    }

    #[Test]
    public function un_control_de_ambos_resta_la_mitad_en_cada_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 7]); // total 10
        $riesgo->controles()->attach($this->control('ambos', 6)); // 3 y 3

        $this->assertSame(4, $riesgo->fresh()->valor_residual);
    }

    #[Test]
    public function un_control_sin_eje_cuenta_como_ambos()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 7]); // total 10
        $riesgo->controles()->attach($this->control(null, 6));

        $this->assertSame(4, $riesgo->fresh()->valor_residual);
    }

    #[Test]
    public function los_controles_de_un_eje_y_los_de_ambos_se_combinan_sin_pasar_cada_eje()
    {
        // Riesgo 4/6. Impacto: 5 + floor(3/2) = 6, tope 4. Probabilidad: 2 + 1 = 3.
        $riesgo = Riesgo::factory()->create(['impacto' => 4, 'probabilidad' => 6]); // total 10
        $riesgo->controles()->attach([
            $this->control('impacto', 5)->id,
            $this->control('probabilidad', 2)->id,
            $this->control('ambos', 3)->id,
        ]);

        $riesgo = $riesgo->fresh();
        $this->assertSame(7, $riesgo->mitigacion_controles); // 4 + 3
        $this->assertSame(3, $riesgo->valor_residual);

        $riesgo->controles()->attach($this->control(null, 7)); // sin eje = ambos: 3 y 3, sólo quedan 0 y 3
        $riesgo = $riesgo->fresh();
        $this->assertSame(10, $riesgo->mitigacion_controles);
        $this->assertSame(1, $riesgo->valor_residual); // mitiga todo, pero el residual no baja de 1 (D-080)
    }

    #[Test]
    public function el_tope_por_eje_aplica_despues_del_tramo_de_evidencia()
    {
        // Control de impacto de 10 con evidencia 85 (60 %): aplica 6, el riesgo tiene 8 de impacto.
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 2]);
        $riesgo->controles()->attach($this->control('impacto', 10), ['efectividad' => 85]);

        $this->assertSame(6, $riesgo->fresh()->mitigacion_controles);
        $this->assertSame(4, $riesgo->fresh()->valor_residual);
    }

    #[Test]
    public function un_control_de_un_eje_no_aprobado_no_mitiga()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 5]);
        $riesgo->controles()->attach($this->control('impacto', 4, 'validado'));

        $this->assertSame(10, $riesgo->fresh()->valor_residual);
    }

    #[Test]
    public function el_residual_proyectado_respeta_el_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 2, 'probabilidad' => 8]); // total 10
        $riesgo->controles()->attach([
            $this->control('impacto', 5)->id,                                   // oficial: 2
            $this->control('impacto', 5, 'borrador', ['interno' => true])->id,  // proyectado: ya no queda impacto
        ]);

        $riesgo = $riesgo->fresh();
        $this->assertSame(8, $riesgo->valor_residual);
        $this->assertSame(2, $riesgo->mitigacion_controles_proyectada);
        $this->assertSame(8, $riesgo->valor_residual_proyectado);
    }

    #[Test]
    public function la_preview_de_gestion_controles_respeta_el_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 7]); // total 10
        $riesgo->planesAccion()->attach($this->planAprobado(2, 0)); // con el control ya no queda impacto
        $control = $this->control('impacto', 6);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $control->id)
            ->assertDispatched('residual-actualizado', residual: 7, gestionado: 7); // 10 - 3 (tope de impacto)

        $riesgo->controles()->attach($control);
        $this->assertSame(7, $riesgo->fresh()->valor_residual);
        $this->assertSame(7, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function la_preview_de_gestion_planes_respeta_el_eje_de_los_controles()
    {
        // El control de impacto mitiga 3 y no deja impacto: un plan de impacto ya no baja nada.
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 7]); // total 10
        $riesgo->controles()->attach($this->control('impacto', 6));
        $plan = $this->planAprobado(2, 2);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $plan->id)
            ->assertDispatched('residual-actualizado', residual: 7, gestionado: 5); // sólo baja los 2 de probabilidad

        $riesgo->planesAccion()->attach($plan);
        $this->assertSame(5, $riesgo->fresh()->valor_gestionado);
    }

    // -------------------------------------------------------
    // Carga del eje: obligatorio en el alta y la edición
    // -------------------------------------------------------

    private function gerenteConArea(): array
    {
        $area = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);

        return [$area, User::factory()->responsablePrimario()->create(['area_id' => $area->id])];
    }

    #[Test]
    public function el_alta_exige_el_eje()
    {
        [$area, $gerente] = $this->gerenteConArea();

        $this->actingAs($gerente)->post(route('gestionriesgos.controles.store'), [
            'nombre' => 'Control sin eje', 'area_id' => $area->id,
        ])->assertSessionHasErrors('eje');
        $this->assertDatabaseCount('controles', 0, 'gestionriesgos');

        $this->actingAs($gerente)->post(route('gestionriesgos.controles.store'), [
            'nombre' => 'Control de impacto', 'eje' => 'impacto', 'area_id' => $area->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('impacto', Control::sole()->eje);
    }

    #[Test]
    public function la_edicion_exige_el_eje()
    {
        [$area, $gerente] = $this->gerenteConArea();
        $control = Control::factory()->sinEje()->create(['area_id' => $area->id, 'user_id' => $gerente->id]);

        $this->actingAs($gerente)->put(route('gestionriesgos.controles.update', $control), [
            'nombre' => $control->nombre, 'area_id' => $area->id, 'user_id' => $gerente->id,
        ])->assertSessionHasErrors('eje');
        $this->assertNull($control->fresh()->eje);

        $this->actingAs($gerente)->put(route('gestionriesgos.controles.update', $control), [
            'nombre' => $control->nombre, 'eje' => 'probabilidad', 'area_id' => $area->id, 'user_id' => $gerente->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('probabilidad', $control->fresh()->eje);
    }

    #[Test]
    public function cambiar_el_eje_de_un_control_aprobado_es_propuesta_y_no_mueve_el_residual_hasta_aprobar()
    {
        [$area, $gerente] = $this->gerenteConArea();
        $empleado = User::factory()->colaborador()->create(['area_id' => $area->id]);
        $comite = User::factory()->comite()->create(['area_id' => null]);

        $control = $this->control('ambos', 6, extra: ['area_id' => $area->id]);
        $riesgo = Riesgo::factory()->aprobado()->create(['impacto' => 3, 'probabilidad' => 7, 'area_id' => $area->id]);
        $riesgo->controles()->attach($control);
        $this->assertSame(4, $riesgo->fresh()->valor_residual);

        Livewire::actingAs($empleado)
            ->test(FichaControl::class, ['control' => $control])
            ->call('activarEdicion')
            ->set('form.eje', 'impacto')
            ->set('mensaje', 'Sólo baja el impacto')
            ->call('guardar')
            ->assertHasNoErrors();

        $propuesta = $control->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertSame('ambos', $control->fresh()->eje);
        $this->assertSame(4, $riesgo->fresh()->valor_residual);
        $this->assertSame('Impacto', collect($propuesta->diffLegible()['campos'])->firstWhere('campo', 'eje')['despues'] ?? null);

        $propuesta->marcarValidada($gerente);
        $propuesta->fresh()->marcarAprobada($comite);

        $this->assertSame('impacto', $control->fresh()->eje);
        $this->assertSame(7, $riesgo->fresh()->valor_residual); // el control sólo puede bajar los 3 de impacto
    }

    #[Test]
    public function la_ficha_no_deja_el_eje_vacio()
    {
        [$area] = $this->gerenteConArea();
        $empleado = User::factory()->colaborador()->create(['area_id' => $area->id]);
        $control = $this->control(null, 6, extra: ['area_id' => $area->id]);

        Livewire::actingAs($empleado)
            ->test(FichaControl::class, ['control' => $control])
            ->call('activarEdicion')
            ->set('mensaje', 'Cambio de nombre')
            ->set('form.nombre', 'Otro nombre')
            ->call('guardar')
            ->assertHasErrors('form.eje');
    }
}
