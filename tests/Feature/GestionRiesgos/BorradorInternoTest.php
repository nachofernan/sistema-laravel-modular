<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\PanelRiesgos;
use App\Livewire\GestionRiesgos\PlanAccion\Show\GestionTareas;
use App\Livewire\GestionRiesgos\ValidacionCascadaModal;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Objetivo;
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
 * Borrador interno (D-044): el flag sólo existe en borrador, saca al elemento del
 * circuito de validación y lo deja como gestión propia del área. Para validar hay
 * que quitarlo; el comité no lo ve.
 */
#[Group('gestionriesgos-flujo')]
class BorradorInternoTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $comite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->create(['nombre' => 'Comité']);
        $this->gerencia = Area::factory()->create(['nombre' => 'Medio Ambiente', 'area_id' => $raiz->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
    }

    /** Un borrador de cada entidad, de la gerencia, con o sin flag. */
    private function entidades(bool $interno): array
    {
        $area = ['area_id' => $this->gerencia->id, 'interno' => $interno];

        return [
            'riesgos' => Riesgo::factory()->borrador()->create($area + ['respuesta' => RespuestaRiesgo::Aceptar]),
            'controles' => Control::factory()->create($area),
            'objetivos' => Objetivo::create($area + ['nombre' => 'Objetivo', 'user_id' => $this->gerente->id]),
            'planes' => PlanAccion::factory()->create($area),
            'tareas' => Tarea::factory()->create($area),
        ];
    }

    #[Test]
    public function un_borrador_interno_no_se_valida(): void
    {
        foreach ($this->entidades(interno: true) as $ruta => $entidad) {
            $this->assertFalse($this->gerente->can('validar', $entidad), $ruta);
            $this->actingAs($this->gerente)
                ->post(route("gestionriesgos.{$ruta}.validar", $entidad))
                ->assertForbidden();
            $this->assertSame('borrador', $entidad->fresh()->estado->nombre, $ruta);
        }
    }

    #[Test]
    public function al_quitar_el_flag_el_borrador_se_valida(): void
    {
        foreach ($this->entidades(interno: false) as $ruta => $entidad) {
            $this->assertTrue($this->gerente->can('validar', $entidad), $ruta);
        }

        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'interno' => true]);
        $control->update(['interno' => false]);

        $this->actingAs($this->gerente)->post(route('gestionriesgos.controles.validar', $control));

        $this->assertSame('validado', $control->fresh()->estado->nombre);
    }

    #[Test]
    public function la_cascada_marca_como_interno_el_objetivo_que_bloquea(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Aceptar]);
        $objetivo = Objetivo::create(['nombre' => 'Objetivo', 'area_id' => $this->gerencia->id, 'interno' => true]);
        $riesgo->objetivos()->attach($objetivo->id);

        $componente = Livewire::actingAs($this->gerente)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'riesgo', $riesgo->id, 'validar');

        $bloqueante = collect($componente->get('bloqueantes'))->firstWhere('id', $objetivo->id);
        $this->assertTrue($bloqueante['interno']);
        $this->assertFalse($bloqueante['puede_validar']);

        $componente->call('confirmar');

        $this->assertSame('borrador', $riesgo->fresh()->estado->nombre);
        $this->assertSame('borrador', $objetivo->fresh()->estado->nombre);
    }

    #[Test]
    public function la_cascada_no_ofrece_hijos_internos(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);
        $interno = Control::factory()->create(['area_id' => $this->gerencia->id, 'interno' => true]);
        $comun = Control::factory()->create(['area_id' => $this->gerencia->id]);
        $riesgo->controles()->attach([$interno->id, $comun->id]);

        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id]);
        $tareaInterna = Tarea::factory()->create(['area_id' => $this->gerencia->id, 'interno' => true]);
        $plan->tareas()->attach($tareaInterna->id);

        $opcionalesRiesgo = Livewire::actingAs($this->gerente)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'riesgo', $riesgo->id, 'validar')
            ->get('opcionales');
        $opcionalesPlan = Livewire::actingAs($this->gerente)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'plan', $plan->id, 'validar')
            ->get('opcionales');

        $this->assertSame([$comun->id], array_column($opcionalesRiesgo, 'id'));
        $this->assertSame([], $opcionalesPlan);
    }

    #[Test]
    public function una_tarea_interna_creada_por_el_gerente_nace_en_borrador(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'interno' => true]);

        Livewire::actingAs($this->gerente)
            ->test(GestionTareas::class, ['plan' => $plan])
            ->call('abrirFormNuevaTarea')
            ->set('nueva.nombre', 'Tarea interna')
            ->set('nueva.fecha', '2027-03-31')
            ->set('nueva.area_id', (string) $this->gerencia->id)
            ->set('nueva.interno', true)
            ->call('guardarNuevaTarea')
            ->assertHasNoErrors();

        $tarea = Tarea::sole();
        $this->assertTrue($tarea->interno);
        $this->assertSame('borrador', $tarea->estado->nombre);
    }

    #[Test]
    public function el_comite_no_ve_elementos_internos(): void
    {
        foreach ($this->entidades(interno: true) as $ruta => $entidad) {
            $this->assertFalse($this->comite->can('view', $entidad), $ruta);
            $this->assertFalse($entidad::visiblePara($this->comite)->whereKey($entidad->id)->exists(), $ruta);
        }
    }

    // -------------------------------------------------------
    // Interfaz: alta, ficha, Pendientes y panel interno
    // -------------------------------------------------------

    private function otraGerencia(): User
    {
        $otra = Area::factory()->create(['nombre' => 'Recursos Humanos', 'area_id' => $this->gerencia->area_id]);

        return User::factory()->responsablePrimario()->create(['area_id' => $otra->id]);
    }

    #[Test]
    public function el_alta_guarda_el_flag_y_por_defecto_no_es_interno(): void
    {
        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.planes.store'), ['nombre' => 'Interno', 'area_id' => $this->gerencia->id, 'interno' => '1'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.planes.store'), ['nombre' => 'Común', 'area_id' => $this->gerencia->id])
            ->assertSessionHasNoErrors();

        $this->assertTrue(PlanAccion::where('nombre', 'Interno')->sole()->interno);
        $this->assertFalse(PlanAccion::where('nombre', 'Común')->sole()->interno);
    }

    #[Test]
    public function la_edicion_del_borrador_pone_y_saca_el_flag_y_queda_en_el_historial(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id]);
        $editar = fn (string $interno) => $this->actingAs($empleado)
            ->put(route('gestionriesgos.planes.update', $plan), ['nombre' => $plan->nombre, 'area_id' => $this->gerencia->id, 'interno' => $interno])
            ->assertSessionHasNoErrors();

        $editar('1');
        $this->assertTrue($plan->fresh()->interno);

        $editar('0');
        $this->assertFalse($plan->fresh()->interno);

        $diffs = $plan->actualizaciones()->reorder('id')->get()
            ->map(fn ($a) => $a->data['diff']['campos']['interno'] ?? null)->filter()->values();
        $this->assertEquals([['antes' => false, 'despues' => true], ['antes' => true, 'despues' => false]], $diffs->all());
    }

    #[Test]
    public function quien_no_gestiona_el_area_no_cambia_el_flag(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($this->otraGerencia())
            ->put(route('gestionriesgos.planes.update', $plan), ['nombre' => $plan->nombre, 'area_id' => $this->gerencia->id, 'interno' => '1'])
            ->assertForbidden();

        $this->assertFalse($plan->fresh()->interno);
    }

    #[Test]
    public function lo_interno_no_aparece_en_pendientes_ni_en_el_contador_del_panel(): void
    {
        $interno = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id, 'interno' => true]);
        $comun = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($this->gerente)
            ->get(route('gestionriesgos.pendientes.index'))
            ->assertOk()
            ->assertViewHas('paraValidar', fn ($p) => $p['riesgo']->pluck('id')->all() === [$comun->id]);

        Livewire::actingAs($this->gerente)
            ->test(PanelRiesgos::class)
            ->assertViewHas('pendientes', fn ($p) => $p['total'] === 1);

        $this->assertTrue($interno->fresh()->interno);
    }

    #[Test]
    public function el_panel_interno_muestra_lo_interno_de_la_cascada(): void
    {
        $sector = Area::factory()->create(['nombre' => 'Sector efluentes', 'area_id' => $this->gerencia->id]);
        $delSector = Riesgo::factory()->borrador()->create(['area_id' => $sector->id, 'interno' => true, 'impacto' => 8, 'probabilidad' => 8]);
        $control = Control::factory()->create(['area_id' => $sector->id, 'interno' => true, 'mitigacion_default' => 4]);
        $delSector->controles()->attach($control->id);
        Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $otro = $this->otraGerencia();
        $ajeno = Riesgo::factory()->borrador()->create(['area_id' => $otro->area_id, 'interno' => true]);

        $this->actingAs($this->gerente)
            ->get(route('gestionriesgos.interno.index'))
            ->assertOk()
            ->assertViewHas('riesgos', fn ($r) => $r->pluck('id')->all() === [$delSector->id]
                && $r->first()->valor_residual_proyectado === 12)
            ->assertDontSee($ajeno->nombre);
    }

    #[Test]
    public function el_comite_no_entra_al_panel_interno(): void
    {
        $this->actingAs($this->comite)->get(route('gestionriesgos.interno.index'))->assertForbidden();
    }
}
