<?php

use App\Console\Commands\AuditoriaInstalar;
use App\Models\Auditoria\Area;
use App\Models\Auditoria\Gerencia;
use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Database\Seeders\Auditoria\CargaInicial\LeeCsv;
use Database\Seeders\Auditoria\CargaInicial\MapeoCargaInicial;
use Database\Seeders\Auditoria\OrganigramaSeeder;
use Database\Seeders\Auditoria\RolesInicialesSeeder;
use Spatie\Permission\PermissionRegistrar;

/*
 * auditoria:instalar contra la base de dev (copia de producción): los ids del mapeo y del
 * organigrama son los reales. Todo corre dentro de la transacción del TestCase y se revierte.
 * No se prueba --force: vacía con TRUNCATE, que en MySQL hace commit implícito.
 */

/** Corre el instalador sin migrar ni cargar el Excel, contestando $respuesta al resto de los pasos. */
function instalarAuditoria($test, string $respuesta = 'yes', array $opciones = [])
{
    return $test->artisan('auditoria:instalar', ['--sin-carga' => true] + $opciones)
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', $respuesta)
        ->expectsConfirmation('¿Crear los permisos y roles Auditoria/...?', $respuesta)
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría y sus unidades, responsables, tope de Auditoría)?', $respuesta)
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', $respuesta)
        ->expectsConfirmation('¿Dar los roles de Auditoría a las personas de la carga inicial?', $respuesta);
}

function desinstalarAuditoria(): void
{
    Modulo::where('nombre', 'Auditoria')->delete();
    Role::where('name', 'like', 'Auditoria/%')->delete();
    Permission::where('name', 'like', 'Auditoria/%')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

test('instala modulo permisos roles organigrama y roles iniciales', function () {
    desinstalarAuditoria();

    instalarAuditoria($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->where('estado', 'activo')->count())->toBe(1)
        ->and(Permission::where('name', 'like', 'Auditoria/%')->count())->toBe(24)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(6)
        ->and(Role::findByName(User::ROL_AUDITORIA_ACCESO)->permissions->pluck('name')->every(fn ($p) => str_ends_with($p, '/Ver')))->toBeTrue()
        ->and(Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->hasPermissionTo('Auditoria/Riesgos/Validar'))->toBeFalse()
        ->and(Role::findByName(User::ROL_AUDITORIA_ADMIN)->permissions)->toHaveCount(24);

    // Organigrama: coordinación renombrada con sus dos unidades y la gente movida.
    $coordinacion = Area::find(OrganigramaSeeder::AREA_COORDINACION_AUDITORIA);
    $integridad = Area::firstWhere('nombre', OrganigramaSeeder::UNIDAD_INTEGRIDAD);
    expect($coordinacion->nombre)->toBe(OrganigramaSeeder::NOMBRE_COORDINACION_AUDITORIA)
        ->and($coordinacion->responsable_id)->toBe(296)
        ->and($integridad->area_id)->toBe($coordinacion->id)
        ->and(User::find(310)->area_id)->toBe($integridad->id)
        ->and($integridad->gerencia()?->is($coordinacion))->toBeTrue()
        ->and(Gerencia::whereIn('area_id', OrganigramaSeeder::GERENCIAS_AUDITORIA)->count())->toBe(count(OrganigramaSeeder::GERENCIAS_AUDITORIA));

    // Roles iniciales: Mercapidez responsable primaria y comité; Castiglioni auditora y colaboradora.
    expect(User::find(296)->hasAllRoles([User::ROL_AUDITORIA_ACCESO, User::ROL_AUDITORIA_RESPONSABLE_PRIMARIO, User::ROL_AUDITORIA_COMITE]))->toBeTrue()
        ->and(User::find(93)->hasAllRoles([User::ROL_AUDITORIA_AUDITOR, User::ROL_AUDITORIA_COLABORADOR]))->toBeTrue()
        ->and(User::find(483)->hasRole(User::ROL_AUDITORIA_ACCESO))->toBeFalse();
});

test('correrlo dos veces no duplica nada y realinea los paquetes de permisos', function () {
    instalarAuditoria($this)->assertSuccessful();

    // Un permiso agregado a mano a un rol se quita al reinstalar.
    Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->givePermissionTo('Auditoria/Riesgos/Aprobar');

    instalarAuditoria($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->count())->toBe(1)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(6)
        ->and(Permission::where('name', 'like', 'Auditoria/%')->count())->toBe(24)
        ->and(Area::where('nombre', OrganigramaSeeder::UNIDAD_AUDITORIA_INTERNA)->count())->toBe(1)
        ->and(Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->hasPermissionTo('Auditoria/Riesgos/Aprobar'))->toBeFalse();
});

test('si se responde que no a un paso, ese paso no se hace', function () {
    desinstalarAuditoria();

    instalarAuditoria($this, 'no')->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->count())->toBe(0)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(0);
});

test('con --admin el usuario queda como admin de auditoria', function () {
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);

    instalarAuditoria($this, 'yes', ['--admin' => $usuario->id])->assertSuccessful();

    expect($usuario->fresh()->esAdminAuditoria())->toBeTrue();
});

test('la carga inicial se niega si los ids del mapeo no son las personas esperadas', function () {
    User::find(MapeoCargaInicial::USUARIOS['Aieta'])->update(['apellido' => 'Otra Persona']);

    $this->artisan('auditoria:instalar')
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', 'no')
        ->expectsConfirmation('¿Crear los permisos y roles Auditoria/...?', 'no')
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría y sus unidades, responsables, tope de Auditoría)?', 'no')
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', 'no')
        ->expectsConfirmation('¿Dar los roles de Auditoría a las personas de la carga inicial?', 'no')
        ->expectsConfirmation('¿Correr la carga inicial desde el Excel?', 'yes')
        ->expectsOutputToContain('Aieta → id 5 es «Otra Persona»')
        ->assertFailed();
});

test('el mapeo resuelve cada area y cada apellido que traen los csv', function () {
    $this->seed(OrganigramaSeeder::class);
    $lector = new class
    {
        use LeeCsv {
            filasCsv as public;
        }
    };

    // [archivo, índice del código de área, índice del apellido] (ver cada *CargaInicialSeeder).
    foreach ([['Riesgos.csv', 9, 10], ['Controles.csv', 4, 5], ['Objetivos.csv', 6, 7], ['PlanesAccion.csv', 3, 4], ['Tareas.csv', 5, 6]] as [$archivo, $area, $usuario]) {
        foreach ($lector->filasCsv($archivo) as $fila) {
            if ($fila[$area] !== '') {
                expect(Area::find(MapeoCargaInicial::area($fila[$area])))->not->toBeNull();
            }
            expect(User::find(MapeoCargaInicial::usuario($fila[$usuario])))->not->toBeNull();
        }
    }
});

test('cada persona de los roles iniciales existe en la base', function () {
    expect(User::whereIn('id', array_keys(RolesInicialesSeeder::ROLES))->count())->toBe(count(RolesInicialesSeeder::ROLES))
        ->and(AuditoriaInstalar::permisos())->toHaveCount(24);
});
