<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Actualizaciones\Conversacion;
use App\Livewire\GestionRiesgos\Modal\DetalleTarea;
use App\Livewire\GestionRiesgos\PlanAccion\Show\GestionTareas;
use App\Livewire\GestionRiesgos\Tarea\Show\FichaTarea;
use App\Models\GestionRiesgos\Area;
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
 * Rediseño de tarea/show: la Ficha se edita en el bloque (nombre, descripción,
 * fecha límite, avance) por el mismo ciclo de Actualizaciones. Un avance
 * propuesto no mueve el avance del plan ni el residual del riesgo hasta
 * aplicarse.
 */
#[Group('gestionriesgos-planes')]
class FichaTareaTest extends TestCase
{
    private Area $gerencia;

    private User $empleado;

    private User $comite;

    private Tarea $tarea;

    private Riesgo $riesgo;

    private PlanAccion $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => null]);

        // Riesgo total 16, con un plan aprobado (mitigación 6) de una sola tarea aprobada al 80%.
        $this->riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->gerencia->id, 'impacto' => 8, 'probabilidad' => 8]);
        $this->tarea = Tarea::factory()->create([
            'nombre' => 'Relevar proveedores',
            'fecha' => '2026-11-30',
            'porcentaje_avance' => 80,
            'estado_id' => Estado::aprobado()->id,
            'area_id' => $this->gerencia->id,
        ]);
        $this->plan = $plan = PlanAccion::factory()->valorado(6, 0)->create(['estado_id' => Estado::aprobado()->id, 'area_id' => $this->gerencia->id]);
        $plan->tareas()->attach($this->tarea->id);
        $this->riesgo->planesAccion()->attach($plan->id);
    }

    private function residual(): int
    {
        return Riesgo::with(['controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])
            ->findOrFail($this->riesgo->id)->valor_gestionado; // los planes bajan el gestionado (D-088)
    }

    #[Test]
    public function un_empleado_propone_avance_y_no_cuenta_hasta_aplicarse(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->call('activarEdicion')
            ->assertSet('form.fecha', '2026-11-30')
            ->set('form.porcentaje_avance', 100)
            ->set('mensaje', 'Relevamiento terminado')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('tarea-actualizado');

        $propuesta = $this->tarea->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertEquals(['porcentaje_avance' => 100], $propuesta->data['campos']);
        $this->assertEquals(80, $this->tarea->fresh()->porcentaje_avance);
        $this->assertEquals(12, $this->residual()); // plan al 80%: 6 × 80% = 4,8 → 4 (D-037)

        $propuesta->marcarAprobada($this->comite);

        $this->assertEquals(100, $this->tarea->fresh()->porcentaje_avance);
        $this->assertEquals(10, $this->residual());
    }

    #[Test]
    public function no_se_puede_proponer_dejar_la_tarea_sin_fecha(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->call('activarEdicion')
            ->set('form.fecha', '')
            ->set('mensaje', 'Sin fecha por ahora')
            ->call('guardar')
            ->assertHasErrors(['form.fecha' => 'required']);

        $this->assertCount(0, $this->tarea->actualizaciones()->get());
    }

    #[Test]
    public function el_avance_se_valida_entre_0_y_100(): void
    {
        Livewire::actingAs($this->comite)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->call('activarEdicion')
            ->set('form.porcentaje_avance', 120)
            ->set('mensaje', 'Error de carga')
            ->call('guardar')
            ->assertHasErrors('form.porcentaje_avance');

        $this->assertEquals(80, $this->tarea->fresh()->porcentaje_avance);
    }

    #[Test]
    public function la_ficha_de_la_tarea_devuelve_403_a_un_gerente_de_otra_gerencia(): void
    {
        $ajena = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Ajena']);
        $ajeno = User::factory()->responsablePrimario()->create(['area_id' => $ajena->id]);

        Livewire::actingAs($ajeno)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->call('activarEdicion')
            ->assertForbidden();

        Livewire::actingAs($ajeno)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->set('form', ['nombre' => 'X', 'descripcion' => null, 'fecha' => null, 'porcentaje_avance' => 100])
            ->set('mensaje', 'Intento ajeno')
            ->call('guardar')
            ->assertForbidden();

        Livewire::actingAs($ajeno)
            ->test(Conversacion::class, ['modelType' => 'tarea', 'modelId' => $this->tarea->id])
            ->set('mensaje', 'Nota ajena')
            ->call('enviar')
            ->assertForbidden();

        $this->assertCount(0, $this->tarea->actualizaciones()->get());
        $this->assertEquals(80, $this->tarea->fresh()->porcentaje_avance);
    }

    /** Tarea de otra gerencia metida en un plan de $this->gerencia, con los estados dados. */
    private function tareaAjenaEnMiPlan(string $estadoTarea = 'aprobado', string $estadoPlan = 'aprobado'): Tarea
    {
        $ajena = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Externa']);
        $tarea = Tarea::factory()->create([
            'estado_id' => Estado::where('nombre', $estadoTarea)->first()->id,
            'area_id' => $ajena->id,
        ]);
        $plan = PlanAccion::factory()->create([
            'estado_id' => Estado::where('nombre', $estadoPlan)->first()->id,
            'area_id' => $this->gerencia->id,
        ]);
        $plan->tareas()->attach($tarea->id);

        return $tarea;
    }

    #[Test]
    public function el_gerente_de_un_plan_aprobado_puede_comentar_una_tarea_aprobada_de_otra_gerencia(): void
    {
        $tarea = $this->tareaAjenaEnMiPlan();

        Livewire::actingAs($this->empleado)
            ->test(Conversacion::class, ['modelType' => 'tarea', 'modelId' => $tarea->id])
            ->set('mensaje', 'Necesitamos esta tarea para cerrar nuestro plan')
            ->call('enviar')
            ->assertHasNoErrors();

        $this->assertCount(1, $tarea->actualizaciones()->get());
    }

    #[Test]
    // D-030 amplía D-027: quien gestiona el plan comenta sus tareas en cualquier estado.
    public function el_comentario_desde_el_plan_vale_aunque_el_plan_no_este_aprobado(): void
    {
        $tarea = $this->tareaAjenaEnMiPlan(estadoPlan: 'borrador');

        Livewire::actingAs($this->empleado)
            ->test(Conversacion::class, ['modelType' => 'tarea', 'modelId' => $tarea->id])
            ->set('mensaje', 'Nota desde el plan')
            ->call('enviar')
            ->assertHasNoErrors();

        $this->assertCount(1, $tarea->actualizaciones()->get());
    }

    #[Test]
    public function el_comentario_desde_el_plan_vale_aunque_la_tarea_no_este_aprobada(): void
    {
        $tarea = $this->tareaAjenaEnMiPlan(estadoTarea: 'validado');

        Livewire::actingAs($this->empleado)
            ->test(Conversacion::class, ['modelType' => 'tarea', 'modelId' => $tarea->id])
            ->set('mensaje', 'Nota desde el plan')
            ->call('enviar')
            ->assertHasNoErrors();

        $this->assertCount(1, $tarea->actualizaciones()->get());
    }

    #[Test]
    public function ser_del_plan_no_habilita_proponer_cambios_de_campos_en_la_tarea(): void
    {
        $tarea = $this->tareaAjenaEnMiPlan();

        $this->assertFalse($this->empleado->can('proponer', $tarea));
        $this->assertTrue($this->empleado->can('comentar', $tarea));
    }

    #[Test]
    public function el_atajo_editar_abre_la_ficha_editando_solo_a_quien_puede_proponer(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea, 'editar' => true])
            ->assertSet('editando', true)
            ->assertSet('form.fecha', '2026-11-30');

        $ajeno = User::factory()->responsablePrimario()->create(['area_id' => Area::factory()->gerencia()->create()->id]);
        Livewire::actingAs($ajeno)
            ->test(FichaTarea::class, ['tarea' => $this->tarea, 'editar' => true])
            ->assertSet('editando', false);
    }

    #[Test]
    public function la_ficha_y_el_modal_avisan_que_la_tarea_esta_vencida_o_sin_fecha(): void
    {
        // Vencida el 30/11 con 80%.
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->assertSee('Venció el 30/11/2026 con 80% de avance.')
            ->assertSee('Actualizar');

        $this->tarea->update(['fecha' => null]);

        // El modal embebe la ficha (D-092): el aviso y su botón vienen con ella.
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->assertSee('No tiene fecha límite.')
            ->assertSee('Cargar fecha')
            ->call('activarEdicion')
            ->assertSet('editando', true);
    }

    #[Test]
    public function el_modal_de_la_tarea_embebe_la_ficha_compacta(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(DetalleTarea::class)
            ->call('abrir', $this->tarea->id)
            ->assertSeeLivewire(FichaTarea::class)
            ->assertDontSeeLivewire(Conversacion::class)
            ->assertDontSee('Ficha de la tarea')
            ->assertDontSee('Motivo de la propuesta');
    }

    #[Test]
    public function con_una_fecha_propuesta_el_aviso_no_insiste_y_se_ve_la_propuesta(): void
    {
        $this->tarea->update(['fecha' => null]);

        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea, 'compacto' => true])
            ->call('activarEdicion')
            ->set('form.fecha', '2030-10-30')
            ->set('mensaje', 'Se reprogramó')
            ->call('guardar');

        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea, 'compacto' => true])
            ->assertDontSee('No tiene fecha límite.')
            ->assertSee('Propuesto:')
            ->assertSee('30/10/2030')
            ->assertSee('Se reprogramó');
    }

    #[Test]
    public function el_foco_editar_abre_la_ficha_editando(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(DetalleTarea::class)
            ->call('abrir', $this->tarea->id, 'editar')
            ->assertSet('foco', 'editar')
            ->assertSee('Motivo de la propuesta');
    }

    #[Test]
    public function la_tarjeta_de_la_tarea_muestra_su_propuesta_y_su_ultima_novedad(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(FichaTarea::class, ['tarea' => $this->tarea])
            ->call('activarEdicion')
            ->set('form.porcentaje_avance', 100)
            ->set('mensaje', 'Relevamiento terminado')
            ->call('guardar');

        Livewire::actingAs($this->empleado)
            ->test(GestionTareas::class, ['plan' => $this->plan])
            ->assertSee('Propuesto: Avance 80% → 100% · sin enviar a comité')
            ->assertSee('Relevamiento terminado')
            ->assertSee('Actualizar avance');
    }

    #[Test]
    public function un_cambio_en_una_tarea_refresca_el_plan(): void
    {
        Livewire::actingAs($this->empleado)
            ->test(GestionTareas::class, ['plan' => $this->plan])
            ->dispatch('tarea-actualizado')
            ->assertDispatched('plan-actualizado');
    }
}
