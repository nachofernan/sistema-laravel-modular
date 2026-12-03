<?php

namespace Tests;

use App\Console\Commands\TestsPrepararBases;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    // Envuelve cada test en transacciones por conexión y las revierte al terminar. Las bases son las
    // *_testing (phpunit.xml), armadas por tests:preparar-bases: vacías salvo la base mínima.
    protected $connectionsToTransact = [
        'mysql',
        'usuarios',
        'tickets',
        'inventario',
        'documentos',
        'adminip',
        'capacitaciones',
        'proveedores',
        'proveedores_externos',
        'concursos',
        'automotores',
        'despacho',
        'seguimientooc',
        'gestionriesgos',
    ];

    /**
     * Igual que la del framework, más el candado: antes de que la app bootee (y routes/web.php lea
     * `modulos`) se verifica que todas las conexiones apunten a bases *_testing.
     */
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $this->traitsUsedByTest = class_uses_recursive(static::class);

        $app->booting(function () {
            self::exigirBasesDeTest();
            self::conexionesPersistentes();
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Cada test levanta una app nueva y DatabaseTransactions abre las 14 conexiones: sin persistencia
     * son ~16.000 conexiones TCP por suite, y Windows se queda sin puertos (SQLSTATE 2002 "solo se
     * permite un uso de cada dirección de socket"). Persistentes, el proceso reusa las mismas.
     */
    private static function conexionesPersistentes(): void
    {
        foreach (array_keys(TestsPrepararBases::CONEXIONES) as $conexion) {
            config(["database.connections.{$conexion}.options" => [\PDO::ATTR_PERSISTENT => true]]);
        }
    }

    /**
     * Aborta si alguna conexión no apunta a una base *_testing: los tests nunca tocan las bases reales.
     * Cubierto por: el_candado_aborta_si_una_conexion_apunta_a_una_base_real.
     */
    public static function exigirBasesDeTest(): void
    {
        if ($malas = TestsPrepararBases::basesNoTesting()) {
            $detalle = collect($malas)->map(fn ($base, $conexion) => "{$conexion} → «{$base}»")->implode(', ');

            throw new \RuntimeException("Los tests solo corren contra bases *_testing. Fuera de eso: {$detalle}.");
        }
    }
}
