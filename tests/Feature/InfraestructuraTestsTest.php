<?php

namespace Tests\Feature;

use App\Console\Commands\TestsPrepararBases;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La infraestructura de los tests: bases *_testing, el candado que impide tocar las reales y la base
 * mínima que dejan tests:preparar-bases + BaseTestingSeeder.
 */
class InfraestructuraTestsTest extends TestCase
{
    #[Test]
    public function todas_las_conexiones_apuntan_a_bases_testing(): void
    {
        $this->assertSame([], TestsPrepararBases::basesNoTesting());

        foreach (array_keys(TestsPrepararBases::CONEXIONES) as $conexion) {
            $this->assertStringEndsWith('_testing', DB::connection($conexion)->getDatabaseName(), $conexion);
        }
    }

    #[Test]
    public function el_candado_aborta_si_una_conexion_apunta_a_una_base_real(): void
    {
        config(['database.connections.gestionriesgos.database' => 'gestionriesgos_dev']);

        $this->assertSame(['gestionriesgos' => 'gestionriesgos_dev'], TestsPrepararBases::basesNoTesting());
        $this->expectExceptionMessage('gestionriesgos → «gestionriesgos_dev»');

        self::exigirBasesDeTest();
    }

    #[Test]
    public function el_comando_se_niega_a_preparar_si_una_base_no_es_de_test(): void
    {
        config(['database.connections.usuarios.database' => 'usuarios_dev']);

        $this->artisan('tests:preparar-bases')
            ->expectsOutputToContain('usuarios → «usuarios_dev»')
            ->assertFailed();
    }

    #[Test]
    public function las_rutas_de_los_modulos_estan_cargadas(): void
    {
        foreach (['gestionriesgos.riesgos.index', 'seguimientooc.materiales.index', 'usuarios.users.index'] as $ruta) {
            $this->assertTrue(Route::has($ruta), "falta la ruta {$ruta}");
        }
    }

    #[Test]
    public function los_roles_de_gestion_de_riesgos_existen(): void
    {
        $usuario = User::factory()->comite()->create();

        $this->assertTrue($usuario->hasRole(User::ROL_GESTIONRIESGOS_COMITE));
        $this->assertTrue($usuario->can('GestionRiesgos/Riesgos/Aprobar'));
    }
}
