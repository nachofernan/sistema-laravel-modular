<?php

namespace App\Console\Commands;

use App\Models\Auditoria\Riesgo;
use App\Models\Media;
use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Database\Seeders\Auditoria\CargaInicial\CargaInicialSeeder;
use Database\Seeders\Auditoria\CargaInicial\MapeoCargaInicial;
use Database\Seeders\Auditoria\DimensionSeeder;
use Database\Seeders\Auditoria\EstadoRiesgoSeeder;
use Database\Seeders\Auditoria\OrganigramaSeeder;
use Database\Seeders\Auditoria\RolesInicialesSeeder;
use Database\Seeders\Auditoria\SedeSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Instala el módulo Auditoría: migraciones, alta en `modulos`, permisos y roles, organigrama,
 * catálogos, roles de las personas de la carga y la carga inicial desde el Excel. Se puede repetir
 * sin duplicar nada (re-alinea los paquetes de permisos de cada rol); la carga inicial se niega si
 * ya hay riesgos, salvo --force. Pide confirmación en cada paso; con --no-interaction corre todo.
 * Cubierto por: InstalarTest.
 */
class AuditoriaInstalar extends Command
{
    protected $signature = 'auditoria:instalar
        {--admin= : id del usuario que queda con Auditoria/Admin}
        {--sin-carga : no correr la carga inicial (instala el módulo vacío)}
        {--force : rehacer la carga inicial aunque ya haya datos (vacía las tablas del dominio)}';

    protected $description = 'Instala el módulo Auditoría (migraciones, módulo, permisos, organigrama y carga inicial)';

    /** Recursos con el ciclo de estados completo: cada uno tiene Ver/Editar/Validar/Aprobar. */
    public const RECURSOS = ['Riesgos', 'Controles', 'Objetivos', 'Planes', 'Tareas'];

    /** Permisos que no siguen el patrón por recurso. */
    public const PERMISOS_TRANSVERSALES = [
        'Auditoria/Controles/Testear',
        'Auditoria/Propuestas/Auditar',
        'Auditoria/RevisionInicial/Revisar',
        'Auditoria/RevisionInicial/Firmar',
        'Auditoria/Comites/Gestionar',
    ];

    /**
     * Nombre viejo de un rol => nombre actual (D-061). El instalador renombra el rol existente
     * en lugar de crear uno nuevo, así conserva a quienes ya lo tenían.
     */
    public const ROLES_RENOMBRADOS = [
        'Auditoria/Comite' => User::ROL_AUDITORIA_COMITE,
        'Auditoria/CoordinaciónComite' => User::ROL_AUDITORIA_COMITE,
    ];

    /** Tablas del dominio, hijas antes que padres, que --force vacía (los catálogos quedan). */
    private const TABLAS_DOMINIO = [
        'testeos', 'revisiones_iniciales', 'actualizaciones', 'plan_accion_tarea', 'plan_accion_riesgo',
        'objetivo_peis', 'objetivo_riesgo', 'riesgo_sede', 'dimension_riesgo', 'control_riesgo',
        'tareas', 'planes_accion', 'objetivos', 'controles', 'riesgos', 'tipos_riesgo',
    ];

