<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\CambioArea;
use App\Livewire\GestionRiesgos\PlanAccion\Show\GestionTareas;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionPlanes;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Oficial de Cumplimiento (D-069): asesor de integridad. Ve todas las áreas, crea planes y tareas
 * en la suya y, sólo en riesgos de integridad (Corrupción) validados o aprobados, propone: asociar
 * planes al riesgo y cambios en esos planes (incluidas tareas nuevas). Todo nace en borrador y lo
 * valida el dueño; no valida, no aprueba, no rechaza ni aplica nada directo.
 */
#[Group('gestionriesgos-acceso')]
class OficialCumplimientoTest extends TestCase
{
    private Area $integridad;

    private Area $gerenciaA;

    private User $oficial;

    private User $jefeIntegridad;

    private User $gerenteA;

    private User $comite;

    private TipoRiesgo $corrupcion;

    private TipoRiesgo $financiero;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $this->integridad = Area::factory()->gerencia()->create(['nombre' => 'Coordinación de Integridad']);
        $this->gerenciaA = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Compras']);

        $this->oficial = User::factory()->oficialCumplimiento()->create(['area_id' => $this->integridad->id]);
        $this->jefeIntegridad = User::factory()->responsablePrimario()->create(['area_id' => $this->integridad->id]);
        $this->gerenteA = User::factory()->responsablePrimario()->create(['area_id' => $this->gerenciaA->id]);
        $this->comite = User::factory()->comite()->create();

