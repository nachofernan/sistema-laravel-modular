<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\CambioArea;
use App\Livewire\GestionRiesgos\RevisionInicial\PendientesFicha;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionObjetivos;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Card "Para la revisión inicial" de las fichas (D-048): muestra lo que dice
 * el detector, ofrece Recalcular sólo a quien puede y, firmado, queda en una línea.
 */
#[Group('gestionriesgos-revision-inicial')]
class RevisionInicialFichaTest extends TestCase
{
    private Area $sistemas;

    private User $gerente;

    private User $comite;

    private User $coordinador;

    private Control $control;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
        config(['gestionriesgos.revision_inicial.activa' => true]);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->sistemas = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Sistemas', 'area_id' => $raiz->id]);

        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->sistemas->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
        $coordinacion = Area::factory()->create(['nombre' => 'Coordinación Infraestructura', 'area_id' => $this->sistemas->id]);
        $this->coordinador = User::factory()->colaborador()->create(['area_id' => $coordinacion->id]);

        // Control sin inconsistencias: se firma a secas.
        $this->control = Control::factory()->cargaInicial()->valorado()->create([
            'area_id' => $coordinacion->id,
            'user_id' => $this->coordinador->id,
            'estado_id' => Estado::aprobado()->id,
            'mitigacion_default' => 3,
        ]);
        $this->control->riesgos()->attach(Riesgo::factory()->cargaInicial()->aprobado()->create(['area_id' => $this->sistemas->id])->id);
    }

    /** Riesgo aprobado como entra de la carga inicial: sin evaluación ni objetivos. */
    private function riesgoDeLaCarga(): Riesgo
    {
        return Riesgo::factory()->cargaInicial()->aprobado()->create([
            'area_id' => $this->sistemas->id,
            'user_id' => $this->gerente->id,
            'evaluacion' => null,
        ]);
    }

    private function card(User $user, string $tipo, int $id)
    {
        return Livewire::actingAs($user)->test(PendientesFicha::class, ['tipo' => $tipo, 'modeloId' => $id]);
    }

    /** Colaborador de otra gerencia: no gestiona nada de Sistemas. */
    private function ajeno(): User
    {
        return User::factory()->colaborador()->create(['area_id' => Area::factory()->gerencia()->create(['nombre' => 'Gerencia Ajena'])->id]);
    }

    /** La card con el checklist lateral abierto (D-093). */
    private function panel(User $user, string $tipo, int $id)
    {
        return $this->card($user, $tipo, $id)->call('abrirPanel')->assertSet('panelAbierto', true);
    }

    /** Estado de cada ítem del checklist, por código. */
    private function estados($card): array
    {
        return $card->viewData('items')->pluck('estado', 'codigo')->all();
    }

    #[Test]
    public function la_ficha_del_riesgo_muestra_lo_que_falta_para_la_revision(): void
    {
        $riesgo = $this->riesgoDeLaCarga();

        // La card es un aviso de una línea; lo que falta se ve en el checklist lateral (D-093).
        $this->card($this->gerente, 'riesgo', $riesgo->id)
            ->assertSee('Revisión inicial')
            ->assertSee('Ver qué falta')
            ->assertSee('#objetivos:not([data-editando])', false)
            ->assertSee('#valor [data-revision-recalcular]', false)
            ->call('abrirPanel')
            ->assertSee('No tiene evaluación vigente')
            ->assertSee('No tiene objetivos asociados.')
            ->assertSee('Asociar objetivos')
            ->assertSee('0 de');
    }

    #[Test]
    public function el_boton_recalcular_aparece_solo_para_quien_puede_recalcular(): void
    {
        $riesgo = $this->riesgoDeLaCarga();
        $ruta = route('gestionriesgos.riesgos.recalcular', $riesgo);

        $this->panel($this->gerente, 'riesgo', $riesgo->id)->assertSee($ruta);

        $this->panel($this->comite, 'riesgo', $riesgo->id)
            ->assertSee('No tiene evaluación vigente')
            ->assertDontSee($ruta);
    }

    #[Test]
    public function un_elemento_firmado_muestra_solo_la_linea_de_firma(): void
    {
        $riesgo = $this->riesgoDeLaCarga();
        RevisionInicial::create([
            'revisable_type' => $riesgo->getMorphClass(),
            'revisable_id' => $riesgo->id,
            'gerencia_id' => $this->sistemas->id,
            'firmado_por_id' => $this->gerente->id,
            'firmado_en' => now(),
        ]);

        $this->card($this->gerente, 'riesgo', $riesgo->id)
            ->assertSee('Revisión inicial completada por')
            ->assertSee($this->gerente->realname)
            ->assertDontSee('No tiene evaluación vigente')
            ->assertDontSee('data-revision-recalcular', false);
    }

    #[Test]
    public function con_la_revision_apagada_la_ficha_no_muestra_nada(): void
    {
        config(['gestionriesgos.revision_inicial.activa' => false]);
        $riesgo = $this->riesgoDeLaCarga();

        $this->card($this->gerente, 'riesgo', $riesgo->id)
            ->assertDontSee('Para la revisión inicial')
            ->assertDontSee('No tiene evaluación vigente');
    }

    #[Test]
    public function un_elemento_creado_en_el_sistema_no_muestra_la_revision_inicial(): void
    {
        // D-102: aunque esté aprobado y con inconsistencias, si no vino de la carga no se revisa.
        $atributos = ['area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id, 'estado_id' => Estado::aprobado()->id];
        $casos = [
            'riesgo' => Riesgo::factory()->create([...$atributos, 'evaluacion' => null]),
            'control' => Control::factory()->sinEje()->create($atributos),
            'objetivo' => Objetivo::create(['nombre' => 'Objetivo nuevo', ...$atributos]),
            'plan' => PlanAccion::factory()->sinValorar()->create($atributos),
        ];

        foreach ($casos as $tipo => $elemento) {
            $this->assertFalse($elemento->fresh()->carga_inicial, $tipo);

            $this->card($this->gerente, $tipo, $elemento->id)
                ->assertViewHas('visible', false)
                ->assertDontSee('Revisión inicial')
                ->call('firmar')
                ->assertStatus(404);
        }

        $this->assertSame(0, RevisionInicial::count());
    }

    #[Test]
    public function la_card_aparece_en_las_cuatro_fichas_revisables(): void
    {
        $atributos = ['area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id];
        $fichas = [
            'gestionriesgos.riesgos.show' => $this->riesgoDeLaCarga(),
            'gestionriesgos.controles.show' => Control::factory()->cargaInicial()->valorado()->create($atributos),
            'gestionriesgos.objetivos.show' => Objetivo::forceCreate(['carga_inicial' => true, 'nombre' => 'Objetivo', ...$atributos]),
            'gestionriesgos.planes.show' => PlanAccion::factory()->cargaInicial()->create($atributos),
        ];

        foreach ($fichas as $ruta => $elemento) {
            $this->actingAs($this->gerente)->get(route($ruta, $elemento))
                ->assertOk()
                ->assertSeeLivewire(PendientesFicha::class);
        }
    }

    #[Test]
    public function la_ficha_de_tarea_no_muestra_la_card(): void
    {
        // D-091: la tarea se revisa con su plan.
        $tarea = Tarea::factory()->create(['area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id]);

        $this->actingAs($this->gerente)->get(route('gestionriesgos.tareas.show', $tarea))
            ->assertOk()
            ->assertDontSeeLivewire(PendientesFicha::class);
    }

    #[Test]
    public function desde_la_ficha_el_gerente_firma(): void
    {
        $this->panel($this->gerente, 'control', $this->control->id)
            ->assertSee('Marcar revisión completa')
            ->call('firmar')
            ->assertHasNoErrors()
            ->assertSee('Revisión inicial completada por');

        $this->assertEquals($this->gerente->id, RevisionInicial::where('revisable_id', $this->control->id)->value('firmado_por_id'));
    }

    #[Test]
    public function desde_la_ficha_el_gerente_valida_y_firma(): void
    {
        $riesgo = Riesgo::factory()->cargaInicial()->aprobado()->create(['area_id' => $this->sistemas->id, 'impacto' => 5, 'probabilidad' => 5, 'evaluacion' => ['metodo' => 'clasica', 'respuestas' => []]]);
        $riesgo->controles()->attach($this->control->id);
        $objetivo = Objetivo::forceCreate(['carga_inicial' => true, 'nombre' => 'Continuidad operativa', 'area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id]);
        $propuesta = $riesgo->actualizaciones()->create([
            'user_id' => $this->coordinador->id,
            'mensaje' => 'Corrección de la carga',
            'estado_id' => Estado::borrador()->id,
            'data' => ['tipo' => 'cambio', 'relaciones' => ['objetivos' => ['agregar' => [$objetivo->id => []]]]],
        ]);

        $this->panel($this->gerente, 'riesgo', $riesgo->id)
            ->assertSee('Enviar a comité y completar (1 cambio)')
            ->call('firmar')
            ->assertHasNoErrors()
            ->assertDispatched('riesgo-actualizado');

        $this->assertEquals('validado', $propuesta->fresh()->estado->nombre);
        $this->assertEquals($this->gerente->id, RevisionInicial::where('revisable_id', $riesgo->id)->value('firmado_por_id'));
    }

    #[Test]
    public function desde_la_ficha_no_se_firma_con_errores(): void
    {
        $riesgo = $this->riesgoDeLaCarga();

        $this->panel($this->gerente, 'riesgo', $riesgo->id)
            // Riesgo aprobado: la otra salida es proponer el borrado (D-058).
            ->assertSee('Arreglá los errores o proponé eliminarlo para poder completar la revisión.')
            ->assertSee('Proponer eliminación')
            ->call('firmar')
            ->assertHasErrors('revision');

        $this->assertDatabaseCount('revisiones_iniciales', 0, 'gestionriesgos');
    }

    #[Test]
    public function desde_la_ficha_el_coordinador_marca_revisado(): void
    {
        $this->panel($this->coordinador, 'control', $this->control->id)
            ->assertSee('Marcar revisado')
            ->assertDontSee("wire:click=\"abrir('firmar')\"", false)
            ->call('marcarRevisado')
            ->assertHasNoErrors()
            ->assertSee('Revisado por');

        $revision = RevisionInicial::where('revisable_id', $this->control->id)->firstOrFail();
        $this->assertEquals($this->coordinador->id, $revision->revisado_por_id);
        $this->assertNull($revision->firmado_en);
    }

    #[Test]
    public function quien_no_firma_recibe_403_desde_la_ficha(): void
    {
        $this->card($this->comite, 'control', $this->control->id)
            ->assertDontSee('Marcar revisado')
            ->call('firmar')
            ->assertForbidden();
        $this->card($this->comite, 'control', $this->control->id)->call('marcarRevisado')->assertForbidden();
        $this->card($this->coordinador, 'control', $this->control->id)->call('firmar')->assertForbidden();
        $this->card($this->gerente, 'control', $this->control->id)->call('marcarRevisado')->assertForbidden();

        $this->assertDatabaseCount('revisiones_iniciales', 0, 'gestionriesgos');
    }

    #[Test]
    public function arreglar_le_pide_al_bloque_que_se_abra_y_el_panel_sigue_abierto(): void
    {
        $riesgo = $this->riesgoDeLaCarga();

        $this->panel($this->gerente, 'riesgo', $riesgo->id)
            ->call('arreglar', 'sin_objetivo')
            ->assertSet('panelAbierto', true)
            ->assertDispatched('revision-arreglar', bloque: 'objetivos', codigo: 'sin_objetivo');
    }

    #[Test]
    public function una_propuesta_en_borrador_se_ve_como_propuesta_en_el_checklist(): void
    {
        $riesgo = $this->riesgoDeLaCarga();
        $objetivo = Objetivo::forceCreate(['carga_inicial' => true, 'nombre' => 'Continuidad operativa', 'area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id]);
        $riesgo->actualizaciones()->create([
            'user_id' => $this->coordinador->id,
            'mensaje' => 'Corrección de la carga',
            'estado_id' => Estado::borrador()->id,
            'data' => ['tipo' => 'cambio', 'relaciones' => ['objetivos' => ['agregar' => [$objetivo->id => []]]]],
        ]);

        $panel = $this->panel($this->gerente, 'riesgo', $riesgo->id)
            ->assertSee('Propuesto, todavía en borrador.')
            ->assertSee('Se envía a comité cuando completes la revisión.');

        // Propuesto no es arreglado (D-024): sigue sin marcarse en la ficha como pendiente.
        $this->assertSame('borrador', $this->estados($panel)['sin_objetivo']);
        $this->assertArrayNotHasKey('objetivos', $panel->viewData('marcas')->all());
    }

    #[Test]
    public function lo_resuelto_con_el_panel_abierto_queda_como_listo(): void
    {
        $riesgo = $this->riesgoDeLaCarga();
        $panel = $this->panel($this->gerente, 'riesgo', $riesgo->id);
        $this->assertSame('error', $this->estados($panel)['sin_objetivo']);

        $riesgo->objetivos()->attach(Objetivo::forceCreate(['carga_inicial' => true, 'nombre' => 'Continuidad operativa', 'area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id])->id);
        $panel->dispatch('riesgo-actualizado');

        $this->assertSame('listo', $this->estados($panel)['sin_objetivo']);
    }

    #[Test]
    public function sin_permiso_de_proponer_el_paso_no_ofrece_arreglarlo(): void
    {
        $riesgo = $this->riesgoDeLaCarga();

        $this->panel($this->ajeno(), 'riesgo', $riesgo->id)
            ->assertDontSee('Asociar objetivos')
            ->assertSee('Ver en la ficha');
    }

    #[Test]
    public function los_bloques_se_abren_al_recibir_revision_arreglar_si_son_el_suyo_y_se_puede(): void
    {
        $riesgo = $this->riesgoDeLaCarga();

        Livewire::actingAs($this->gerente)->test(GestionObjetivos::class, ['riesgo' => $riesgo])
            ->dispatch('revision-arreglar', bloque: 'planes', codigo: 'mitigar_sin_plan')
            ->assertSet('modalAbierto', false)
            ->dispatch('revision-arreglar', bloque: 'objetivos', codigo: 'sin_objetivo')
            ->assertSet('editando', true)
            ->assertSet('modalAbierto', true);

        Livewire::actingAs($this->ajeno())->test(GestionObjetivos::class, ['riesgo' => $riesgo])
            ->dispatch('revision-arreglar', bloque: 'objetivos', codigo: 'sin_objetivo')
            ->assertSet('modalAbierto', false);

        Livewire::actingAs($this->gerente)->test(CambioArea::class, ['modelType' => 'control', 'modelId' => $this->control->id])
            ->dispatch('revision-arreglar', bloque: 'area', codigo: 'sin_area')
            ->assertSet('abierto', true);
    }

    #[Test]
    public function el_item_de_tareas_del_plan_las_lista_y_abre_cada_una(): void
    {
        $plan = PlanAccion::factory()->cargaInicial()->create(['area_id' => $this->sistemas->id, 'user_id' => $this->gerente->id]);
        $tarea = Tarea::factory()->create(['nombre' => 'Relevar tableros', 'area_id' => $this->sistemas->id, 'fecha' => null]);
        $plan->tareas()->attach($tarea->id);

        $this->panel($this->gerente, 'plan', $plan->id)
            ->assertSee('Relevar tableros')
            ->assertSee('Cargar fecha')
            ->call('abrirTarea', $tarea->id)
            ->assertDispatched('ver-tarea', id: $tarea->id, foco: 'editar');
    }
}
