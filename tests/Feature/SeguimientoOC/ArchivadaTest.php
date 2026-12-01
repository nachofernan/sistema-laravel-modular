<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario del área con acceso al módulo y, si $puedeEditar, con el permiso de editar OC.
 * Los roles y permisos ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioDeArchivadas(?Area $area, bool $puedeEditar = true): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));

    $user = User::factory()->create(['area_id' => $area?->id]);
    $user->assignRole($acceso);

    if ($puedeEditar) {
        $administrar = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Editar', 'guard_name' => 'web']));
        $user->assignRole($administrar);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

test('una oc nueva nace activa', function () {
    $oc = OrdenCompra::create(['tipo' => 'servicio']);

    expect($oc->estado)->toBe('activa')
        ->and($oc->fresh()->estado)->toBe('activa')
        ->and($oc->estaArchivada())->toBeFalse();
});

test('archivar y reactivar una oc queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $user = usuarioDeArchivadas($area);

    $this->actingAs($user)
        ->post(route('seguimientooc.ordenes-compra.archivar', $oc->id))
        ->assertRedirect(route('seguimientooc.ordenes-compra.show', $oc->id));

    expect($oc->fresh()->estado)->toBe('archivada');

    $this->post(route('seguimientooc.ordenes-compra.reactivar', $oc->id))->assertRedirect();

    expect($oc->fresh()->estado)->toBe('activa')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'estado')->orderBy('id')->get()
            ->map(fn ($c) => [$c->antes, $c->despues, $c->user_id])->all())
        ->toBe([['Activa', 'Archivada', $user->id], ['Archivada', 'Activa', $user->id]]);
});

test('un usuario sin permiso de editar no puede archivar ni reactivar', function () {
    $area = Area::factory()->create();
    $activa = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $archivada = OrdenCompra::factory()->create(['area_id' => $area->id, 'estado' => 'archivada']);

    $this->actingAs(usuarioDeArchivadas($area, puedeEditar: false));

    $this->post(route('seguimientooc.ordenes-compra.archivar', $activa->id))->assertForbidden();
    $this->post(route('seguimientooc.ordenes-compra.reactivar', $archivada->id))->assertForbidden();

    expect($activa->fresh()->estado)->toBe('activa')
        ->and($archivada->fresh()->estado)->toBe('archivada');
});

test('no se puede archivar ni reactivar una oc de otra area', function () {
    $oc = OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id]);

    $this->actingAs(usuarioDeArchivadas(Area::factory()->create()));

    $this->post(route('seguimientooc.ordenes-compra.archivar', $oc->id))->assertNotFound();
    $this->post(route('seguimientooc.ordenes-compra.reactivar', $oc->id))->assertNotFound();

    expect($oc->fresh()->estado)->toBe('activa');
});

test('el detalle muestra el estado y el boton que corresponde', function () {
    $area = Area::factory()->create();
    $activa = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $archivada = OrdenCompra::factory()->create(['area_id' => $area->id, 'estado' => 'archivada']);

    $this->actingAs(usuarioDeArchivadas($area));

    $this->get(route('seguimientooc.ordenes-compra.show', $activa->id))
        ->assertOk()->assertSee('Archivar')->assertDontSee('Reactivar')->assertDontSee('Archivada');

    $this->get(route('seguimientooc.ordenes-compra.show', $archivada->id))
        ->assertOk()->assertSee('Reactivar')->assertSee('Archivada');

    // Quien solo puede mirar no ve los botones.
    $this->actingAs(usuarioDeArchivadas($area, puedeEditar: false))
        ->get(route('seguimientooc.ordenes-compra.show', $activa->id))
        ->assertOk()->assertDontSee('Archivar');
});

test('una oc archivada se puede seguir editando por ahora', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'estado' => 'archivada', 'numero_oc' => 'ZZQ-ARCH-1']);

    $this->actingAs(usuarioDeArchivadas($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'numero_oc' => 'ZZQ-ARCH-2'])
        ->assertRedirect();

    expect($oc->fresh()->numero_oc)->toBe('ZZQ-ARCH-2')
        ->and($oc->fresh()->estado)->toBe('archivada');
});

test('el listado muestra solo las activas y las archivadas se piden a proposito', function () {
    $area = Area::factory()->create();
    OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-ACTIVA']);
    OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-ARCHIVADA', 'estado' => 'archivada']);

    $this->actingAs(usuarioDeArchivadas($area));

    Livewire::test(Search::class)
        ->assertSee('ZZQ-ACTIVA')
        ->assertDontSee('ZZQ-ARCHIVADA')
        ->set('estado', 'archivada')
        ->assertSee('ZZQ-ARCHIVADA')
        ->assertDontSee('ZZQ-ACTIVA');
});
