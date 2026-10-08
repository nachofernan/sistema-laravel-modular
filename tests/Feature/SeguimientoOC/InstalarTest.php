<?php

use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Spatie\Permission\PermissionRegistrar;

/** Deja la base de usuarios como antes de instalar el módulo (se revierte sola al terminar el test). */
function desinstalarSeguimientoOC(): void
{
    Modulo::where('nombre', 'SeguimientoOC')->delete();
    Role::where('name', 'like', 'SeguimientoOC/%')->delete();
    Permission::where('name', 'like', 'SeguimientoOC/%')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/** Arranca el comando respondiendo «no» a las migraciones (la base de dev ya está migrada). */
function instalarSeguimientoOC($test, int $usuarioId)
{
    return $test->artisan('seguimientooc:instalar', ['--usuario' => $usuarioId])
        ->expectsConfirmation('1/4 ¿Correr las migraciones del módulo?', 'no');
}

test('el comando da de alta el modulo, crea roles y permisos y asigna al usuario', function () {
    desinstalarSeguimientoOC();
    $usuario = User::factory()->create();

    instalarSeguimientoOC($this, $usuario->id)
        ->expectsConfirmation('2/4 ¿Dar de alta el módulo en la tabla `modulos`?', 'yes')
        ->expectsConfirmation('3/4 ¿Crear los roles y permisos SeguimientoOC/...?', 'yes')
        ->expectsConfirmation("4/4 ¿Dar todos los roles del módulo a {$usuario->name} (id {$usuario->id})?", 'yes')
        ->assertSuccessful();

    expect(Modulo::where('nombre', 'SeguimientoOC')->where('estado', 'activo')->count())->toBe(1)
        ->and(Role::findByName('SeguimientoOC/Acceso')->hasPermissionTo('SeguimientoOC/OC/Ver'))->toBeTrue()
        ->and(Role::findByName('SeguimientoOC/OC/Administrar')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['SeguimientoOC/OC/Crear', 'SeguimientoOC/OC/Editar'])
        ->and($usuario->fresh()->can('SeguimientoOC/OC/Editar'))->toBeTrue()
        ->and($usuario->fresh()->hasRole('SeguimientoOC/Acceso'))->toBeTrue();
});

test('correr el comando dos veces no duplica nada', function () {
    desinstalarSeguimientoOC();
    $usuario = User::factory()->create();

    foreach ([1, 2] as $vez) {
        instalarSeguimientoOC($this, $usuario->id)
            ->expectsConfirmation('2/4 ¿Dar de alta el módulo en la tabla `modulos`?', 'yes')
            ->expectsConfirmation('3/4 ¿Crear los roles y permisos SeguimientoOC/...?', 'yes')
            ->expectsConfirmation("4/4 ¿Dar todos los roles del módulo a {$usuario->name} (id {$usuario->id})?", 'yes')
            ->assertSuccessful();
    }

    expect(Modulo::where('nombre', 'SeguimientoOC')->count())->toBe(1)
        ->and(Role::where('name', 'like', 'SeguimientoOC/%')->count())->toBe(2)
        ->and(Permission::where('name', 'like', 'SeguimientoOC/%')->count())->toBe(3);
});

test('si se responde que no a un paso, ese paso no se hace', function () {
    desinstalarSeguimientoOC();
    $usuario = User::factory()->create();

    instalarSeguimientoOC($this, $usuario->id)
        ->expectsConfirmation('2/4 ¿Dar de alta el módulo en la tabla `modulos`?', 'no')
        ->expectsConfirmation('3/4 ¿Crear los roles y permisos SeguimientoOC/...?', 'yes')
        ->expectsConfirmation("4/4 ¿Dar todos los roles del módulo a {$usuario->name} (id {$usuario->id})?", 'no')
        ->assertSuccessful();

    expect(Modulo::where('nombre', 'SeguimientoOC')->count())->toBe(0)
        ->and(Role::where('name', 'like', 'SeguimientoOC/%')->count())->toBe(2)
        ->and($usuario->fresh()->hasRole('SeguimientoOC/Acceso'))->toBeFalse();
});

test('con un usuario inexistente avisa y no asigna roles', function () {
    desinstalarSeguimientoOC();

    instalarSeguimientoOC($this, 999999999)
        ->expectsConfirmation('2/4 ¿Dar de alta el módulo en la tabla `modulos`?', 'no')
        ->expectsConfirmation('3/4 ¿Crear los roles y permisos SeguimientoOC/...?', 'no')
        ->expectsOutputToContain('No existe el usuario')
        ->assertSuccessful();
});
