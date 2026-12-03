<?php

namespace Database\Seeders\Testing;

use App\Console\Commands\GestionRiesgosInstalar;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Database\Seeders\Concursos\EstadosSeeder as EstadosConcursosSeeder;
use Database\Seeders\Proveedores\EstadoSeeder as EstadosProveedoresSeeder;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Base mínima de las bases `*_testing`: lo que los tests dan por existente y no crean ellos mismos.
 * La corre tests:preparar-bases después de migrar; los tests arman el resto con factories.
 *
 * - `modulos`: las rutas de cada módulo se registran al bootear la app (routes/web.php), antes del
 *   setUp del test, así que la fila tiene que estar persistida.
 * - Roles y permisos GestionRiesgos/*: UserFactory::conRolGestionRiesgos() los asigna sin crearlos.
 * - Estados de Concursos y Proveedores: catálogos con ids fijos que usa el código.
 */
class BaseTestingSeeder extends Seeder
{
    /** Los módulos de la tabla `modulos`, con el nombre exacto con que el código los busca. */
    private const MODULOS = [
        'Usuarios', 'AdminIP', 'Inventario', 'Tickets', 'Documentos', 'Plataforma', 'Proveedores',
        'Concursos', 'Capacitaciones', 'Automotores', 'Despacho', 'SeguimientoOC', 'GestionRiesgos',
    ];

    public function run(): void
    {
        foreach (self::MODULOS as $nombre) {
            Modulo::firstOrCreate(['nombre' => $nombre], ['descripcion' => $nombre, 'estado' => 'activo']);
        }

        foreach (GestionRiesgosInstalar::permisos() as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }
        foreach (GestionRiesgosInstalar::roles() as $nombre => $permisos) {
            Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web'])->syncPermissions($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->call([EstadosConcursosSeeder::class, EstadosProveedoresSeeder::class]);
    }
}
