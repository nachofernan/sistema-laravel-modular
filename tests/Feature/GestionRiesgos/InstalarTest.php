<?php

use App\Models\User;
use App\Models\Usuarios\Modulo;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Spatie\Permission\PermissionRegistrar;

uses()->group('gestionriesgos-base');

/*
 * gestionriesgos:instalar sobre la base de test: se prueba lo genérico (alta del módulo, permisos y
 * roles, idempotencia, --admin, el freno de la carga inicial). El organigrama, los roles iniciales y
 * la carga del Excel usan ids reales de producción: son pasos de una sola vez y acá se contestan
 * que no. Todo corre dentro de la transacción del TestCase.
 * No se prueba --force: vacía con TRUNCATE, que en MySQL hace commit implícito.
 */

/** Corre el instalador sin migrar ni cargar el Excel, contestando $respuesta a los pasos genéricos. */
function instalarGestionRiesgos($test, string $respuesta = 'yes', array $opciones = [])
{
    return $test->artisan('gestionriesgos:instalar', ['--sin-carga' => true] + $opciones)
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', $respuesta)
        ->expectsConfirmation('¿Crear los permisos y roles GestionRiesgos/...?', $respuesta)
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría Interna y sus unidades, responsables, tope de Gestión de Riesgos)?', 'no')
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', $respuesta)
        ->expectsConfirmation('¿Dar los roles de Gestión de Riesgos a las personas de la carga inicial?', 'no');
}

function desinstalarGestionRiesgos(): void
{
    Modulo::where('nombre', 'GestionRiesgos')->delete();
    Role::where('name', 'like', 'GestionRiesgos/%')->delete();
    Permission::where('name', 'like', 'GestionRiesgos/%')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

test('instala modulo permisos y roles', function () {
    desinstalarGestionRiesgos();

    instalarGestionRiesgos($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'GestionRiesgos')->where('estado', 'activo')->count())->toBe(1)
        ->and(Permission::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(26)
        ->and(Role::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(7)
        ->and(Role::findByName(User::ROL_GESTIONRIESGOS_ACCESO)->permissions->pluck('name')->every(fn ($p) => str_ends_with($p, '/Ver')))->toBeTrue()
        ->and(Role::findByName(User::ROL_GESTIONRIESGOS_COLABORADOR)->hasPermissionTo('GestionRiesgos/Riesgos/Validar'))->toBeFalse()
        ->and(Role::findByName(User::ROL_GESTIONRIESGOS_ADMIN)->permissions)->toHaveCount(26);
});

test('correrlo dos veces no duplica nada y realinea los paquetes de permisos', function () {
    instalarGestionRiesgos($this)->assertSuccessful();

    // Un permiso agregado a mano a un rol se quita al reinstalar.
    Role::findByName(User::ROL_GESTIONRIESGOS_COLABORADOR)->givePermissionTo('GestionRiesgos/Riesgos/Aprobar');

    instalarGestionRiesgos($this)->assertSuccessful();

    expect(Modulo::where('nombre', 'GestionRiesgos')->count())->toBe(1)
        ->and(Role::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(7)
        ->and(Permission::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(26)
        ->and(Role::findByName(User::ROL_GESTIONRIESGOS_COLABORADOR)->hasPermissionTo('GestionRiesgos/Riesgos/Aprobar'))->toBeFalse();
});

test('renombra el rol oficial de cumplimiento a unidad de integridad conservando a quienes lo tenian', function () {
    desinstalarGestionRiesgos();
    $viejo = Role::create(['name' => 'GestionRiesgos/OficialDeCumplimiento', 'guard_name' => 'web']);
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);
    $usuario->assignRole($viejo);

    instalarGestionRiesgos($this)->assertSuccessful();
    // Reinstalar no vuelve a crear el viejo ni duplica el nuevo.
    instalarGestionRiesgos($this)->assertSuccessful();

    expect(Role::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(7)
        ->and(Role::where('name', 'GestionRiesgos/OficialDeCumplimiento')->get()->firstWhere('name', 'GestionRiesgos/OficialDeCumplimiento'))->toBeNull()
        ->and(Role::findByName(User::ROL_GESTIONRIESGOS_UNIDAD_INTEGRIDAD)->id)->toBe($viejo->id)
        ->and($usuario->fresh()->esUnidadIntegridad())->toBeTrue()
        ->and($usuario->fresh()->can('GestionRiesgos/Propuestas/Integridad'))->toBeTrue();
});

test('si se responde que no a un paso, ese paso no se hace', function () {
    desinstalarGestionRiesgos();

    instalarGestionRiesgos($this, 'no')->assertSuccessful();

    expect(Modulo::where('nombre', 'GestionRiesgos')->count())->toBe(0)
        ->and(Role::where('name', 'like', 'GestionRiesgos/%')->count())->toBe(0);
});

test('con --admin el usuario queda como admin de gestión de riesgos', function () {
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);

    instalarGestionRiesgos($this, 'yes', ['--admin' => $usuario->id])->assertSuccessful();

    expect($usuario->fresh()->esAdminGestionRiesgos())->toBeTrue();
});

test('la carga inicial se niega si los ids del mapeo no son las personas esperadas', function () {
    // En la base de test no están las personas reales del mapeo: el instalador no carga nada.
    $this->artisan('gestionriesgos:instalar')
        ->expectsConfirmation('¿Correr las migraciones del módulo?', 'no')
        ->expectsConfirmation('¿Dar de alta el módulo en la tabla `modulos`?', 'no')
        ->expectsConfirmation('¿Crear los permisos y roles GestionRiesgos/...?', 'no')
        ->expectsConfirmation('¿Ajustar el organigrama (tipos de área, coordinación de Auditoría Interna y sus unidades, responsables, tope de Gestión de Riesgos)?', 'no')
        ->expectsConfirmation('¿Cargar los catálogos (estados, sedes, dimensiones)?', 'no')
        ->expectsConfirmation('¿Dar los roles de Gestión de Riesgos a las personas de la carga inicial?', 'no')
        ->expectsConfirmation('¿Correr la carga inicial desde el Excel?', 'yes')
        ->expectsOutputToContain('es «inexistente»')
        ->assertFailed();
});
