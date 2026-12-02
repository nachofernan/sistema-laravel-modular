<?php

use App\Livewire\Usuarios\Modulos\Show\RoleUsers;
use App\Livewire\Usuarios\Roles\Usuarios;
use App\Models\User;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Usuarios de un rol editados desde la pantalla del rol (componente Usuarios\Roles\Usuarios).
 */
function usuarioQueEditaRoles(): User
{
    $permiso = Permission::firstOrCreate(['name' => 'Usuarios/Roles/Editar', 'guard_name' => 'web']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->givePermissionTo($permiso);

    return $user;
}

function rolParaUsuarios(): Role
{
    return Role::create(['name' => 'Test/'.Str::random(8), 'guard_name' => 'web']);
}

test('agregar_le_suma_el_rol_al_usuario_sin_tocar_los_que_ya_tiene', function () {
    $this->actingAs(usuarioQueEditaRoles());
    $rol = rolParaUsuarios();
    $otroRol = rolParaUsuarios();
    $usuario = User::factory()->create();
    $usuario->assignRole($otroRol);

    $componente = new Usuarios;
    $componente->mount($rol);
    $componente->agregar($usuario->id);

    $usuario = $usuario->fresh();
    expect($usuario->hasRole($rol->name))->toBeTrue()
        ->and($usuario->hasRole($otroRol->name))->toBeTrue();
});

test('quitar_le_saca_solo_este_rol_al_usuario', function () {
    $this->actingAs(usuarioQueEditaRoles());
    $rol = rolParaUsuarios();
    $otroRol = rolParaUsuarios();
    $usuario = User::factory()->create();
    $usuario->assignRole([$rol, $otroRol]);

    $componente = new Usuarios;
    $componente->mount($rol);
    $componente->quitar($usuario->id);

    $usuario = $usuario->fresh();
    expect($usuario->hasRole($rol->name))->toBeFalse()
        ->and($usuario->hasRole($otroRol->name))->toBeTrue();
});

test('agregar_desde_el_rol_queda_en_el_historial_del_usuario', function () {
    $this->actingAs(usuarioQueEditaRoles());
    $rol = rolParaUsuarios();
    $usuario = User::factory()->create();

    $componente = new Usuarios;
    $componente->mount($rol);
    $componente->agregar($usuario->id);

    $actividad = Activity::where('subject_type', User::class)
        ->where('subject_id', $usuario->id)
        ->where('event', 'roles')
        ->latest('id')
        ->first();

    expect($actividad)->not->toBeNull()
        ->and($actividad->properties['agregados'])->toBe([$rol->name])
        ->and($actividad->properties['quitados'])->toBe([]);
});

test('el_modal_usuarios_del_modulo_monta_la_lista_editable_al_abrirse', function () {
    $this->actingAs(usuarioQueEditaRoles());
    $rol = rolParaUsuarios();

    Livewire::test(RoleUsers::class, ['modulo' => null, 'role' => $rol])
        ->assertDontSeeLivewire(Usuarios::class)
        ->call('showUsers')
        ->assertSeeLivewire(Usuarios::class);
});

test('el_listado_de_disponibles_no_incluye_a_quien_ya_tiene_el_rol', function () {
    $this->actingAs(usuarioQueEditaRoles());
    $rol = rolParaUsuarios();
    $conRol = User::factory()->create(['realname' => 'ZzzRolUsuarios Con']);
    $sinRol = User::factory()->create(['realname' => 'ZzzRolUsuarios Sin']);
    $conRol->assignRole($rol);

    $componente = new Usuarios;
    $componente->mount($rol);
    $componente->search = 'ZzzRolUsuarios';

    expect($componente->disponibles()->pluck('id')->all())->toBe([$sinRol->id])
        ->and($componente->usuarios()->pluck('id')->all())->toBe([$conRol->id]);
});

test('un_usuario_sin_permiso_de_editar_roles_ve_la_lista_pero_no_el_buscador_ni_quitar', function () {
    $this->actingAs(User::factory()->create());
    $rol = rolParaUsuarios();
    User::factory()->create(['realname' => 'ZzzConElRol'])->assignRole($rol);

    Livewire::test(Usuarios::class, ['role' => $rol])
        ->assertSee('ZzzConElRol')
        ->assertDontSee('Agregar usuario')
        ->assertDontSee('Quitar');
});

test('un_usuario_sin_permiso_de_editar_roles_no_puede_agregar', function () {
    $this->actingAs(User::factory()->create());
    $componente = new Usuarios;
    $componente->mount(rolParaUsuarios());

    $componente->agregar(User::factory()->create()->id);
})->throws(HttpException::class);

test('un_usuario_sin_permiso_de_editar_roles_no_puede_quitar', function () {
    $this->actingAs(User::factory()->create());
    $rol = rolParaUsuarios();
    $usuario = User::factory()->create();
    $usuario->assignRole($rol);
    $componente = new Usuarios;
    $componente->mount($rol);

    $componente->quitar($usuario->id);
})->throws(HttpException::class);
