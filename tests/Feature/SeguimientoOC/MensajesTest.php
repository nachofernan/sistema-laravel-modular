<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Mensajes;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraMensaje;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario de SOLO LECTURA del área (rol Acceso, sin permiso de editar); con $conAcceso en false no tiene ni eso.
 * El rol y el permiso ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioDeSoloLectura(?Area $area, bool $conAcceso = true, string $nombre = 'ZZQ Lector'): User
{
    // Los mensajes muestran el nombre real (realname), no el de usuario.
    $user = User::factory()->create(['area_id' => $area?->id, 'name' => $nombre, 'realname' => $nombre]);

    if ($conAcceso) {
        $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
        $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->assignRole($acceso);
    }

    return $user;
}

test('cualquier usuario con acceso puede enviar un mensaje y queda a su nombre', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $lector = usuarioDeSoloLectura($area);

    $this->actingAs($lector);

    Livewire::test(Mensajes::class, ['oc' => $oc])
        ->assertSee('Todavía no hay mensajes')
        ->set('mensaje', '  ZZQ ¿Ya llegó la póliza?  ')
        ->call('enviar')
        ->assertHasNoErrors()
        ->assertSet('mensaje', '')
        ->assertSee('ZZQ ¿Ya llegó la póliza?')
        ->assertSee('ZZQ Lector');

    $guardado = OrdenCompraMensaje::where('orden_compra_id', $oc->id)->sole();

    expect($guardado->user_id)->toBe($lector->id)
        ->and($guardado->mensaje)->toBe('ZZQ ¿Ya llegó la póliza?');
});

test('los mensajes se muestran del mas viejo al mas nuevo', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $user = usuarioDeSoloLectura($area);

    $this->actingAs($user);

    Livewire::test(Mensajes::class, ['oc' => $oc])
        ->set('mensaje', 'ZZQ primero')->call('enviar')
        ->set('mensaje', 'ZZQ segundo')->call('enviar')
        ->assertSeeInOrder(['ZZQ primero', 'ZZQ segundo']);
});

test('un mensaje vacio o demasiado largo no se envia', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeSoloLectura($area));

    Livewire::test(Mensajes::class, ['oc' => $oc])
        ->set('mensaje', '   ')->call('enviar')->assertHasErrors(['mensaje' => 'required'])
        ->set('mensaje', str_repeat('a', 2001))->call('enviar')->assertHasErrors(['mensaje' => 'max']);

    expect(OrdenCompraMensaje::where('orden_compra_id', $oc->id)->count())->toBe(0);
});

test('un usuario sin acceso no puede enviar mensajes', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeSoloLectura($area, conAcceso: false));

    Livewire::test(Mensajes::class, ['oc' => $oc])
        ->set('mensaje', 'ZZQ colado')
        ->call('enviar')
        ->assertForbidden();

    expect(OrdenCompraMensaje::where('orden_compra_id', $oc->id)->count())->toBe(0);
});

test('la charla de una oc de otra area no se monta', function () {
    $oc = OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id]);

    $this->actingAs(usuarioDeSoloLectura(Area::factory()->create()));

    expect(fn () => Livewire::test(Mensajes::class, ['oc' => $oc]))->toThrow(ModelNotFoundException::class);
});

test('borrar una oc borra sus mensajes', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->mensajes()->create(['user_id' => usuarioDeSoloLectura($area)->id, 'mensaje' => 'ZZQ adiós']);

    $oc->delete();

    expect(OrdenCompraMensaje::where('orden_compra_id', $oc->id)->count())->toBe(0);
});

test('el detalle de la oc muestra la tarjeta de mensajes', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->mensajes()->create(['user_id' => usuarioDeSoloLectura($area)->id, 'mensaje' => 'ZZQ visible en el detalle']);

    $this->actingAs(usuarioDeSoloLectura($area, nombre: 'ZZQ Otro Lector'))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Mensajes')
        ->assertSee('ZZQ visible en el detalle')
        ->assertSee('Los mensajes enviados no se pueden editar ni borrar.');
});
