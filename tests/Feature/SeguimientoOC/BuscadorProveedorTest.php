<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Formulario\BuscadorProveedor;
use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/** Usuario con acceso al módulo y, si $puedeCargar, con los permisos de crear y editar OC. */
function usuarioDelBuscador(Area $area, bool $puedeCargar = true): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));

    $user = User::factory()->create(['area_id' => $area->id]);
    $user->assignRole($acceso);

    if ($puedeCargar) {
        $administrar = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Crear', 'guard_name' => 'web']));
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Editar', 'guard_name' => 'web']));
        $user->assignRole($administrar);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

test('el buscador de proveedor rechaza a quien no puede cargar ni editar', function () {
    $this->actingAs(usuarioDelBuscador(Area::factory()->create(), puedeCargar: false));

    Livewire::test(BuscadorProveedor::class)->assertForbidden();
});

test('el buscador encuentra por razon social y por cuit, y no lista nada con menos de dos letras', function () {
    $proveedor = Proveedor::factory()->create(['razonsocial' => 'ZZQ Turbinas del Sur SA', 'cuit' => '30-99887766-5']);
    Proveedor::factory()->create(['razonsocial' => 'ZZQ Otra Empresa SRL']);

    $this->actingAs(usuarioDelBuscador(Area::factory()->create()));

    Livewire::test(BuscadorProveedor::class)
        ->assertDontSee('ZZQ Turbinas del Sur SA')
        ->set('buscar', 'Z')
        ->assertDontSee('ZZQ Turbinas del Sur SA')
        ->set('buscar', 'ZZQ Turb')
        ->assertSee('ZZQ Turbinas del Sur SA')
        ->assertDontSee('ZZQ Otra Empresa SRL')
        ->set('buscar', '30-99887766')
        ->assertSeeHtml("elegir({$proveedor->id})");
});

test('elegir un proveedor lo deja en el input oculto del formulario y se puede cambiar', function () {
    $proveedor = Proveedor::factory()->create(['razonsocial' => 'ZZQ Elegido SA']);

    $this->actingAs(usuarioDelBuscador(Area::factory()->create()));

    Livewire::test(BuscadorProveedor::class)
        ->assertSeeHtml('name="proveedor_id" value=""')
        ->call('elegir', $proveedor->id)
        ->assertSet('proveedorId', $proveedor->id)
        ->assertSeeHtml('name="proveedor_id" value="'.$proveedor->id.'"')
        ->assertSee('ZZQ Elegido SA')
        ->call('quitar')
        ->assertSet('proveedorId', null)
        ->assertSeeHtml('name="proveedor_id" value=""');
});

test('al cambiar de proveedor queda a la vista el anterior y se puede volver a elegir', function () {
    $original = Proveedor::factory()->create(['razonsocial' => 'ZZQ Original SA']);

    $this->actingAs(usuarioDelBuscador(Area::factory()->create()));

    Livewire::test(BuscadorProveedor::class, ['proveedorId' => $original->id])
        ->assertDontSee('Antes estaba')
        ->call('quitar')
        ->assertSet('proveedorId', null)
        ->assertSee('Antes estaba')
        ->assertSee('ZZQ Original SA')
        ->call('elegir', $original->id)
        ->assertSet('proveedorId', $original->id)
        ->assertDontSee('Antes estaba');
});

test('el buscador no ofrece proveedores con el estado excluido', function () {
    Proveedor::factory()->create(['razonsocial' => 'ZZQ Vigente SA', 'estado_id' => 1]);
    $excluido = Proveedor::factory()->create(['razonsocial' => 'ZZQ Dado de Baja SA', 'estado_id' => 4]);

    $this->actingAs(usuarioDelBuscador(Area::factory()->create()));

    Livewire::test(BuscadorProveedor::class)
        ->set('buscar', 'ZZQ')
        ->assertSee('ZZQ Vigente SA')
        ->assertDontSee('ZZQ Dado de Baja SA')
        ->call('elegir', $excluido->id)
        ->assertNotFound();

    // El que la OC ya tenía se puede recuperar aunque hoy esté excluido.
    Livewire::test(BuscadorProveedor::class, ['proveedorId' => $excluido->id])
        ->assertSee('ZZQ Dado de Baja SA')
        ->call('quitar')
        ->call('elegir', $excluido->id)
        ->assertSet('proveedorId', $excluido->id);
});

test('elegir un proveedor inexistente da 404', function () {
    $this->actingAs(usuarioDelBuscador(Area::factory()->create()));

    Livewire::test(BuscadorProveedor::class)->call('elegir', 999999999)->assertNotFound();
});

test('el formulario de edicion muestra el proveedor que ya tenia la oc', function () {
    $area = Area::factory()->create();
    $proveedor = Proveedor::factory()->create(['razonsocial' => 'ZZQ Precargado SA']);
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'proveedor_id' => $proveedor->id]);

    $this->actingAs(usuarioDelBuscador($area))
        ->get(route('seguimientooc.ordenes-compra.edit', $oc->id))
        ->assertOk()
        ->assertSee('ZZQ Precargado SA')
        ->assertSee('name="proveedor_id" value="'.$proveedor->id.'"', false);
});
