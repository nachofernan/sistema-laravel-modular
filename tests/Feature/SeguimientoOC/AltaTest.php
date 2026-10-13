<?php

use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use App\Models\Usuarios\Sede;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario que entra al módulo (rol Acceso) y, si $puedeCrear, también puede cargar OC (rol Administrar).
 * Los roles y permisos ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioQueCargaOC(?Area $area, bool $puedeCrear = true): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));

    $user = User::factory()->create(['area_id' => $area?->id]);
    $user->assignRole($acceso);

    if ($puedeCrear) {
        $administrar = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Crear', 'guard_name' => 'web']));
        $user->assignRole($administrar);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

test('un usuario sin permiso de crear no puede cargar una oc', function () {
    $this->actingAs(usuarioQueCargaOC(Area::factory()->create(), puedeCrear: false));

    $this->get(route('seguimientooc.ordenes-compra.create'))->assertForbidden();
    $this->post(route('seguimientooc.ordenes-compra.store'), ['numero_oc' => 'ZZQ-SIN-PERMISO'])->assertForbidden();

    expect(OrdenCompra::where('numero_oc', 'ZZQ-SIN-PERMISO')->count())->toBe(0);
});

test('un usuario con permiso ve el formulario de alta', function () {
    $this->actingAs(usuarioQueCargaOC(Area::factory()->create()))
        ->get(route('seguimientooc.ordenes-compra.create'))
        ->assertOk()
        ->assertSee('Datos básicos');
});

test('una oc cargada queda en el area del usuario con sus sedes', function () {
    $area = Area::factory()->create();
    $user = usuarioQueCargaOC($area);
    $sedes = Sede::factory()->count(2)->create();

    $this->actingAs($user)
        ->post(route('seguimientooc.ordenes-compra.store'), [
            'numero_oc' => 'ZZQ-ALTA',
            'tipo' => 'servicio',
            'entrega_a_cargo_de' => 'baesa',
            'fecha_oc_suscripta' => '2026-09-01',
            'sedes' => $sedes->pluck('id')->all(),
        ])
        ->assertRedirect(route('seguimientooc.servicios.index'));

    $oc = OrdenCompra::where('numero_oc', 'ZZQ-ALTA')->firstOrFail();

    expect($oc->area_id)->toBe($area->id)
        ->and($oc->user_id)->toBe($user->id)
        ->and($oc->tipo)->toBe('servicio')
        ->and($oc->fecha_oc_suscripta->format('Y-m-d'))->toBe('2026-09-01')
        ->and($oc->sedes()->pluck('id')->sort()->values()->all())->toBe($sedes->pluck('id')->sort()->values()->all());
});

test('se puede cargar una oc con solo el tipo', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), ['tipo' => 'material'])
        // Vuelve al listado del tipo que se cargó.
        ->assertRedirect(route('seguimientooc.materiales.index'));

    expect(OrdenCompra::where('area_id', $area->id)->count())->toBe(1);
});

test('el alta que se abre desde materiales ya trae el tipo elegido y vuelve a ese listado', function () {
    $this->actingAs(usuarioQueCargaOC(Area::factory()->create()))
        ->get(route('seguimientooc.ordenes-compra.create', ['tipo' => 'material']))
        ->assertOk()
        ->assertSee('value="material" required class="peer sr-only" checked', false)
        ->assertSee('href="'.route('seguimientooc.materiales.index').'"', false);
});

test('el tipo es obligatorio al cargar una oc', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), ['numero_oc' => 'ZZQ-SIN-TIPO'])
        ->assertSessionHasErrors(['tipo']);

    expect(OrdenCompra::where('numero_oc', 'ZZQ-SIN-TIPO')->count())->toBe(0);
});

test('al cargar una oc se guardan el legajo electronico y el mail de contacto del proveedor', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), [
            'numero_oc' => 'ZZQ-CONTACTO',
            'tipo' => 'servicio',
            'legajo_electronico' => 'LE-1234/26',
            'proveedor_contacto_email' => 'tecnico@proveedor.com.ar',
        ])
        ->assertRedirect();

    $oc = OrdenCompra::where('numero_oc', 'ZZQ-CONTACTO')->firstOrFail();

    expect($oc->legajo_electronico)->toBe('LE-1234/26')
        ->and($oc->proveedor_contacto_email)->toBe('tecnico@proveedor.com.ar');
});

test('un mail de contacto invalido se rechaza', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), ['numero_oc' => 'ZZQ-MAIL-MAL', 'tipo' => 'servicio', 'proveedor_contacto_email' => 'no-es-un-mail'])
        ->assertSessionHasErrors(['proveedor_contacto_email']);

    expect(OrdenCompra::where('numero_oc', 'ZZQ-MAIL-MAL')->count())->toBe(0);
});

test('un usuario sin area no puede cargar una oc', function () {
    $this->actingAs(usuarioQueCargaOC(null));

    $this->get(route('seguimientooc.ordenes-compra.create'))->assertForbidden();
    $this->post(route('seguimientooc.ordenes-compra.store'), ['numero_oc' => 'ZZQ-SIN-AREA'])->assertForbidden();

    expect(OrdenCompra::where('numero_oc', 'ZZQ-SIN-AREA')->count())->toBe(0);
});

test('un tipo invalido o un proveedor inexistente se rechazan', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), ['tipo' => 'otra-cosa', 'proveedor_id' => 999999999])
        ->assertSessionHasErrors(['tipo', 'proveedor_id']);

    expect(OrdenCompra::where('area_id', $area->id)->count())->toBe(0);
});

test('al cargar una oc se guarda su descripcion en observaciones', function () {
    $area = Area::factory()->create();

    $this->actingAs(usuarioQueCargaOC($area))
        ->post(route('seguimientooc.ordenes-compra.store'), ['numero_oc' => 'ZZQ-DESCRIPCION', 'tipo' => 'servicio', 'observaciones' => 'Reparación de la bomba 3'])
        ->assertRedirect();

    expect(OrdenCompra::where('numero_oc', 'ZZQ-DESCRIPCION')->value('observaciones'))->toBe('Reparación de la bomba 3');
});
