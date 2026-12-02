<?php

use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Spatie\Permission\PermissionRegistrar;

uses()->group('auditoria-base');

/*
 * auditoria:instalar sobre la base de test: se prueba lo genérico (alta del módulo, permisos y
 * roles, idempotencia, --admin, el freno de la carga inicial). El organigrama, los roles iniciales y
 * la carga del Excel usan ids reales de producción: son pasos de una sola vez y acá se contestan
 * que no. Todo corre dentro de la transacción del TestCase.
 * No se prueba --force: vacía con TRUNCATE, que en MySQL hace commit implícito.
 */

/** Corre el instalador sin migrar ni cargar el Excel, contestando $respuesta a los pasos genéricos. */
function instalarAuditoria($test, string $respuesta = 'yes', array $opciones = [])
{
    return $test->artisan('auditoria:instalar', ['--sin-carga' => true] + $opciones)
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', $respuesta)
        ->expectsConfirmation('¿Crear los permisos y roles Auditoria/...?', $respuesta)
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría y sus unidades, responsables, tope de Auditoría)?', 'no')
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', $respuesta)
        ->expectsConfirmation('¿Dar los roles de Auditoría a las personas de la carga inicial?', 'no');
}

function desinstalarAuditoria(): void
{
    Modulo::where('nombre', 'Auditoria')->delete();
    Role::where('name', 'like', 'Auditoria/%')->delete();
    Permission::where('name', 'like', 'Auditoria/%')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

test('instala modulo permisos y roles', function () {
    desinstalarAuditoria();

    instalarAuditoria($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->where('estado', 'activo')->count())->toBe(1)
        ->and(Permission::where('name', 'like', 'Auditoria/%')->count())->toBe(25)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(6)
        ->and(Role::findByName(User::ROL_AUDITORIA_ACCESO)->permissions->pluck('name')->every(fn ($p) => str_ends_with($p, '/Ver')))->toBeTrue()
        ->and(Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->hasPermissionTo('Auditoria/Riesgos/Validar'))->toBeFalse()
        ->and(Role::findByName(User::ROL_AUDITORIA_ADMIN)->permissions)->toHaveCount(25);
});

test('correrlo dos veces no duplica nada y realinea los paquetes de permisos', function () {
    instalarAuditoria($this)->assertSuccessful();

    // Un permiso agregado a mano a un rol se quita al reinstalar.
    Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->givePermissionTo('Auditoria/Riesgos/Aprobar');

    instalarAuditoria($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->count())->toBe(1)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(6)
        ->and(Permission::where('name', 'like', 'Auditoria/%')->count())->toBe(25)
        ->and(Role::findByName(User::ROL_AUDITORIA_COLABORADOR)->hasPermissionTo('Auditoria/Riesgos/Aprobar'))->toBeFalse();
});

test('si se responde que no a un paso, ese paso no se hace', function () {
    desinstalarAuditoria();

    instalarAuditoria($this, 'no')->assertSuccessful();

    expect(Modulo::where('nombre', 'Auditoria')->count())->toBe(0)
        ->and(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(0);
});

test('renombra el rol de comite viejo conservando a quienes lo tenian', function (string $nombreViejo) {
    // La base mínima ya trae el rol con el nombre nuevo: se lo deja como estaba antes.
    Role::findByName(User::ROL_AUDITORIA_COMITE)->update(['name' => $nombreViejo]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);
    $usuario->assignRole($nombreViejo);

    instalarAuditoria($this)->assertSuccessful();

    expect(Role::where('name', 'like', 'Auditoria/%')->count())->toBe(6)
        ->and(Role::where('name', 'like', 'Auditoria/%')->pluck('name'))->toContain(User::ROL_AUDITORIA_COMITE)
        ->and(Role::where('name', 'like', 'Auditoria/%')->pluck('name'))->not->toContain($nombreViejo)
        ->and($usuario->fresh()->esComite())->toBeTrue()
        ->and(Role::findByName(User::ROL_AUDITORIA_COMITE)->hasPermissionTo('Auditoria/Riesgos/Aprobar'))->toBeTrue();
})->with(['Auditoria/Comite', 'Auditoria/CoordinaciónComite']);

test('con --admin el usuario queda como admin de auditoria', function () {
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);

    instalarAuditoria($this, 'yes', ['--admin' => $usuario->id])->assertSuccessful();

    expect($usuario->fresh()->esAdminAuditoria())->toBeTrue();
});

test('la carga inicial se niega si los ids del mapeo no son las personas esperadas', function () {
    // En la base de test no están las personas reales del mapeo: el instalador no carga nada.
    $this->artisan('auditoria:instalar')
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', 'no')
        ->expectsConfirmation('¿Crear los permisos y roles Auditoria/...?', 'no')
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría y sus unidades, responsables, tope de Auditoría)?', 'no')
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', 'no')
        ->expectsConfirmation('¿Dar los roles de Auditoría a las personas de la carga inicial?', 'no')
        ->expectsConfirmation('¿Correr la carga inicial desde el Excel?', 'yes')
        ->expectsOutputToContain('es «inexistente»')
        ->assertFailed();
});
