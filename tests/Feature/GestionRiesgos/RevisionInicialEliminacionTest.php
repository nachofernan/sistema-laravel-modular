<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\RevisionInicial\PendientesFicha;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use App\Services\GestionRiesgos\RevisionInicial\DetectorInconsistencias;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La firma de la revisión inicial tiene dos salidas (D-058): resolver las
 * inconsistencias o proponer el borrado. Con la eliminación propuesta todo queda
 * en curso y se firma; si después se rechaza una propuesta en la que se apoyó la
 * firma (la eliminación, o una asociación que arreglaba el otro lado), la firma se
 * anula y el elemento vuelve a la revisión.
 */
#[Group('gestionriesgos-revision-inicial')]
class RevisionInicialEliminacionTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $empleado;

    private User $comite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
        config(['gestionriesgos.revision_inicial.activa' => true]);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia de Producción']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => null]);
    }

    /** Riesgo aprobado sin objetivos: tiene al menos el error sin_objetivo. */
    private function riesgoInconsistente(): Riesgo
    {
        return Riesgo::factory()->cargaInicial()->create([
            'area_id' => $this->gerencia->id,
            'user_id' => $this->empleado->id,
            'estado_id' => Estado::aprobado()->id,
        ]);
    }

    private function hallazgos(Model $elemento, bool $contarBorradores = false): array
    {
        $cargado = DetectorInconsistencias::consulta($elemento::class)->findOrFail($elemento->id);

        return (new DetectorInconsistencias($contarBorradores))->detectar($cargado);
    }

    private function proponerEliminacion(User $user, Riesgo $riesgo): Actualizacion
    {
        $this->actingAs($user)->post(route('gestionriesgos.riesgos.eliminacion', $riesgo), ['observaciones' => 'Ya se realizó.']);

        return Actualizacion::eliminacionPendienteDe($riesgo);
    }

    private function firma(Model $elemento): ?RevisionInicial
    {
        return RevisionInicial::where('revisable_type', $elemento->getMorphClass())->where('revisable_id', $elemento->id)->first();
    }

    #[Test]
    public function una_propuesta_de_eliminacion_deja_todo_en_curso_y_se_firma(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $this->assertTrue(DetectorInconsistencias::tieneErrores($this->hallazgos($riesgo)));

        // La del responsable primario nace en borrador (D-072): la vista previa de
        // "Validar y firmar" ya la cuenta, y la firma la valida.
        $this->proponerEliminacion($this->gerente, $riesgo);

        $hallazgos = collect($this->hallazgos($riesgo, contarBorradores: true));
        $this->assertTrue($hallazgos->every(fn ($h) => $h['severidad'] === DetectorInconsistencias::EN_CURSO));

        RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        $firma = $this->firma($riesgo);
        $this->assertNotNull($firma->firmado_en);
        $this->assertContains('sin_objetivo', $firma->arreglos_pendientes);
    }

    #[Test]
    public function una_eliminacion_en_borrador_no_cuenta_hasta_validarla(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $propuesta = $this->proponerEliminacion($this->empleado, $riesgo);
        $this->assertSame('borrador', $propuesta->estado->nombre);

        $this->assertTrue(DetectorInconsistencias::tieneErrores($this->hallazgos($riesgo)));
        // La vista previa de "Validar y firmar" ya la cuenta.
        $this->assertFalse(DetectorInconsistencias::tieneErrores($this->hallazgos($riesgo, contarBorradores: true)));

        $validados = RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        $this->assertSame(1, $validados);
        $this->assertSame('validado', $propuesta->fresh()->estado->nombre);
        $this->assertNotNull($this->firma($riesgo)->firmado_en);
    }

    #[Test]
    public function si_el_comite_rechaza_la_eliminacion_la_firma_se_anula(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $propuesta = $this->proponerEliminacion($this->gerente, $riesgo);
        RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.actualizaciones.rechazar', $propuesta), ['motivo' => 'Todavía aplica.'])
            ->assertSessionHasNoErrors();

        $firma = $this->firma($riesgo);
        $this->assertNull($firma->firmado_en);
        $this->assertNull($firma->arreglos_pendientes);
        $this->assertTrue(DetectorInconsistencias::tieneErrores($this->hallazgos($riesgo)));
        $this->assertTrue($riesgo->actualizaciones()->where('mensaje', 'like', 'Se anuló la firma de la revisión inicial%')->exists());
    }

    #[Test]
    public function con_la_revision_apagada_un_rechazo_no_anula_la_firma(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $propuesta = $this->proponerEliminacion($this->gerente, $riesgo);
        RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        // D-102: terminada la revisión, no hay a dónde volver; la firma queda como registro.
        config(['gestionriesgos.revision_inicial.activa' => false]);
        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.actualizaciones.rechazar', $propuesta), ['motivo' => 'Todavía aplica.'])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($this->firma($riesgo)->firmado_en);
        $this->assertFalse($riesgo->actualizaciones()->where('mensaje', 'like', 'Se anuló la firma de la revisión inicial%')->exists());
    }

    #[Test]
    public function si_el_comite_aprueba_la_eliminacion_el_riesgo_sale_borrado_y_la_firma_queda(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $propuesta = $this->proponerEliminacion($this->gerente, $riesgo);
        RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        $this->actingAs($this->comite)->post(route('gestionriesgos.actualizaciones.aprobar', $propuesta));

        $this->assertSame('borrado', $riesgo->fresh()->estado->nombre);
        $this->assertNotNull($this->firma($riesgo)->firmado_en);
    }

    #[Test]
    public function si_el_comite_rechaza_la_asociacion_se_anula_la_firma_del_otro_lado(): void
    {
        $objetivo = Objetivo::forceCreate(['carga_inicial' => true,
            'nombre' => 'Objetivo sin riesgos',
            'area_id' => $this->gerencia->id,
            'user_id' => $this->empleado->id,
            'estado_id' => Estado::aprobado()->id,
        ]);
        $riesgo = $this->riesgoInconsistente();
        // Asociar el riesgo al objetivo como propuesta validada que espera al comité.
        $propuesta = $riesgo->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Asocia el objetivo.',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'relaciones' => ['objetivos' => ['attach' => [$objetivo->id]]]],
        ]);

        $this->assertFalse(DetectorInconsistencias::tieneErrores($this->hallazgos($objetivo)));
        RevisionInicial::validarYFirmar($objetivo, $this->gerencia, $this->gerente);
        $this->assertNotNull($this->firma($objetivo)->firmado_en);

        $propuesta->marcarRechazada($this->comite, 'No corresponde.');

        $this->assertNull($this->firma($objetivo)->firmado_en);
        $this->assertTrue($objetivo->actualizaciones()->where('mensaje', 'like', 'Se anuló la firma%')->exists());
    }

    #[Test]
    public function si_el_comite_rechaza_la_fecha_de_una_tarea_se_anula_la_firma_del_plan(): void
    {
        // D-094: la fecha de la tarea es obligatoria y se revisa en su plan.
        $plan = PlanAccion::factory()->cargaInicial()->create(['area_id' => $this->gerencia->id, 'user_id' => $this->empleado->id, 'estado_id' => Estado::aprobado()->id]);
        $plan->riesgos()->attach($this->riesgoInconsistente()->id);
        $tarea = Tarea::factory()->create(['area_id' => $this->gerencia->id, 'fecha' => null, 'porcentaje_avance' => 0, 'estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach($tarea->id);
        $propuesta = $tarea->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Fecha de la tarea.',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'campos' => ['fecha' => '2030-10-30'], 'diff' => ['campos' => ['fecha' => ['antes' => null, 'despues' => '2030-10-30']]]],
        ]);

        $this->assertFalse(DetectorInconsistencias::tieneErrores($this->hallazgos($plan)));
        RevisionInicial::validarYFirmar($plan, $this->gerencia, $this->gerente);
        $this->assertNotNull($this->firma($plan)->firmado_en);

        $propuesta->marcarRechazada($this->comite, 'La fecha no es realista.');

        $this->assertNull($this->firma($plan)->firmado_en);
    }

    #[Test]
    public function un_rechazo_que_no_toca_los_arreglos_no_anula_la_firma(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $this->proponerEliminacion($this->gerente, $riesgo);
        RevisionInicial::validarYFirmar($riesgo, $this->gerencia, $this->gerente);

        // Otra propuesta sobre el mismo riesgo, sin nada que ver con la firma.
        $otra = $riesgo->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Cambia el nombre.',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Otro nombre']],
        ]);
        $otra->marcarRechazada($this->comite, 'No.');

        $this->assertNotNull($this->firma($riesgo)->firmado_en);
    }

    #[Test]
    public function la_card_de_la_ficha_ofrece_proponer_la_eliminacion_con_errores_abiertos(): void
    {
        $control = Control::factory()->cargaInicial()->create([
            'area_id' => $this->gerencia->id,
            'user_id' => $this->empleado->id,
            'estado_id' => Estado::aprobado()->id,
        ]);
        $riesgo = $this->riesgoInconsistente();

        // El pie del checklist (D-093) ofrece la salida de proponer el borrado.
        $final = fn () => Livewire::actingAs($this->gerente)->test(PendientesFicha::class, ['tipo' => 'riesgo', 'modeloId' => $riesgo->id])->call('abrirPanel');

        $final()->assertSee('o proponé eliminarlo para poder completar la revisión', false);

        $this->proponerEliminacion($this->gerente, $riesgo);

        $final()->assertDontSee('o proponé eliminarlo para poder completar la revisión', false);

        $this->actingAs($this->gerente)->get(route('gestionriesgos.controles.show', $control))
            ->assertOk()
            ->assertSee(route('gestionriesgos.controles.eliminacion', $control), false);
    }

    #[Test]
    public function con_la_eliminacion_propuesta_el_checklist_no_da_los_temas_por_resueltos(): void
    {
        $riesgo = $this->riesgoInconsistente();
        $propuesta = $this->proponerEliminacion($this->empleado, $riesgo);
        $panel = fn () => Livewire::actingAs($this->gerente)->test(PendientesFicha::class, ['tipo' => 'riesgo', 'modeloId' => $riesgo->id])->call('abrirPanel');

        // En borrador: los temas no se ven arreglados uno por uno, se ve la eliminación.
        $prueba = $panel();
        $this->assertSame('borrador', $prueba->viewData('eliminacion'));
        $this->assertTrue($prueba->viewData('items')->every(fn ($i) => $i['estado'] === 'eliminacion'));
        $this->assertSame(0, $prueba->viewData('errores'));
        $prueba->assertSee('Se propone eliminarlo')
            ->assertSee('Eliminación propuesta, todavía en borrador')
            ->assertDontSee('resueltos')
            ->assertDontSee('Proponer eliminación');

        // Enviada a comité: igual, con su leyenda.
        $propuesta->update(['estado_id' => Estado::validado()->id]);
        $prueba = $panel();
        $this->assertSame('enviada', $prueba->viewData('eliminacion'));
        $this->assertTrue($prueba->viewData('items')->every(fn ($i) => $i['estado'] === 'eliminacion'));
        $prueba->assertSee('Propuesta de eliminación enviada a comité')->assertDontSee('resueltos');
    }
}
