<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Reuniones del comité (D-061, D-070): ABM sólo para coordinación del comité y admin del módulo
 * (permiso GestionRiesgos/Comites/Gestionar); verlas es de todo el módulo. La ficha separa lo
 * resuelto en altas / cambios / bajas y la próxima reunión muestra el orden del día de Pendientes.
 */
#[Group('gestionriesgos-flujo')]
class ReunionComiteTest extends TestCase
{
    private Area $gerencia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
    }

    private function usuario(string $estado): User
    {
        return User::factory()->{$estado}()->create(['area_id' => $this->gerencia->id]);
    }

    public static function conAcceso(): array
    {
        return ['coordinación del comité' => ['comite'], 'admin de gestión de riesgos' => ['adminGestionRiesgos']];
    }

    public static function soloVen(): array
    {
        return [
            'colaborador' => ['colaborador'],
            'responsable primario' => ['responsablePrimario'],
            'auditor' => ['auditor'],
            'oficial de cumplimiento' => ['oficialCumplimiento'],
        ];
    }

    #[Test]
    #[DataProvider('conAcceso')]
    public function comite_y_admin_dan_de_alta_editan_y_borran_reuniones(string $estado): void
    {
        $usuario = $this->usuario($estado);

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.index'))->assertOk();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.create'))->assertOk();

        $this->actingAs($usuario)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '12/2026', 'fecha' => '2026-11-05'])
            ->assertSessionHasNoErrors();
        $reunion = ReunionComite::where('numero', '12/2026')->sole();
        $this->assertSame('2026-11-05', $reunion->fecha->toDateString());

        $this->actingAs($usuario)
            ->patch(route('gestionriesgos.reuniones-comite.update', $reunion), ['numero' => '13/2026', 'fecha' => '2026-11-06'])
            ->assertSessionHasNoErrors();
        $this->assertSame('13/2026', $reunion->fresh()->numero);

        $this->actingAs($usuario)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))
            ->assertRedirect(route('gestionriesgos.reuniones-comite.index'));
        $this->assertNull($reunion->fresh());
    }

    #[Test]
    #[DataProvider('soloVen')]
    public function un_usuario_del_modulo_ve_las_reuniones_pero_no_las_gestiona(string $estado): void
    {
        $usuario = $this->usuario($estado);
        $reunion = ReunionComite::create(['numero' => '1', 'fecha' => '2026-10-01']);

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.index'))->assertOk();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.show', $reunion))->assertOk()
            ->assertDontSee(route('gestionriesgos.reuniones-comite.edit', $reunion));

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.create'))->assertForbidden();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.edit', $reunion))->assertForbidden();
        $this->actingAs($usuario)->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '2', 'fecha' => '2026-10-01'])->assertForbidden();
        $this->actingAs($usuario)->patch(route('gestionriesgos.reuniones-comite.update', $reunion), ['numero' => '3', 'fecha' => '2026-10-01'])->assertForbidden();
        $this->actingAs($usuario)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))->assertForbidden();

        $this->assertSame(1, ReunionComite::count());
        $this->assertSame('1', $reunion->fresh()->numero);
    }

    #[Test]
    public function sin_rol_del_modulo_no_ve_las_reuniones(): void
    {
        $usuario = User::factory()->create(['area_id' => $this->gerencia->id]);
        $reunion = ReunionComite::create(['numero' => '1', 'fecha' => '2026-10-01']);

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.index'))->assertForbidden();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.show', $reunion))->assertForbidden();
    }

    #[Test]
    public function el_numero_es_unico_y_obligatorio(): void
    {
        $comite = $this->usuario('comite');
        $existente = ReunionComite::create(['numero' => '7', 'fecha' => '2026-10-01']);

        $this->actingAs($comite)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '7', 'fecha' => '2026-10-05'])
            ->assertSessionHasErrors(['numero']);
        $this->actingAs($comite)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '', 'fecha' => ''])
            ->assertSessionHasErrors(['numero', 'fecha']);

        // Al editar, su propio número no cuenta como repetido.
        $this->actingAs($comite)
            ->patch(route('gestionriesgos.reuniones-comite.update', $existente), ['numero' => '7', 'fecha' => '2026-10-02'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ReunionComite::count());
    }

    #[Test]
    public function se_puede_programar_una_reunion_futura(): void
    {
        $this->actingAs($this->usuario('comite'))
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '30', 'fecha' => today()->addWeek()->toDateString()])
            ->assertSessionHasNoErrors();

        $reunion = ReunionComite::where('numero', '30')->sole();
        $this->assertTrue($reunion->esProxima());
        $this->assertSame('proxima', $reunion->situacion);
    }

    #[Test]
    public function una_reunion_futura_no_aparece_en_el_select_ni_se_acepta_al_aprobar(): void
    {
        $comite = $this->usuario('comite');
        $hoy = ReunionComite::create(['numero' => '40', 'fecha' => today()]);
        $futura = ReunionComite::create(['numero' => '41', 'fecha' => today()->addDays(3)]);

        $this->assertSame([$hoy->id], ReunionComite::opciones()->keys()->all());

        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $futura->id]])
            ->assertSessionHasErrors('comite.reunion_id');
        $this->assertSame('validado', $control->fresh()->estado->nombre);

        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $hoy->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('aprobado', $control->fresh()->estado->nombre);
    }

    #[Test]
    public function una_reunion_con_aprobaciones_no_se_borra(): void
    {
        $comite = $this->usuario('comite');
        $reunion = ReunionComite::create(['numero' => '5', 'fecha' => '2026-10-01']);
        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $reunion->id]]);

        $this->assertFalse($comite->can('delete', $reunion));
        $this->actingAs($comite)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))->assertForbidden();
        $this->assertNotNull($reunion->fresh());
    }

    /** Registro aprobado en la reunión, con la forma que dejan aprobar o establecer como comité. */
    private function resueltoEn(ReunionComite $reunion, $entidad, User $comite, array $data, string $mensaje): Actualizacion
    {
        return $entidad->actualizaciones()->create([
            'user_id' => $comite->id,
            'mensaje' => $mensaje,
            'estado_id' => Estado::aprobado()->id,
            'aprobado_por_id' => $comite->id,
            'aprobado_en' => now(),
            'reunion_comite_id' => $reunion->id,
            'data' => $data,
        ]);
    }

    #[Test]
    public function la_ficha_separa_lo_resuelto_en_altas_cambios_y_bajas(): void
    {
        $comite = $this->usuario('comite');
        $reunion = ReunionComite::create(['numero' => '9', 'fecha' => '2026-10-01']);
        $otra = ReunionComite::create(['numero' => '10', 'fecha' => '2026-10-02']);

        $alta = Control::factory()->valorado()->create(['nombre' => 'Control nuevo', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $enOtra = Control::factory()->valorado()->create(['nombre' => 'Control de otra reunión', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $alta), ['comite' => ['reunion_id' => $reunion->id]]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $enOtra), ['comite' => ['reunion_id' => $otra->id]]);

        $aprobado = Control::factory()->create(['nombre' => 'Control cambiado', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $cambio = $this->resueltoEn($reunion, $aprobado, $comite, [
            'tipo' => 'cambio', 'diff' => ['campos' => ['nombre' => ['antes' => 'Viejo', 'despues' => 'Control cambiado']]],
        ], 'Ajuste de nombre');

        $eliminado = Control::factory()->create(['nombre' => 'Control dado de baja', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $baja = $this->resueltoEn($reunion, $eliminado, $comite, [
            'tipo' => 'cambio', 'eliminacion' => true, 'diff' => ['campos' => ['estado' => ['antes' => 'aprobado', 'despues' => 'borrado']]],
        ], 'Ya no aplica');
        $eliminado->delete();

        $this->actingAs($this->usuario('colaborador'))->get(route('gestionriesgos.reuniones-comite.show', $reunion))
            ->assertOk()
            ->assertViewHas('ordenDelDia', null)
            ->assertViewHas('resuelto', fn ($r) => collect($r['alta'])->pluck('nombre')->all() === ['Control nuevo']
                && collect($r['cambio'])->pluck('clave')->all() === ["resuelto-{$cambio->id}"]
                && collect($r['baja'])->pluck('clave')->all() === ["resuelto-{$baja->id}"]
                && $r['baja'][0]['nombre'] === 'Control dado de baja'
                && $r['baja'][0]['url'] === null)
            ->assertSee('Ajuste de nombre')
            ->assertSee('Ya no aplica')
            ->assertSee(route('gestionriesgos.controles.show', $alta))
            ->assertDontSee('Control de otra reunión');
    }

    #[Test]
    public function una_aprobacion_cuyo_comite_se_corrigio_aparece_solo_en_la_reunion_vigente(): void
    {
        $comite = $this->usuario('comite');
        $original = ReunionComite::create(['numero' => '11', 'fecha' => '2026-10-01']);
        $corregida = ReunionComite::create(['numero' => '12', 'fecha' => '2026-10-08']);

        $control = Control::factory()->valorado()->create(['nombre' => 'Control corregido', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $original->id]]);
        $aprobacion = Actualizacion::ultimaAprobacionDe($control->fresh());
        Actualizacion::registrarComite($comite, $control->fresh(), $aprobacion, ['reunion_id' => $corregida->id]);

        $this->actingAs($comite)->get(route('gestionriesgos.reuniones-comite.show', $original))
            ->assertViewHas('resuelto', fn ($r) => $r['alta'] === [] && $r['cambio'] === [] && $r['baja'] === []);
        $this->actingAs($comite)->get(route('gestionriesgos.reuniones-comite.show', $corregida))
            ->assertViewHas('resuelto', fn ($r) => collect($r['alta'])->pluck('nombre')->all() === ['Control corregido']
                && $r['alta'][0]['carga_posterior'] !== null);
    }

    #[Test]
    public function la_proxima_reunion_muestra_el_orden_del_dia_de_pendientes(): void
    {
        $proxima = ReunionComite::create(['numero' => '20', 'fecha' => today()->addDays(5)]);
        $siguiente = ReunionComite::create(['numero' => '21', 'fecha' => today()->addDays(30)]);

        $validado = Control::factory()->valorado()->create(['nombre' => 'Control para aprobar', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        Control::factory()->valorado()->create(['nombre' => 'Control en borrador', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::borrador()->id]);
        $aprobado = Control::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $propuesta = $aprobado->actualizaciones()->create([
            'user_id' => $this->usuario('responsablePrimario')->id,
            'mensaje' => 'Propuesta para el comité',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'diff' => ['campos' => ['nombre' => ['antes' => 'A', 'despues' => 'B']]]],
        ]);

        // Lo ve cualquiera del módulo, sin botones de acción.
        $this->actingAs($this->usuario('colaborador'))->get(route('gestionriesgos.reuniones-comite.show', $proxima))
            ->assertOk()
            ->assertViewHas('ordenDelDia', fn ($o) => $o['colas']['alta'] === ["control-{$validado->id}"]
                && $o['colas']['cambio'] === ["actualizacion-{$propuesta->id}"]
                && collect($o['detalles'])->every(fn ($d) => ! $d['puede_accion'] && ! $d['puede_rechazar']))
            ->assertSee('Control para aprobar')
            ->assertSee('Propuesta para el comité')
            ->assertDontSee('Control en borrador');

        // La que viene después todavía no arma orden del día.
        $this->actingAs($this->usuario('colaborador'))->get(route('gestionriesgos.reuniones-comite.show', $siguiente))
            ->assertOk()
            ->assertViewHas('ordenDelDia', null)
            ->assertDontSee('Control para aprobar');

        // El listado destaca la próxima con su conteo.
        $this->actingAs($this->usuario('colaborador'))->get(route('gestionriesgos.reuniones-comite.index'))
            ->assertOk()
            ->assertViewHas('ordenDelDia', ['alta' => 1, 'cambio' => 1, 'baja' => 0])
            ->assertSee('2 temas en el orden del día');
    }

    #[Test]
    public function el_pdf_del_orden_del_dia_solo_existe_para_la_proxima_reunion(): void
    {
        $colaborador = $this->usuario('colaborador');
        $pasada = ReunionComite::create(['numero' => '1', 'fecha' => '2026-10-01']);
        $proxima = ReunionComite::create(['numero' => '2', 'fecha' => today()->addDay()]);

        $this->actingAs($colaborador)->get(route('gestionriesgos.reuniones-comite.orden-del-dia', $proxima))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($colaborador)->get(route('gestionriesgos.reuniones-comite.orden-del-dia', $pasada))
            ->assertNotFound();
    }
}
