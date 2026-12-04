<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Revisión de la carga inicial (D-024): quién revisa y quién firma cada
 * elemento ante cada gerencia, y las reglas de la firma (errores bloquean,
 * advertencias exigen comentario, cada elemento lo firma la gerencia de su área).
 */
#[Group('gestionriesgos-revision-inicial')]
class RevisionInicialTest extends TestCase
{
    private Area $sistemas;

    private Area $coordinacion;

    private Area $finanzas;

    private User $gerenteSistemas;

    private User $coordinador;

    private User $empleadoCoordinacion;

    private User $gerenteFinanzas;

    private User $comite;

    private User $auditor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
        config(['gestionriesgos.revision_inicial.activa' => true]);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->sistemas = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Sistemas', 'area_id' => $raiz->id]);
        $this->coordinacion = Area::factory()->create(['nombre' => 'Coordinación Infraestructura', 'area_id' => $this->sistemas->id]);
        $this->finanzas = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Finanzas', 'area_id' => $raiz->id]);

        $this->gerenteSistemas = User::factory()->responsablePrimario()->create(['area_id' => $this->sistemas->id]);
        $this->coordinador = User::factory()->colaborador()->create(['area_id' => $this->coordinacion->id]);
        $this->empleadoCoordinacion = User::factory()->colaborador()->create(['area_id' => $this->coordinacion->id]);
        $this->gerenteFinanzas = User::factory()->responsablePrimario()->create(['area_id' => $this->finanzas->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
        $this->auditor = User::factory()->auditor()->create(['area_id' => $this->finanzas->id]);
    }

    private function control(User $responsable): Control
    {
        return Control::factory()->create([
            'area_id' => $this->coordinacion->id,
            'user_id' => $responsable->id,
            'estado_id' => Estado::aprobado()->id,
        ]);
    }

    private function puede(User $user, string $accion, Model $elemento, Area $gerencia): bool
    {
        return $user->can($accion, [RevisionInicial::class, $elemento, $gerencia]);
    }

    #[Test]
    public function el_coordinador_revisa_un_elemento_de_su_area_pero_no_lo_firma(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        $this->assertTrue($this->puede($this->coordinador, 'revisar', $control, $this->sistemas));
        $this->assertTrue($this->puede($this->empleadoCoordinacion, 'revisar', $control, $this->sistemas));
        $this->assertFalse($this->puede($this->coordinador, 'firmar', $control, $this->sistemas));

        $revision = RevisionInicial::registrarRevisado($control, $this->sistemas, $this->coordinador, 'Visto con el equipo.');

        $this->assertEquals($this->coordinador->id, $revision->revisado_por_id);
        $this->assertNotNull($revision->revisado_en);
        $this->assertNull($revision->firmado_en);
    }

    #[Test]
    public function el_gerente_firma_en_su_gerencia_y_no_en_otra(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        $this->assertTrue($this->puede($this->gerenteSistemas, 'firmar', $control, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'firmar', $control, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'revisar', $control, $this->sistemas));
        // Finanzas no es una gerencia firmante de este control.
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'firmar', $control, $this->finanzas));
    }

    #[Test]
    public function si_el_responsable_es_la_gerente_solo_ella_firma(): void
    {
        $control = $this->control($this->gerenteSistemas);

        $this->assertFalse($this->puede($this->coordinador, 'revisar', $control, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteSistemas, 'revisar', $control, $this->sistemas));
        $this->assertTrue($this->puede($this->gerenteSistemas, 'firmar', $control, $this->sistemas));
    }

    #[Test]
    public function en_un_riesgo_solo_su_gerente_completa_la_revision_y_nadie_la_marca_revisada(): void
    {
        // Lo registró el coordinador, pero su responsable es la gerente de Sistemas (D-077).
        $riesgo = Riesgo::factory()->aprobado()->create([
            'area_id' => $this->coordinacion->id,
            'user_id' => $this->coordinador->id,
        ]);

        $this->assertFalse($this->puede($this->coordinador, 'revisar', $riesgo, $this->sistemas));
        $this->assertFalse($this->puede($this->empleadoCoordinacion, 'revisar', $riesgo, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteSistemas, 'revisar', $riesgo, $this->sistemas));
        $this->assertTrue($this->puede($this->gerenteSistemas, 'firmar', $riesgo, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'firmar', $riesgo, $this->sistemas));
    }

    #[Test]
    public function el_gerente_firma_pero_no_revisa(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        $this->assertFalse($this->puede($this->gerenteSistemas, 'revisar', $control, $this->sistemas));
        $this->assertTrue($this->puede($this->gerenteSistemas, 'firmar', $control, $this->sistemas));
    }

    #[Test]
    public function el_comite_y_el_auditor_no_revisan_ni_firman(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        foreach ([$this->comite, $this->auditor] as $usuario) {
            $this->assertFalse($this->puede($usuario, 'revisar', $control, $this->sistemas));
            $this->assertFalse($this->puede($usuario, 'firmar', $control, $this->sistemas));
        }
    }

    #[Test]
    public function con_el_flag_apagado_nadie_revisa_ni_firma(): void
    {
        $control = $this->control($this->empleadoCoordinacion);
        config(['gestionriesgos.revision_inicial.activa' => false]);

        $this->assertFalse($this->puede($this->coordinador, 'revisar', $control, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteSistemas, 'firmar', $control, $this->sistemas));
    }

    #[Test]
    public function no_se_firma_con_errores_abiertos(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        $this->expectException(ValidationException::class);

        try {
            RevisionInicial::registrarFirma($control, $this->sistemas, $this->gerenteSistemas, [
                ['codigo' => 'sin_area', 'severidad' => 'error', 'mensaje' => '...'],
            ], 'Igual lo firmo.');
        } finally {
            $this->assertDatabaseCount('revisiones_iniciales', 0, 'gestionriesgos');
        }
    }

    #[Test]
    public function firmar_con_advertencias_exige_comentario(): void
    {
        $control = $this->control($this->empleadoCoordinacion);
        $hallazgos = [['codigo' => 'mitigacion_en_cero', 'severidad' => 'advertencia', 'mensaje' => '...']];

        try {
            RevisionInicial::registrarFirma($control, $this->sistemas, $this->gerenteSistemas, $hallazgos);
            $this->fail('Firmó con advertencias sin comentario.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('comentario', $e->errors());
        }

        $revision = RevisionInicial::registrarFirma($control, $this->sistemas, $this->gerenteSistemas, $hallazgos, 'Lo aprobó el directorio así.');

        $this->assertEquals($this->gerenteSistemas->id, $revision->firmado_por_id);
        $this->assertSame(['mitigacion_en_cero'], $revision->advertencias_aceptadas);
        // El gerente firma aunque nadie lo haya marcado revisado.
        $this->assertNull($revision->revisado_en);
    }

    #[Test]
    public function firmar_con_un_arreglo_en_curso_no_pide_comentario_y_lo_registra(): void
    {
        $control = $this->control($this->empleadoCoordinacion);

        $revision = RevisionInicial::registrarFirma($control, $this->sistemas, $this->gerenteSistemas, [
            ['codigo' => 'sin_area', 'severidad' => 'en_curso', 'mensaje' => '...'],
        ]);

        $this->assertNotNull($revision->firmado_en);
        $this->assertSame(['sin_area'], $revision->arreglos_pendientes);
        $this->assertNull($revision->advertencias_aceptadas);
    }

    #[Test]
    public function no_se_revisa_ni_se_firma_dos_veces_lo_ya_firmado(): void
    {
        $control = $this->control($this->empleadoCoordinacion);
        RevisionInicial::registrarFirma($control, $this->sistemas, $this->gerenteSistemas, []);

        $this->expectException(ValidationException::class);
        RevisionInicial::registrarRevisado($control, $this->sistemas, $this->coordinador);
    }

    #[Test]
    public function un_riesgo_lo_firma_solo_la_gerencia_de_su_area(): void
    {
        $riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->sistemas->id, 'user_id' => $this->gerenteSistemas->id]);

        $this->assertTrue($this->puede($this->gerenteSistemas, 'firmar', $riesgo, $this->sistemas));
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'firmar', $riesgo, $this->finanzas));
        $this->assertFalse($this->puede($this->gerenteFinanzas, 'firmar', $riesgo, $this->sistemas));
        $this->assertFalse(RevisionInicial::firmadoPorTodas($riesgo->load('revisionesIniciales')));

        RevisionInicial::registrarFirma($riesgo, $this->sistemas, $this->gerenteSistemas, []);
        $this->assertTrue(RevisionInicial::firmadoPorTodas($riesgo->load('revisionesIniciales')));
    }
}