        $this->corrupcion = TipoRiesgo::factory()->create(['nombre' => 'Corrupción', 'es_integridad' => true]);
        $this->financiero = TipoRiesgo::factory()->create(['nombre' => 'Financiero', 'es_integridad' => false]);
    }

    public static function estadosPublicos(): array
    {
        return ['validado' => ['validado'], 'aprobado' => ['aprobado']];
    }

    private function riesgo(string $estado, ?TipoRiesgo $tipo = null): Riesgo
    {
        return Riesgo::factory()->{$estado}()->create([
            'area_id' => $this->gerenciaA->id,
            'tipo_riesgo_id' => ($tipo ?? $this->corrupcion)->id,
        ]);
    }

    private function plan(Area $area, string $estado, ?User $responsable = null): PlanAccion
    {
        return PlanAccion::factory()->create([
            'area_id' => $area->id,
            'user_id' => ($responsable ?? $this->gerenteA)->id,
            'estado_id' => Estado::{$estado}()->id,
        ]);
    }

    // -------------------------------------------------------
    // Rol
    // -------------------------------------------------------

    #[Test]
    public function el_oficial_de_cumplimiento_ve_todas_las_areas(): void
    {
        $this->assertTrue($this->oficial->veTodasLasAreas());
        $this->assertFalse($this->oficial->esComite());
        $this->assertFalse($this->oficial->esResponsablePrimario());

        $this->actingAs($this->oficial)->get(route('gestionriesgos.pendientes.index'))->assertForbidden();
    }

    #[Test]
    public function el_oficial_crea_planes_solo_en_su_area(): void
    {
        $this->assertTrue($this->oficial->can('create', [PlanAccion::class, $this->integridad->id]));
        $this->assertFalse($this->oficial->can('create', [PlanAccion::class, $this->gerenciaA->id]));
        $this->assertFalse($this->oficial->can('create', [Riesgo::class, $this->integridad->id]));
    }

    // -------------------------------------------------------
    // En el riesgo: sólo el bloque de planes, sólo si es de integridad
    // -------------------------------------------------------

    #[Test]
    #[DataProvider('estadosPublicos')]
    public function el_oficial_propone_un_plan_en_un_riesgo_de_corrupcion_y_lo_valida_el_dueno(string $estado): void
    {
        $riesgo = $this->riesgo($estado);
        $plan = $this->plan($this->integridad, 'validado', $this->oficial);

        Livewire::actingAs($this->oficial)
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->assertSet('puedeActualizar', true)
            ->call('activarEdicion')
            ->call('agregar', $plan->id)
            ->call('guardar')
            ->assertHasNoErrors();

        $propuesta = $riesgo->actualizaciones()->propuestasPendientes('planesAccion')->sole();
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertFalse($riesgo->planesAccion()->whereKey($plan->id)->exists());

        $this->assertFalse($this->oficial->can('validar', $propuesta));
        $this->assertFalse($this->jefeIntegridad->can('validar', $propuesta));
        $this->assertTrue($this->gerenteA->can('validar', $propuesta));

        $propuesta->marcarValidada($this->gerenteA);
        if ($estado === 'aprobado') {
            $this->assertFalse($riesgo->planesAccion()->whereKey($plan->id)->exists(), 'Sobre lo aprobado falta el comité.');
            $propuesta->fresh()->marcarAprobada($this->comite);
        }

        $this->assertTrue($riesgo->planesAccion()->whereKey($plan->id)->exists());
    }

    #[Test]
    public function el_oficial_no_propone_en_un_riesgo_que_no_es_de_corrupcion(): void
    {
        $riesgo = $this->riesgo('aprobado', $this->financiero);

        $this->assertFalse($this->oficial->can('proponerPlanes', $riesgo));
        Livewire::actingAs($this->oficial)
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->assertSet('puedeActualizar', false)
            ->call('guardar')
            ->assertForbidden();
    }

    #[Test]
    public function en_un_riesgo_de_corrupcion_solo_le_abre_los_planes(): void
    {
        $riesgo = $this->riesgo('aprobado');

        $this->assertTrue($this->oficial->can('proponerPlanes', $riesgo));
        foreach (['proponer', 'update', 'delete', 'validar', 'aprobar', 'rechazar'] as $habilidad) {
            $this->assertFalse($this->oficial->can($habilidad, $riesgo), $habilidad);
        }
    }

    #[Test]
    public function el_oficial_no_propone_sobre_un_riesgo_de_corrupcion_en_borrador(): void
    {
        $riesgo = $this->riesgo('borrador');

        $this->assertFalse($this->oficial->can('view', $riesgo));
        $this->assertFalse($this->oficial->can('proponerPlanes', $riesgo));
    }

    // -------------------------------------------------------
    // Su plan: lo crea en su área y lo manda a la gerencia del riesgo
    // -------------------------------------------------------

    #[Test]
    public function el_oficial_propone_mover_su_plan_a_la_gerencia_del_riesgo_y_lo_valida_el_destino(): void
    {
        $plan = $this->plan($this->integridad, 'validado', $this->oficial);

        Livewire::actingAs($this->oficial)
            ->test(CambioArea::class, ['modelType' => 'plan', 'modelId' => $plan->id])
            ->call('abrir')
            ->set('areaId', (string) $this->gerenciaA->id)
            ->set('mensaje', 'Plan de integridad para Compras')
            ->call('guardar')
            ->assertHasNoErrors();

        $propuesta = $plan->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertFalse($this->jefeIntegridad->can('validar', $propuesta));
        $this->assertTrue($this->gerenteA->can('validar', $propuesta));

        $propuesta->marcarValidada($this->gerenteA);

        $plan->refresh();
        $this->assertSame($this->gerenciaA->id, $plan->area_id);
        $this->assertSame($this->gerenteA->id, $plan->user_id);
        // Queda registrado quién lo creó y desde dónde.
        $this->assertSame($this->oficial->id, $propuesta->user_id);
    }

    // -------------------------------------------------------
    // Planes ajenos de un riesgo de integridad
    // -------------------------------------------------------

    #[Test]
    public function el_oficial_propone_en_un_plan_ajeno_de_un_riesgo_de_corrupcion(): void
    {
        $plan = $this->plan($this->gerenciaA, 'aprobado');
        $this->riesgo('aprobado')->planesAccion()->attach($plan->id);

        $otro = $this->plan($this->gerenciaA, 'aprobado');
        $this->riesgo('aprobado', $this->financiero)->planesAccion()->attach($otro->id);

        $this->assertTrue($this->oficial->can('proponer', $plan));
        $this->assertTrue($this->oficial->can('crearTarea', $plan));
        foreach (['update', 'delete', 'validar', 'aprobar', 'rechazar', 'proponerEliminacion'] as $habilidad) {
            $this->assertFalse($this->oficial->can($habilidad, $plan), $habilidad);
        }

        $this->assertFalse($this->oficial->can('proponer', $otro));
        $this->assertFalse($this->oficial->can('crearTarea', $otro));
    }

    #[Test]
    public function el_oficial_no_ve_los_planes_en_borrador_de_otra_area(): void
    {
        $plan = $this->plan($this->gerenciaA, 'borrador');
        $this->riesgo('aprobado')->planesAccion()->attach($plan->id);

        $this->assertFalse($this->oficial->can('view', $plan));
        $this->assertFalse($this->oficial->can('proponer', $plan));
    }

    #[Test]
    public function el_oficial_crea_una_tarea_en_un_plan_ajeno_y_el_vinculo_queda_propuesto(): void
    {
        $plan = $this->plan($this->gerenciaA, 'validado');
        $this->riesgo('validado')->planesAccion()->attach($plan->id);

        Livewire::actingAs($this->oficial)
            ->test(GestionTareas::class, ['plan' => $plan])
            ->assertSet('puedeCrearTarea', true)
            ->call('abrirFormNuevaTarea')
            ->set('nueva.nombre', 'Relevar conflictos de interés')
            ->set('nueva.fecha', '2027-06-30')
            ->set('nueva.area_id', (string) $this->gerenciaA->id)
            ->call('guardarNuevaTarea')
            ->assertHasNoErrors();

        $tarea = Tarea::where('nombre', 'Relevar conflictos de interés')->sole();
        $this->assertSame('borrador', $tarea->estado->nombre);
        $this->assertFalse($plan->tareas()->whereKey($tarea->id)->exists(), 'El vínculo no se aplica en el acto.');

        $propuesta = $plan->actualizaciones()->propuestasPendientes('tareas')->sole();
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertTrue($this->gerenteA->can('validar', $propuesta));

        $propuesta->marcarValidada($this->gerenteA);
        $this->assertTrue($plan->tareas()->whereKey($tarea->id)->exists());
    }

    #[Test]
    public function en_un_plan_ajeno_sin_riesgo_de_corrupcion_no_crea_tareas(): void
    {
        $plan = $this->plan($this->gerenciaA, 'validado');
        $this->riesgo('validado', $this->financiero)->planesAccion()->attach($plan->id);

        Livewire::actingAs($this->oficial)
            ->test(GestionTareas::class, ['plan' => $plan])
            ->call('abrirFormNuevaTarea')
            ->assertForbidden();
    }
}
