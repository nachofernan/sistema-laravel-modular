<?php

namespace App\Console\Commands;

use Database\Seeders\Testing\BaseTestingSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Arma desde cero las bases `*_testing` contra las que corren los tests: DROP + CREATE de cada base,
 * migraciones de cada módulo en su conexión, y la base mínima (BaseTestingSeeder). Lo dispara solo
 * tests/bootstrap.php cuando cambia la huella de migraciones/seeders de test; a mano es
 * `php artisan tests:preparar-bases --env=testing`.
 *
 * No usa db:wipe a propósito: en esta MariaDB el listado de tablas devuelve las de todas las bases
 * del servidor, y un wipe podría borrar tablas de dev. Acá solo se tiran bases cuyo nombre termina
 * en `_testing`, verificado justo antes de cada DROP.
 * Cubierto por: todas_las_conexiones_apuntan_a_bases_testing, el_candado_detecta_una_conexion_que_apunta_a_una_base_real.
 */
class TestsPrepararBases extends Command
{
    protected $signature = 'tests:preparar-bases';

    protected $description = 'Recrea las bases *_testing (migraciones + base mínima) para la suite de tests';

    /** Conexión => carpeta de migraciones (null = sin migraciones propias, la base queda vacía). */
    public const CONEXIONES = [
        'mysql' => '',
        'usuarios' => 'Usuarios',
        'tickets' => 'Tickets',
        'inventario' => 'Inventario',
        'documentos' => 'Documentos',
        'adminip' => 'AdminIP',
        'capacitaciones' => 'Capacitaciones',
        'proveedores' => 'Proveedores',
        'proveedores_externos' => null,
        'concursos' => 'Concursos',
        'automotores' => 'Automotores',
        'despacho' => 'Despacho',
        'seguimientooc' => 'SeguimientoOC',
        'gestionriesgos' => 'GestionRiesgos',
    ];

    /** Dónde queda la huella de la última preparación (fuera de git, en storage). */
    public const ARCHIVO_HUELLA = 'storage/framework/testing/bases.hash';

    /**
     * Conexiones cuya base no termina en `_testing`. Vacío = es seguro correr tests.
     *
     * @return array<string, string> conexión => base
     */
    public static function basesNoTesting(): array
    {
        $malas = [];
        foreach (array_keys(self::CONEXIONES) as $conexion) {
            $base = (string) config("database.connections.{$conexion}.database");
            if (! str_ends_with($base, '_testing')) {
                $malas[$conexion] = $base;
            }
        }

        return $malas;
    }

    /**
     * Hash de lo que define el esquema y la base mínima. PHP plano (sin la app booteada) porque
     * lo usa tests/bootstrap.php antes de levantar Laravel.
     */
    public static function huella(string $raiz): string
    {
        $archivos = [];
        foreach (['database/migrations', 'database/seeders/Testing'] as $dir) {
            $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$raiz}/{$dir}", \FilesystemIterator::SKIP_DOTS));
            foreach ($iterador as $archivo) {
                $archivos[] = $archivo->getPathname();
            }
        }
        $archivos[] = __FILE__;
        // BaseTestingSeeder arma los roles y permisos de Gestión de Riesgos desde acá: si cambian, se rearma.
        $archivos[] = "{$raiz}/app/Console/Commands/GestionRiesgosInstalar.php";
        $archivos[] = "{$raiz}/app/Models/Concerns/UsuarioGestionRiesgos.php";
        sort($archivos);

        $hash = hash_init('sha256');
        foreach ($archivos as $archivo) {
            hash_update($hash, str_replace('\\', '/', substr($archivo, strlen($raiz))));
            hash_update_file($hash, $archivo);
        }

        return hash_final($hash);
    }

    public function handle(): int
    {
        if (! app()->environment('testing')) {
            $this->error('Solo corre con --env=testing.');

            return self::FAILURE;
        }

        if ($malas = self::basesNoTesting()) {
            $this->error('Hay conexiones que no apuntan a una base *_testing; no se toca nada:');
            foreach ($malas as $conexion => $base) {
                $this->line("  - {$conexion} → «{$base}»");
            }

            return self::FAILURE;
        }

        $this->recrearBases();

        foreach (self::CONEXIONES as $conexion => $carpeta) {
            if ($carpeta === null) {
                continue;
            }
            $this->callSilently('migrate', [
                '--database' => $conexion,
                '--path' => rtrim("database/migrations/{$carpeta}", '/'),
                '--force' => true,
            ]);
            $this->line("{$conexion}: migrada");
        }

        $this->callSilently('db:seed', ['--class' => BaseTestingSeeder::class, '--force' => true]);
        $this->line('Base mínima sembrada.');

        $archivo = base_path(self::ARCHIVO_HUELLA);
        if (! is_dir(dirname($archivo))) {
            mkdir(dirname($archivo), 0755, true);
        }
        file_put_contents($archivo, self::huella(base_path()));

        $this->info('Bases *_testing listas.');

        return self::SUCCESS;
    }

    /**
     * DROP + CREATE de cada base de test. Se conecta sin base elegida (la de `mysql` puede no existir
     * todavía) y vuelve a chequear el sufijo antes de cada DROP.
     */
    private function recrearBases(): void
    {
        $bases = array_unique(array_map(
            fn ($conexion) => config("database.connections.{$conexion}.database"),
            array_keys(self::CONEXIONES),
        ));

        config(['database.connections.preparar_tests' => array_merge(config('database.connections.mysql'), ['database' => null])]);
        $servidor = DB::connection('preparar_tests');

        foreach ($bases as $base) {
            if (! str_ends_with($base, '_testing') || ! preg_match('/^[a-z0-9_]+$/', $base)) {
                throw new \RuntimeException("Base «{$base}» fuera de *_testing: no se recrea.");
            }
            $servidor->statement("DROP DATABASE IF EXISTS `{$base}`");
            $servidor->statement("CREATE DATABASE `{$base}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        DB::purge('preparar_tests');
        foreach (array_keys(self::CONEXIONES) as $conexion) {
            DB::purge($conexion);
        }
    }
}
