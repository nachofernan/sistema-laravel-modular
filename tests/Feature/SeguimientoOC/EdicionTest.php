<?php

use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use App\Models\Usuarios\Sede;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario que entra al módulo (rol Acceso) y, si $puedeEditar, también puede editar OC (rol Administrar).
 * Los roles y permisos ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioQueEditaOC(?Area $area, bool $puedeEditar = true): User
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

test('un usuario sin permiso de editar no puede modificar una oc', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-ORIGINAL']);

    $this->actingAs(usuarioQueEditaOC($area, puedeEditar: false));

    $this->get(route('seguimientooc.ordenes-compra.edit', $oc->id))->assertForbidden();
    $this->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['numero_oc' => 'ZZQ-CAMBIADA'])->assertForbidden();

    expect($oc->fresh()->numero_oc)->toBe('ZZQ-ORIGINAL');
});

test('un usuario no puede editar una oc de otra area', function () {
    $oc = OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id, 'numero_oc' => 'ZZQ-AJENA-EDIT']);

    $this->actingAs(usuarioQueEditaOC(Area::factory()->create()));

    $this->get(route('seguimientooc.ordenes-compra.edit', $oc->id))->assertNotFound();
    $this->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['numero_oc' => 'ZZQ-HACKEADA'])->assertNotFound();

    expect($oc->fresh()->numero_oc)->toBe('ZZQ-AJENA-EDIT');
});

test('un usuario con permiso ve el formulario de edicion con los datos de la oc', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-PRECARGADA']);

    $this->actingAs(usuarioQueEditaOC($area))
        ->get(route('seguimientooc.ordenes-compra.edit', $oc->id))
        ->assertOk()
        ->assertSee('ZZQ-PRECARGADA');
});

test('editar la ficha actualiza los datos y las sedes sin cambiar el area', function () {
    $area = Area::factory()->create();
    $creador = User::factory()->create();
    $sedes = Sede::factory()->count(2)->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'user_id' => $creador->id, 'numero_oc' => 'ZZQ-VIEJA', 'tipo' => 'material']);
    $oc->asignarSedes([$sedes[0]->id]);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), [
            'numero_oc' => 'ZZQ-NUEVA',
            'tipo' => 'servicio',
            'entrega_a_cargo_de' => 'baesa',
            'fecha_oc_suscripta' => '2026-08-15',
            'sedes' => [$sedes[1]->id],
            'area_id' => 999999,
            'user_id' => 999999,
        ])
        ->assertRedirect(route('seguimientooc.ordenes-compra.show', $oc->id));

    $oc = $oc->fresh();

    expect($oc->numero_oc)->toBe('ZZQ-NUEVA')
        ->and($oc->tipo)->toBe('servicio')
        ->and($oc->entrega_a_cargo_de)->toBe('baesa')
        ->and($oc->fecha_oc_suscripta->format('Y-m-d'))->toBe('2026-08-15')
        ->and($oc->area_id)->toBe($area->id)
        ->and($oc->user_id)->toBe($creador->id)
        ->and($oc->sedes()->pluck('id')->all())->toBe([$sedes[1]->id]);
});

test('al editar se pueden vaciar los datos de la ficha menos el tipo', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-A-VACIAR', 'tipo' => 'servicio', 'legajo_electronico' => 'LE-1/26', 'proveedor_contacto_email' => 'a@b.com']);
    $oc->asignarSedes([Sede::factory()->create()->id]);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['numero_oc' => '', 'tipo' => 'servicio', 'fecha_oc_suscripta' => '', 'legajo_electronico' => '', 'proveedor_contacto_email' => ''])
        ->assertRedirect();

    $oc = $oc->fresh();

    expect($oc->numero_oc)->toBeNull()
        ->and($oc->tipo)->toBe('servicio')
        ->and($oc->fecha_oc_suscripta)->toBeNull()
        ->and($oc->legajo_electronico)->toBeNull()
        ->and($oc->proveedor_contacto_email)->toBeNull()
        ->and($oc->sedes())->toHaveCount(0);
});

test('al editar el tipo no se puede dejar vacio', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'tipo' => 'material']);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => ''])
        ->assertSessionHasErrors(['tipo']);

    expect($oc->fresh()->tipo)->toBe('material');
});

test('el legajo y el mail de contacto se editan desde la ficha y se ven en datos generales', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'legajo_electronico' => null, 'proveedor_contacto_email' => null]);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), [
            'tipo' => $oc->tipo,
            'legajo_electronico' => 'LE-777/26',
            'proveedor_contacto_email' => 'zzq.tecnico@proveedor.com.ar',
        ])
        ->assertRedirect();

    $this->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Legajo electrónico')
        ->assertSee('LE-777/26')
        ->assertSee('mailto:zzq.tecnico@proveedor.com.ar', false)
        ->assertSee('Mail de contacto del proveedor:')
        ->assertSee('Legajo electrónico:');
});

test('las observaciones se editan desde la ficha, se ven en datos generales y quedan en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'observaciones' => 'ZZQ descripción vieja']);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'observaciones' => 'ZZQ descripción nueva'])
        ->assertRedirect();

    expect($oc->fresh()->observaciones)->toBe('ZZQ descripción nueva');

    $this->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSeeInOrder(['Datos generales', 'Observaciones', 'ZZQ descripción nueva'])
        ->assertSee('Observaciones:');
});

test('el importe se edita desde la ficha, se ve en datos generales y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'importe' => null]);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'importe' => '12500'])
        ->assertRedirect();

    expect($oc->fresh()->importe)->toBe('12500.00');

    $this->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Importe')
        ->assertSee('12.500,00')
        ->assertSee('Importe:');
});

test('el importe no puede ser negativo ni un valor no numérico', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'importe' => 100]);

    $this->actingAs(usuarioQueEditaOC($area));

    $this->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'importe' => '-5'])->assertSessionHasErrors(['importe']);
    $this->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'importe' => 'abc'])->assertSessionHasErrors(['importe']);

    expect($oc->fresh()->importe)->toBe('100.00');
});

test('el importe acepta decimales', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'importe' => null]);

    $this->actingAs(usuarioQueEditaOC($area))
        ->put(route('seguimientooc.ordenes-compra.update', $oc->id), ['tipo' => $oc->tipo, 'importe' => '10.5'])
        ->assertRedirect()
        ->assertSessionDoesntHaveErrors(['importe']);

    expect($oc->fresh()->importe)->toBe('10.50');
});
