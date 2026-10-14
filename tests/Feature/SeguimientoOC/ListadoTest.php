<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario del área indicada. Con $conAcceso tiene el rol SeguimientoOC/Acceso (que agrupa el permiso Ver);
 * el rol y el permiso ya existen en la base de dev, firstOrCreate los reutiliza.
 */
function usuarioDeSeguimiento(?Area $area, bool $conAcceso = true): User
{
    $user = User::factory()->create(['area_id' => $area?->id]);

    if ($conAcceso) {
        $permiso = Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']);
        $rol = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
        $rol->givePermissionTo($permiso);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->assignRole($rol);
    }

    return $user;
}

test('un usuario ve solo las oc de su area y subareas', function () {
    $padre = Area::factory()->create();
    $hija = Area::factory()->create(['area_id' => $padre->id]);
    $otra = Area::factory()->create();

    $ocPadre = OrdenCompra::factory()->create(['area_id' => $padre->id]);
    $ocHija = OrdenCompra::factory()->create(['area_id' => $hija->id]);
    $ocOtra = OrdenCompra::factory()->create(['area_id' => $otra->id]);

    $visibles = OrdenCompra::visiblesPara(usuarioDeSeguimiento($padre))->pluck('id');

    expect($visibles)->toContain($ocPadre->id, $ocHija->id)
        ->and($visibles)->not->toContain($ocOtra->id);

    // La subárea no ve hacia arriba.
    expect(OrdenCompra::visiblesPara(usuarioDeSeguimiento($hija))->pluck('id'))
        ->toContain($ocHija->id)
        ->not->toContain($ocPadre->id);
});

test('un usuario sin area no ve ninguna oc', function () {
    OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id]);

    expect(OrdenCompra::visiblesPara(usuarioDeSeguimiento(null))->count())->toBe(0);
});

test('un usuario sin acceso no puede ver el listado de oc', function () {
    $this->actingAs(usuarioDeSeguimiento(Area::factory()->create(), conAcceso: false));

    $this->get(route('seguimientooc.servicios.index'))->assertForbidden();
    $this->get(route('seguimientooc.materiales.index'))->assertForbidden();
});

test('un usuario con acceso puede ver el listado de oc', function () {
    $this->actingAs(usuarioDeSeguimiento(Area::factory()->create()));

    $this->get(route('seguimientooc.servicios.index'))->assertOk()->assertSee('Seguimiento de Órdenes de Compra — Servicios');
    $this->get(route('seguimientooc.materiales.index'))->assertOk()->assertSee('Seguimiento de Órdenes de Compra — Materiales');
});

test('el componente del listado rechaza a un usuario sin permiso', function () {
    $this->actingAs(usuarioDeSeguimiento(Area::factory()->create(), conAcceso: false));

    Livewire::test(Search::class)->assertForbidden();
});

test('el listado muestra solo las oc del area del usuario y busca por numero', function () {
    $area = Area::factory()->create();
    OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-PROPIA']);
    OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-OTRA-BUSQUEDA']);
    OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id, 'numero_oc' => 'ZZQ-AJENA']);

    $this->actingAs(usuarioDeSeguimiento($area));

    Livewire::test(Search::class)
        ->assertSee('ZZQ-PROPIA')
        ->assertDontSee('ZZQ-AJENA')
        ->set('search', 'BUSQUEDA')
        ->assertSee('ZZQ-OTRA-BUSQUEDA')
        ->assertDontSee('ZZQ-PROPIA');
});

test('un usuario con acceso ve el detalle de una oc de su area', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-DETALLE']);

    $this->actingAs(usuarioDeSeguimiento($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('ZZQ-DETALLE')
        ->assertSee('Documentación y OK de las áreas');
});

test('un usuario no puede ver el detalle de una oc de otra area', function () {
    $oc = OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id, 'numero_oc' => 'ZZQ-AJENA-DETALLE']);

    $this->actingAs(usuarioDeSeguimiento(Area::factory()->create()))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertNotFound();
});

test('un usuario sin acceso no puede ver el detalle de una oc', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeSeguimiento($area, conAcceso: false))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertForbidden();
});

test('el detalle de una oc de materiales oculta las secciones de servicios', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeSeguimiento($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Anticipo financiero')
        ->assertDontSee('Documentación y OK de las áreas');
});

test('el listado no muestra un ok que no se necesita y no se dio', function () {
    $area = Area::factory()->create();
    OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'numero_oc' => 'ZZQ-CHIPS',
        'requiere_ok_rrhh' => true, 'fecha_ok_rrhh' => null,
        'requiere_ok_tesoreria' => false, 'fecha_ok_tesoreria' => null,
        'requiere_ok_legales' => false, 'fecha_ok_legales' => '2026-05-05',
    ]);

    $this->actingAs(usuarioDeSeguimiento($area));

    Livewire::test(Search::class)
        ->assertSee('ZZQ-CHIPS')
        ->assertSeeHtml('Pendiente RRHH')          // se necesita y falta
        ->assertDontSeeHtml('Pendiente Tes')       // no se necesita y no se dio: no aparece
        ->assertSeeHtml('OK Leg: 05/05/2026');     // no se necesitaba, pero se dio: sí aparece
});

test('el listado y el detalle avisan cuando el numero de oc esta duplicado', function () {
    $area = Area::factory()->create();
    $ajena = Area::factory()->create();
    $a = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-DUP-1']);
    $b = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-DUP-1']);
    $unica = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-UNICA-1']);
    // Una repetida en otra área no cuenta: el usuario no la ve.
    $conAjena = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-AJENA-1']);
    OrdenCompra::factory()->create(['area_id' => $ajena->id, 'numero_oc' => 'ZZQ-AJENA-1']);

    $usuario = usuarioDeSeguimiento($area);

    expect(OrdenCompra::numerosDuplicados($usuario, ['ZZQ-DUP-1', 'ZZQ-UNICA-1', 'ZZQ-AJENA-1', null])->all())->toBe(['ZZQ-DUP-1']);

    $this->actingAs($usuario);

    Livewire::test(Search::class, ['tipo' => 'servicio'])
        ->set('search', 'ZZQ-UNICA-1')
        ->assertDontSee('Duplicado')
        ->set('search', 'ZZQ-DUP-1')
        ->assertSee('Duplicado');

    $this->get(route('seguimientooc.ordenes-compra.show', $a->id))->assertOk()->assertSee('Duplicado');
    $this->get(route('seguimientooc.ordenes-compra.show', $unica->id))->assertOk()->assertDontSee('Duplicado');
});
