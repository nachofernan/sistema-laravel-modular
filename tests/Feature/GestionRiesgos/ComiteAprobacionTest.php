<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Actualizaciones\AccionActualizacionModal;
use App\Livewire\GestionRiesgos\Actualizaciones\GestionActualizaciones;
use App\Livewire\GestionRiesgos\ValidacionCascadaModal;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Comité que dictamina cada aprobación (D-039, D-061): la reunión de comité, opcional,
 * en la Actualizacion que deja la aprobación de un elemento o de una propuesta.
 */
#[Group('gestionriesgos-flujo')]
class ComiteAprobacionTest extends TestCase
{
    private Area $gerencia;

    private User $comite;

    private User $gerente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
    }

    private function reunion(string $numero, string $fecha = '2026-10-01'): ReunionComite
    {
        return ReunionComite::create(['numero' => $numero, 'fecha' => $fecha]);
    }

    private function aprobacionDe($elemento): Actualizacion
    {
        return $elemento->actualizaciones()
            ->where('estado_id', Estado::aprobado()->id)
            ->where('mensaje', 'like', 'Aprobado por%')
            ->latest('id')->firstOrFail();
    }

    private function propuestaValidadaSobreControlAprobado(): Actualizacion
    {
        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);

        return $control->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Cambio de nombre',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Control renombrado']],
        ]);
    }

    #[Test]
    public function aprobar_en_cascada_guarda_el_comite_en_el_elemento_y_sus_hijos(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $tarea = Tarea::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $plan->tareas()->attach($tarea->id);
        $reunion = $this->reunion('15/2026', '2026-10-20');

        Livewire::actingAs($this->comite)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'plan', $plan->id, 'aprobar')
            ->set('comite.reunion_id', $reunion->id)
            ->call('confirmar')
            ->assertHasNoErrors();

        foreach ([$plan, $tarea] as $elemento) {
            $this->assertSame('aprobado', $elemento->fresh()->estado->nombre);
            $this->assertSame($reunion->id, $this->aprobacionDe($elemento)->reunion_comite_id);
        }
    }

    #[Test]
    public function aprobar_sin_comite_aprueba_igual_y_lo_deja_en_null(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);

        Livewire::actingAs($this->comite)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'plan', $plan->id, 'aprobar')
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertSame('aprobado', $plan->fresh()->estado->nombre);
        $this->assertNull($this->aprobacionDe($plan)->comiteVigente());
    }

    #[Test]
    public function una_reunion_inexistente_se_rechaza_al_aprobar(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);

        Livewire::actingAs($this->comite)
            ->test(ValidacionCascadaModal::class)
            ->call('abrir', 'plan', $plan->id, 'aprobar')
            ->set('comite.reunion_id', 999999)
            ->call('confirmar')
            ->assertHasErrors(['comite.reunion_id']);

        $this->assertSame('validado', $plan->fresh()->estado->nombre);
    }

    #[Test]
    public function aprobar_por_la_ruta_guarda_el_comite_si_viene(): void
    {
        $conComite = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $sinComite = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $reunion = $this->reunion('7', '2026-09-01');

        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.controles.aprobar', $conComite), ['comite' => ['reunion_id' => $reunion->id]])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.controles.aprobar', $sinComite))
            ->assertSessionHasNoErrors();

        $this->assertSame($reunion->id, $this->aprobacionDe($conComite)->reunion_comite_id);
        $this->assertSame('aprobado', $sinComite->fresh()->estado->nombre);
        $this->assertNull($this->aprobacionDe($sinComite)->comiteVigente());
    }

    #[Test]
    public function aprobar_una_propuesta_guarda_el_comite(): void
    {
        $propuesta = $this->propuestaValidadaSobreControlAprobado();
        $reunion = $this->reunion('12');

        Livewire::actingAs($this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'control', 'modelId' => $propuesta->actualizable_id, 'variante' => 'timeline'])
            ->dispatch('resolver-actualizacion', id: $propuesta->id, accion: 'aprobar', comite: ['reunion_id' => $reunion->id]);

        $propuesta->refresh();
        $this->assertSame('aprobado', $propuesta->estado->nombre);
        $this->assertSame('Control renombrado', $propuesta->actualizable->fresh()->nombre);
        $this->assertSame($reunion->id, $propuesta->reunion_comite_id);
    }

    #[Test]
    public function aprobar_una_propuesta_desde_pendientes_guarda_el_comite(): void
    {
        $propuesta = $this->propuestaValidadaSobreControlAprobado();
        $reunion = $this->reunion('3');

        Livewire::actingAs($this->comite)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $propuesta->id, 'aprobar')
            ->set('comite.reunion_id', $reunion->id)
            ->call('confirmar')
            ->assertHasNoErrors();

        $propuesta->refresh();
        $this->assertSame('aprobado', $propuesta->estado->nombre);
        $this->assertSame($reunion->id, $propuesta->reunion_comite_id);
    }

    private function controlAprobadoPorRuta(array $datos = []): Control
    {
        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($this->comite)->post(route('gestionriesgos.controles.aprobar', $control), $datos);

        return $control->fresh();
    }

    private function cargarComite($control, ?int $aprobacionId, array $comite, ?User $usuario = null)
    {
        return Livewire::actingAs($usuario ?? $this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'control', 'modelId' => $control->id, 'variante' => 'timeline'])
            ->dispatch('registrar-comite', aprobacionId: $aprobacionId, comite: $comite);
    }

    #[Test]
    public function una_segunda_carga_corrige_el_comite_sin_tocar_la_aprobacion(): void
    {
        $control = $this->controlAprobadoPorRuta();
        $aprobacion = $this->aprobacionDe($control);
        $primera = $this->reunion('10', '2026-08-01');
        $segunda = $this->reunion('11');

        $this->cargarComite($control, $aprobacion->id, ['reunion_id' => $primera->id])->assertHasNoErrors();
        $this->cargarComite($control, $aprobacion->id, ['reunion_id' => $segunda->id])->assertHasNoErrors();

        $aprobacion->refresh();
        $this->assertNull($aprobacion->reunion_comite_id, 'la aprobación original no se reescribe');
        $this->assertCount(2, $aprobacion->registrosComite);
        $this->assertTrue($segunda->is($aprobacion->comiteVigente()));
        $this->assertTrue($segunda->is(Actualizacion::comiteVigenteDe($control)));
    }

    #[Test]
    public function el_comite_se_carga_desde_la_ficha_de_un_elemento_sin_registro_de_aprobacion(): void
    {
        // Como lo sembrado: aprobado sin "Aprobado por…" en el historial.
        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $this->assertNull(Actualizacion::comiteVigenteDe($control));
        $reunion = $this->reunion('1');

        $this->cargarComite($control, null, ['reunion_id' => $reunion->id])
            ->assertHasNoErrors();

        $registro = $control->actualizaciones()->where('data->tipo', 'comite')->sole();
        $this->assertNull($registro->comite_de_id);
        $this->assertSame('Comité N° 1 del 01/10/2026 para la aprobación', $registro->mensaje);
        $this->assertTrue($reunion->is(Actualizacion::comiteVigenteDe($control)));
    }

    #[Test]
    public function desde_la_ficha_se_carga_sobre_la_ultima_aprobacion(): void
    {
        $cuatro = $this->reunion('4');
        $cinco = $this->reunion('5');
        $control = $this->controlAprobadoPorRuta(['comite' => ['reunion_id' => $cuatro->id]]);

        $this->cargarComite($control, null, ['reunion_id' => $cinco->id])->assertHasNoErrors();

        $aprobacion = $this->aprobacionDe($control);
        $this->assertSame($cuatro->id, $aprobacion->reunion_comite_id);
        $this->assertSame($aprobacion->id, $control->actualizaciones()->where('data->tipo', 'comite')->sole()->comite_de_id);
        $this->assertTrue($cinco->is(Actualizacion::comiteVigenteDe($control)));
    }

    #[Test]
    public function una_edicion_directa_del_comite_queda_como_aprobacion_y_admite_comite(): void
    {
        $control = $this->controlAprobadoPorRuta();

        $edicion = Actualizacion::registrarCambioCampos($control, $this->comite, 'Ajuste de nombre', ['nombre' => 'Control ajustado']);

        $edicion->refresh();
        $this->assertSame('aprobado', $edicion->estado->nombre);
        $this->assertEquals($this->comite->id, $edicion->aprobado_por_id);
        $this->assertTrue($edicion->esAprobacion());

        $reunion = $this->reunion('20');
        $this->cargarComite($control, $edicion->id, ['reunion_id' => $reunion->id])->assertHasNoErrors();
        $this->assertTrue($reunion->is($edicion->fresh()->comiteVigente()));

        // La propuesta del gerente sobre algo aprobado no nace aprobada: no es una aprobación.
        $propuesta = Actualizacion::registrarCambioCampos($control->fresh(), $this->gerente, 'Otra', ['nombre' => 'Otro nombre']);
        $this->assertNull($propuesta->fresh()->aprobado_por_id);
        $this->assertFalse($propuesta->fresh()->esAprobacion());
    }

    #[Test]
    public function la_ficha_y_la_actividad_muestran_el_comite(): void
    {
        $reunion = $this->reunion('4', '2026-10-15');
        $control = $this->controlAprobadoPorRuta(['comite' => ['reunion_id' => $reunion->id]]);

        $this->actingAs($this->comite)->get(route('gestionriesgos.controles.show', $control))
            ->assertOk()
            ->assertSee('Comité N° 4 · 15/10/2026')
            ->assertSee('Corregir comité')
            ->assertSee(route('gestionriesgos.reuniones-comite.show', $reunion));

        Livewire::actingAs($this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'control', 'modelId' => $control->id, 'variante' => 'timeline'])
            ->call('abrirActividad')
            ->assertSee('Comité N° 4 · 15/10/2026');

        // El gerente ve el comité y entra a la ficha de la reunión (D-070), pero no puede corregirlo.
        $this->actingAs($this->gerente)->get(route('gestionriesgos.controles.show', $control))
            ->assertOk()
            ->assertSee('Comité N° 4 · 15/10/2026')
            ->assertDontSee('Corregir comité')
            ->assertSee(route('gestionriesgos.reuniones-comite.show', $reunion));
    }

    #[Test]
    public function cargar_el_comite_exige_la_reunion(): void
    {
        $control = $this->controlAprobadoPorRuta();

        $this->cargarComite($control, null, ['reunion_id' => ''])->assertHasErrors('comite.reunion_id');
        $this->cargarComite($control, null, ['reunion_id' => 999999])->assertHasErrors('comite.reunion_id');
        $this->assertSame(0, $control->actualizaciones()->where('data->tipo', 'comite')->count());
    }

    #[Test]
    public function solo_el_comite_carga_el_comite_y_solo_sobre_una_aprobacion(): void
    {
        $control = $this->controlAprobadoPorRuta();
        $aprobacion = $this->aprobacionDe($control);
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $uno = ['reunion_id' => $this->reunion('1')->id];
        $dos = ['reunion_id' => $this->reunion('2')->id];

        // Gerente y empleado del área: 403.
        foreach ([$this->gerente, $empleado] as $usuario) {
            $this->assertFalse($usuario->can('registrarComite', [Actualizacion::class, $control, $aprobacion]));
            $this->cargarComite($control, $aprobacion->id, $uno, $usuario)->assertForbidden();
        }

        // Una propuesta todavía validada no es una aprobación.
        $propuesta = $control->actualizaciones()->create([
            'user_id' => $this->gerente->id, 'mensaje' => 'Cambio', 'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Otro']],
        ]);
        $this->cargarComite($control, $propuesta->id, $uno)->assertForbidden();

        // Un registro de comité tampoco: se corrige sobre la aprobación.
        $this->cargarComite($control, $aprobacion->id, $uno);
        $registro = $control->actualizaciones()->where('data->tipo', 'comite')->sole();
        $this->cargarComite($control, $registro->id, $dos)->assertForbidden();

        // La aprobación de otro elemento, desde este: 403.
        $otro = $this->controlAprobadoPorRuta();
        $this->cargarComite($control, $this->aprobacionDe($otro)->id, $uno)->assertForbidden();

        // Un elemento que no está aprobado: 403.
        $validado = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->assertFalse($this->comite->can('registrarComite', [Actualizacion::class, $validado]));
        $this->cargarComite($validado, null, $uno)->assertForbidden();

        $this->assertSame(1, Actualizacion::where('data->tipo', 'comite')->count());
    }
}
