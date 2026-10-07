<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Fechas;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Historial;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Usuario del área con acceso al módulo y, si $puedeEditar, con el permiso de editar OC.
 * Los roles y permisos ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioDeModales(?Area $area, bool $puedeEditar = true): User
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

// --- Fechas ---------------------------------------------------------------

test('el modal de fechas guarda y deja el cambio en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_inicio_obra' => '2026-01-10', 'fecha_fin_obra' => null]);
    $user = usuarioDeModales($area);

    $this->actingAs($user);

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('open', true)
        ->assertSet('fecha_inicio_obra', '2026-01-10')
        ->set('fecha_inicio_obra', '2026-02-15')
        ->set('fecha_fin_obra', '2026-06-30')
        ->call('guardar')
        ->assertSet('open', false)
        ->assertDispatched('oc-actualizada')
        ->assertDispatched('fechas-guardadas');

    $oc = $oc->fresh();

    expect($oc->fecha_inicio_obra->format('Y-m-d'))->toBe('2026-02-15')
        ->and($oc->fecha_fin_obra->format('Y-m-d'))->toBe('2026-06-30')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('user_id', $user->id)->pluck('columna')->sort()->values()->all())
        ->toBe(['fecha_fin_obra', 'fecha_inicio_obra']);
});

test('el modal de fechas puede vaciar una fecha', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_fin_real_obra' => '2026-05-01']);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->call('editar')
        ->set('fecha_fin_real_obra', '')
        ->call('guardar');

    expect($oc->fresh()->fecha_fin_real_obra)->toBeNull();
});

test('el modal de fechas rechaza una fecha invalida y no guarda', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_inicio_obra' => '2026-01-10']);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->call('editar')
        ->set('fecha_inicio_obra', 'no-es-una-fecha')
        ->call('guardar')
        ->assertHasErrors(['fecha_inicio_obra'])
        ->assertSet('open', true);

    expect($oc->fresh()->fecha_inicio_obra->format('Y-m-d'))->toBe('2026-01-10');
});

test('un usuario sin permiso de editar no puede guardar las fechas ni ve el boton', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_inicio_obra' => '2026-01-10']);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->assertDontSeeHtml('wire:click="editar"')
        ->set('fecha_inicio_obra', '2026-12-31')
        ->call('guardar')
        ->assertForbidden();

    expect($oc->fresh()->fecha_inicio_obra->format('Y-m-d'))->toBe('2026-01-10');
});

test('el componente de fechas no se monta con una oc de otra area', function () {
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => Area::factory()->create()->id]);

    $this->actingAs(usuarioDeModales(Area::factory()->create()));

    expect(fn () => Livewire::test(Fechas::class, ['oc' => $oc]))->toThrow(ModelNotFoundException::class);
});

test('en una oc de materiales la tarjeta de fechas no ofrece editar', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->assertSee('OC suscripta')
        ->assertDontSee('Inicio de obra')
        ->assertDontSeeHtml('wire:click="editar"');
});

// --- Historial ------------------------------------------------------------

test('la tarjeta de historial muestra los cambios y se actualiza con el evento', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-H1']);

    $this->actingAs(usuarioDeModales($area));

    $tarjeta = Livewire::test(Historial::class, ['oc' => $oc])
        ->assertSee('Todavía no hay cambios registrados.');

    $oc->update(['numero_oc' => 'ZZQ-H2']);

    $tarjeta->dispatch('oc-actualizada')
        ->assertSee('Número de OC:')
        ->assertSee('ZZQ-H2');
});
