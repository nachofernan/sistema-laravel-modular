<?php

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use App\Models\Usuarios\Sede;
use Spatie\Permission\PermissionRegistrar;

function cambiosDe(OrdenCompra $oc): array
{
    return OrdenCompraHistorial::where('orden_compra_id', $oc->id)->orderBy('id')->get()
        ->mapWithKeys(fn ($c) => [$c->columna => [$c->antes, $c->despues]])->all();
}

test('cambiar tres campos registra tres filas en el historial', function () {
    $user = User::factory()->create();
    $oc = OrdenCompra::factory()->create(['numero_oc' => 'ZZQ-1', 'tipo' => 'material', 'poliza_reparo' => false]);

    $this->actingAs($user);
    $oc->update(['numero_oc' => 'ZZQ-2', 'tipo' => 'servicio', 'poliza_reparo' => true]);

    expect(cambiosDe($oc))->toBe([
        'numero_oc' => ['ZZQ-1', 'ZZQ-2'],
        'tipo' => ['material', 'servicio'],
        'poliza_reparo' => ['No', 'Sí'],
    ])
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->pluck('user_id')->unique()->all())->toBe([$user->id]);
});

test('las fechas se registran con formato dd/mm/aaaa y vacio como null', function () {
    $oc = OrdenCompra::factory()->create(['fecha_ok_rrhh' => '2026-03-03', 'fecha_ok_seh' => null]);

    $oc->update(['fecha_ok_rrhh' => '2026-04-10', 'fecha_ok_seh' => '2026-05-01']);

    expect(cambiosDe($oc))->toBe([
        'fecha_ok_rrhh' => ['03/03/2026', '10/04/2026'],
        'fecha_ok_seh' => [null, '01/05/2026'],
    ]);
});

test('el proveedor se registra por su razon social', function () {
    $viejo = Proveedor::factory()->create();
    $nuevo = Proveedor::factory()->create();
    $oc = OrdenCompra::factory()->create(['proveedor_id' => $viejo->id]);

    $oc->update(['proveedor_id' => $nuevo->id]);

    expect(cambiosDe($oc))->toBe(['proveedor_id' => [$viejo->razonsocial, $nuevo->razonsocial]]);
});

test('crear una oc o guardarla sin cambios no registra nada', function () {
    $oc = OrdenCompra::factory()->create(['numero_oc' => 'ZZQ-IGUAL']);

    expect(cambiosDe($oc))->toBe([]);

    $oc->update(['numero_oc' => 'ZZQ-IGUAL']);
    $oc->touch();

    expect(cambiosDe($oc))->toBe([]);
});

test('un cambio sin usuario logueado queda con el usuario vacio', function () {
    $oc = OrdenCompra::factory()->create(['numero_oc' => 'ZZQ-SIN-USER']);

    $oc->update(['numero_oc' => 'ZZQ-OTRO']);

    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->first()->user_id)->toBeNull();
});

test('cambiar las sedes registra una sola fila en el historial', function () {
    $madariaga = Sede::factory()->create(['nombre' => 'ZZQ Madariaga']);
    $necochea = Sede::factory()->create(['nombre' => 'ZZQ Necochea']);
    $oc = OrdenCompra::factory()->create();
    $oc->asignarSedes([$madariaga->id]);

    // Recién creada: asignar las sedes iniciales no es un cambio.
    expect(cambiosDe($oc))->toBe([]);

    $oc = OrdenCompra::find($oc->id);
    $oc->asignarSedes([$necochea->id, $madariaga->id]);

    expect(cambiosDe($oc))->toBe(['sedes' => ['ZZQ Madariaga', 'ZZQ Madariaga, ZZQ Necochea']]);

    // Asignar las mismas sedes de nuevo no es un cambio.
    $oc->asignarSedes([$madariaga->id, $necochea->id]);

    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->count())->toBe(1);
});

test('borrar una oc borra su historial', function () {
    $oc = OrdenCompra::factory()->create(['numero_oc' => 'ZZQ-A']);
    $oc->update(['numero_oc' => 'ZZQ-B']);

    $oc->delete();

    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->count())->toBe(0);
});

test('editar la ficha desde la pantalla queda en el historial a nombre del usuario y se ve en el detalle', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-PANTALLA']);

    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));
    $admin = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
    $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Editar', 'guard_name' => 'web']));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create(['area_id' => $area->id, 'name' => 'ZZQ Editora']);
    $user->assignRole([$acceso, $admin]);

    $this->actingAs($user)
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['numero_oc' => 'ZZQ-PANTALLA-2', 'tipo' => $oc->tipo])
        ->assertRedirect();

    $this->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Historial de cambios')
        ->assertSee('Número de OC:')
        ->assertSee('ZZQ-PANTALLA-2')
        ->assertSee('ZZQ Editora');
});