    public function handle(): int
    {
        if (! $this->hayBase()) {
            return self::FAILURE;
        }

        $this->migrar();
        $this->altaDelModulo();
        $this->permisosYRoles();
        $this->organigrama();
        $this->catalogos();
        $this->rolesIniciales();
        $this->asignarAdmin();

        if (! $this->option('sin-carga') && ! $this->cargaInicial()) {
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Listo. Si todavía no está, corré `php artisan storage:link` para que se vean los adjuntos.');

        return self::SUCCESS;
    }

    /**
     * Rol => permisos que agrupa. Los roles se suman: todos tienen Acceso (solo lectura) y los
     * demás agregan acciones. El alcance por área no sale de acá sino de la jerarquía (Policies).
     *
     * @return array<string, array<int, string>>
     */
    public static function roles(): array
    {
        $porAccion = fn (string $accion) => array_map(fn ($r) => "Auditoria/{$r}/{$accion}", self::RECURSOS);

        return [
            User::ROL_AUDITORIA_ACCESO => $porAccion('Ver'),
            User::ROL_AUDITORIA_COLABORADOR => [...$porAccion('Editar'), 'Auditoria/RevisionInicial/Revisar'],
            User::ROL_AUDITORIA_RESPONSABLE_PRIMARIO => [...$porAccion('Editar'), ...$porAccion('Validar'), 'Auditoria/RevisionInicial/Firmar'],
            User::ROL_AUDITORIA_COMITE => [...$porAccion('Editar'), ...$porAccion('Aprobar'), 'Auditoria/Comites/Gestionar'],
            User::ROL_AUDITORIA_AUDITOR => ['Auditoria/Controles/Testear', 'Auditoria/Propuestas/Auditar'],
            User::ROL_AUDITORIA_ADMIN => self::permisos(),
        ];
    }

    /** @return array<int, string> todos los permisos del módulo */
    public static function permisos(): array
    {
        $permisos = [];
        foreach (self::RECURSOS as $recurso) {
            foreach (['Ver', 'Editar', 'Validar', 'Aprobar'] as $accion) {
                $permisos[] = "Auditoria/{$recurso}/{$accion}";
            }
        }

        return [...$permisos, ...self::PERMISOS_TRANSVERSALES];
    }

    /** Sin la base creada y con sus variables en el .env no se puede seguir: se avisa qué falta. */
    private function hayBase(): bool
    {
        try {
            DB::connection('auditoria')->getPdo();

            return true;
        } catch (\Throwable $e) {
            $this->error('No se pudo conectar a la base del módulo. Creá la base y completá DB_*_AUDITORIA en el .env.');
            $this->line($e->getMessage());

            return false;
        }
    }

    private function migrar(): void
    {
        if (! $this->confirm('¿Correr las migraciones del módulo?', true)) {
            return;
        }

        $this->call('migrate', [
            '--database' => 'auditoria',
            '--path' => 'database/migrations/Auditoria',
            '--force' => true,
        ]);
    }

    private function altaDelModulo(): void
    {
        if (! $this->confirm('¿Dar de alta el módulo en la tabla `modulos`?', true)) {
            return;
        }

        $modulo = Modulo::firstOrCreate(
            ['nombre' => 'Auditoria'],
            ['descripcion' => 'Gestión de riesgos: riesgos, controles, objetivos, planes de acción y tareas', 'estado' => 'activo'],
        );

        $this->line($modulo->wasRecentlyCreated ? 'Módulo creado.' : 'El módulo ya existía; no se cambió.');
    }

    /** syncPermissions: re-correrlo deja cada rol exactamente con su paquete. */
    private function permisosYRoles(): void
    {
        if (! $this->confirm('¿Crear los permisos y roles Auditoria/...?', true)) {
            return;
        }

        foreach (self::permisos() as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $this->renombrarRoles();

        foreach (self::roles() as $nombre => $permisos) {
            Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web'])->syncPermissions($permisos);
            $this->line("{$nombre}: ".count($permisos).' permisos');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Pasa los roles de ROLES_RENOMBRADOS a su nombre actual, salvo que ya exista otro rol con
     * ese nombre. La collation de MySQL ignora los acentos: buscar 'CoordinaciónComite' también
     * encuentra el rol ya renombrado, y por eso se compara el nombre exacto en PHP.
     * Test: renombra el rol de comite viejo conservando a quienes lo tenian.
     */
    private function renombrarRoles(): void
    {
        foreach (self::ROLES_RENOMBRADOS as $viejo => $nuevo) {
            $rol = Role::where('name', $viejo)->where('guard_name', 'web')->first();

            if ($rol && $rol->name !== $nuevo
                && ! Role::where('name', $nuevo)->where('guard_name', 'web')->whereKeyNot($rol->id)->exists()) {
                $rol->update(['name' => $nuevo]);
                $this->line("Rol {$viejo} renombrado a {$nuevo}.");
            }
        }
    }

    private function organigrama(): void
    {
        $this->warn('El organigrama vive en la base `usuarios` y lo leen otros módulos (ej. SeguimientoOC).');

        if (! $this->confirm('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría y sus unidades, responsables, tope de Auditoría)?', true)) {
            return;
        }

        $this->callSilently('db:seed', ['--class' => OrganigramaSeeder::class, '--force' => true]);
        $this->line('Organigrama ajustado.');
    }

    private function catalogos(): void
    {
        if (! $this->confirm('¿Cargar los catálogos (estados, sedes, dimensiones)?', true)) {
            return;
        }

        foreach ([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class] as $seeder) {
            $this->callSilently('db:seed', ['--class' => $seeder, '--force' => true]);
        }
        $this->line('Catálogos cargados.');
    }

    private function rolesIniciales(): void
    {
        if (! $this->confirm('¿Dar los roles de Auditoría a las personas de la carga inicial?', true)) {
            return;
        }

        $this->callSilently('db:seed', ['--class' => RolesInicialesSeeder::class, '--force' => true]);
        $this->line(count(RolesInicialesSeeder::ROLES).' personas con roles de Auditoría.');
    }

    private function asignarAdmin(): void
    {
        if (! $this->option('admin')) {
            return;
        }

        $usuario = User::find($this->option('admin'));

        if (! $usuario) {
            $this->warn("No existe el usuario {$this->option('admin')}; no se asigna Auditoria/Admin.");

            return;
        }

        $usuario->assignRole([User::ROL_AUDITORIA_ACCESO, User::ROL_AUDITORIA_ADMIN]);
        $this->line("{$usuario->name} (id {$usuario->id}) queda como Auditoria/Admin.");

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Carga los riesgos, controles, objetivos, planes y tareas del Excel. Antes verifica que los ids
     * del mapeo sean las personas esperadas (protege contra una base cuyos ids no coinciden).
     */
    private function cargaInicial(): bool
    {
        if (! $this->confirm('¿Correr la carga inicial desde el Excel?', true)) {
            return true;
        }

        if ($errores = $this->usuariosQueNoCoinciden()) {
            $this->error('Los ids del mapeo no coinciden con la base; no se carga nada:');
            foreach ($errores as $error) {
                $this->line("  - {$error}");
            }

            return false;
        }

        if (Riesgo::withTrashed()->exists()) {
            if (! $this->option('force')) {
                $this->warn('La base de Auditoría ya tiene datos: no se rehace la carga (usá --force para vaciarla y recargar).');

                return true;
            }
            $this->vaciarDominio();
        }

        $this->callSilently('db:seed', ['--class' => CargaInicialSeeder::class, '--force' => true]);
        $this->line('Carga inicial: '.Riesgo::count().' riesgos.');

        return true;
    }

    /** @return array<int, string> apellidos del mapeo cuyo id no es esa persona */
    private function usuariosQueNoCoinciden(): array
    {
        $usuarios = User::whereIn('id', MapeoCargaInicial::USUARIOS)->get()->keyBy('id');
        $normalizar = fn (?string $texto) => Str::ascii(Str::lower((string) $texto));
        $errores = [];

        foreach (MapeoCargaInicial::USUARIOS as $apellido => $id) {
            $real = $usuarios->get($id)?->apellido;
            if (! $real || ! Str::startsWith($normalizar($real), $normalizar($apellido))) {
                $errores[] = "{$apellido} → id {$id} es «".($real ?? 'inexistente').'»';
            }
        }

        return $errores;
    }

    /** --force: vacía las tablas del dominio y sus adjuntos (la tabla media es la central). */
    private function vaciarDominio(): void
    {
        $conexion = DB::connection('auditoria');
        $conexion->getSchemaBuilder()->disableForeignKeyConstraints();
        foreach (self::TABLAS_DOMINIO as $tabla) {
            $conexion->table($tabla)->truncate();
        }
        $conexion->getSchemaBuilder()->enableForeignKeyConstraints();

        Media::where('model_type', 'like', 'App\\\\Models\\\\Auditoria\\\\%')->get()->each->delete();
        $this->line('Tablas del dominio vaciadas.');
    }
}
