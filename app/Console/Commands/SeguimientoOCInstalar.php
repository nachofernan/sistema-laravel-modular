<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Instala el módulo Seguimiento de OC: migraciones, alta en `modulos`, roles/permisos y asignación a un usuario.
 * Se corre una vez (p. ej. en producción) y se puede repetir sin duplicar nada. Pide confirmación en cada paso.
 * Cubierto por: InstalarTest.
 */
class SeguimientoOCInstalar extends Command
{
    protected $signature = 'seguimientooc:instalar {--usuario=156 : id del usuario que queda con todos los roles del módulo}';

    protected $description = 'Instala el módulo Seguimiento de OC (migraciones, módulo, roles/permisos y usuario)';

    /** Rol => permisos que agrupa. Mismo patrón Modulo/Rol que el resto de los módulos. */
    private const ROLES = [
        'SeguimientoOC/Acceso' => ['SeguimientoOC/OC/Ver'],
        'SeguimientoOC/OC/Administrar' => ['SeguimientoOC/OC/Crear', 'SeguimientoOC/OC/Editar'],
    ];

    public function handle(): int
    {
        if (! $this->hayBase()) {
            return self::FAILURE;
        }

        $this->migrar();
        $this->altaDelModulo();
        $this->rolesYPermisos();
        $this->asignarUsuario();

        $this->newLine();
        $this->info('Listo. Si todavía no está, corré `php artisan storage:link` para que se vean los PDF.');

        return self::SUCCESS;
    }

    /** Sin la base creada y con sus variables en el .env no se puede seguir: se avisa qué falta. */
    private function hayBase(): bool
    {
        try {
            DB::connection('seguimientooc')->getPdo();

            return true;
        } catch (\Throwable $e) {
            $this->error('No se pudo conectar a la base del módulo. Creá la base y completá DB_*_SEGUIMIENTOOC en el .env.');
            $this->line($e->getMessage());

            return false;
        }
    }

    private function migrar(): void
    {
        if (! $this->confirm('1/4 ¿Correr las migraciones del módulo?', true)) {
            return;
        }

        $this->call('migrate', [
            '--database' => 'seguimientooc',
            '--path' => 'database/migrations/SeguimientoOC',
            '--force' => true,
        ]);
    }

    private function altaDelModulo(): void
    {
        if (! $this->confirm('2/4 ¿Dar de alta el módulo en la tabla `modulos`?', true)) {
            return;
        }

        $modulo = Modulo::firstOrCreate(
            ['nombre' => 'SeguimientoOC'],
            ['descripcion' => 'Seguimiento de órdenes de compra por gerencia', 'estado' => 'activo'],
        );

        $this->line($modulo->wasRecentlyCreated ? 'Módulo creado.' : 'El módulo ya existía; no se cambió.');
    }

    private function rolesYPermisos(): void
    {
        if (! $this->confirm('3/4 ¿Crear los roles y permisos SeguimientoOC/...?', true)) {
            return;
        }

        foreach (self::ROLES as $nombre => $permisos) {
            $rol = Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);

            foreach ($permisos as $permiso) {
                $rol->givePermissionTo(Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']));
            }

            $this->line("{$nombre}: ".implode(', ', $permisos));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function asignarUsuario(): void
    {
        $usuario = User::find($this->option('usuario'));

        if (! $usuario) {
            $this->warn("4/4 No existe el usuario {$this->option('usuario')}; no se asignan roles.");

            return;
        }

        if (! $this->confirm("4/4 ¿Dar todos los roles del módulo a {$usuario->name} (id {$usuario->id})?", true)) {
            return;
        }

        $usuario->assignRole(array_keys(self::ROLES));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
