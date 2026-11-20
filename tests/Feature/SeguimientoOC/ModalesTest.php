<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\AnticipoFinanciero;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Entrega;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Fechas;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Historial;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaAdjudicacion;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaReparo;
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
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_inicio_obra' => '2026-01-10', 'fecha_inicio_real_obra' => null, 'fecha_fin_obra' => null]);
    $user = usuarioDeModales($area);

    $this->actingAs($user);

    Livewire::test(Fechas::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('open', true)
        ->assertSet('fecha_inicio_obra', '2026-01-10')
        ->set('fecha_inicio_obra', '2026-02-15')
        ->set('fecha_inicio_real_obra', '2026-02-18')
        ->set('fecha_fin_obra', '2026-06-30')
        ->call('guardar')
        ->assertSet('open', false)
        ->assertDispatched('oc-actualizada')
        ->assertDispatched('tarjeta-guardada')
        ->assertSee('Inicio real de obra')
        ->assertSee('18/02/2026');

    $oc = $oc->fresh();

    expect($oc->fecha_inicio_obra->format('Y-m-d'))->toBe('2026-02-15')
        ->and($oc->fecha_inicio_real_obra->format('Y-m-d'))->toBe('2026-02-18')
        ->and($oc->fecha_fin_obra->format('Y-m-d'))->toBe('2026-06-30')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('user_id', $user->id)->pluck('columna')->sort()->values()->all())
        ->toBe(['fecha_fin_obra', 'fecha_inicio_obra', 'fecha_inicio_real_obra']);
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

// --- OK de las áreas ------------------------------------------------------

test('el modal de un area guarda solo su ok y deja el cambio en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_ok_rrhh' => null, 'requiere_ok_rrhh' => true, 'fecha_ok_seh' => '2026-03-03']);
    $user = usuarioDeModales($area);

    $this->actingAs($user);

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'rrhh')
        ->assertSet('open', true)
        ->assertSet('enEdicion', 'rrhh')
        ->assertSet('fecha', null)
        ->assertSee('OK de RRHH')
        ->set('fecha', '2026-04-01')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('open', false)
        ->assertDispatched('tarjeta-guardada')
        // Otra área abre su propio modal, con su fecha.
        ->call('editarArea', 'seh')
        ->assertSet('fecha', '2026-03-03')
        ->set('fecha', '')
        ->call('guardar')
        ->assertHasNoErrors();

    $oc = $oc->fresh();

    expect($oc->fecha_ok_rrhh->format('Y-m-d'))->toBe('2026-04-01')
        ->and($oc->fecha_ok_seh)->toBeNull()
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('user_id', $user->id)->pluck('columna')->sort()->values()->all())
        ->toBe(['fecha_ok_rrhh', 'fecha_ok_seh']);
});

test('el modal de rrhh guarda el limite de ingreso y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_ok_rrhh' => null, 'fecha_limite_ingreso_planta' => null]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        // Solo el modal de RRHH tiene el campo.
        ->call('editarArea', 'seh')
        ->assertDontSee('Límite de ingreso a planta')
        ->call('editarArea', 'rrhh')
        ->assertSee('Límite de ingreso a planta')
        ->set('fecha', '2026-10-01')
        ->set('fecha_limite_ingreso', '2026-12-15')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Ingreso hasta')
        ->assertSee('15/12/2026')
        // Al volver a abrirlo, trae la fecha guardada.
        ->call('editarArea', 'rrhh')
        ->assertSet('fecha_limite_ingreso', '2026-12-15');

    $cambio = OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'fecha_limite_ingreso_planta')->first();

    expect($oc->fresh()->fecha_limite_ingreso_planta->format('Y-m-d'))->toBe('2026-12-15')
        ->and($cambio->only(['antes', 'despues']))->toBe(['antes' => null, 'despues' => '15/12/2026'])
        ->and($cambio->etiqueta())->toBe('Límite de ingreso a planta (RRHH)');
});

test('el modal de legales guarda sus tres fechas', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id, 'fecha_pedido_documentacion' => '2026-09-01', 'requiere_ok_legales' => true,
        'fecha_legales_proveedor_produccion' => null, 'fecha_legales_produccion_legales' => null, 'fecha_ok_legales' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'legales')
        ->assertSee('Proveedor → Producción')
        ->set('fecha_proveedor_produccion', '2026-09-05')
        ->set('fecha_produccion_legales', '2026-09-06')
        ->set('fecha', '2026-09-16')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Recorrido de Legales')
        ->assertSee('16/09/2026')
        ->assertDontSee('OK 16/09/2026')
        ->assertSee('tardó 15 días');

    $oc = $oc->fresh();

    expect($oc->fecha_legales_proveedor_produccion->format('Y-m-d'))->toBe('2026-09-05')
        ->and($oc->fecha_legales_produccion_legales->format('Y-m-d'))->toBe('2026-09-06')
        ->and($oc->fecha_ok_legales->format('Y-m-d'))->toBe('2026-09-16');

    // El modal de otra área no toca las fechas de Legales aunque le lleguen.
    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'rrhh')
        ->assertDontSee('Legales → Producción (es el OK de Legales)')
        ->set('fecha_proveedor_produccion', '2026-01-01')
        ->call('guardar');

    expect($oc->fresh()->fecha_legales_proveedor_produccion->format('Y-m-d'))->toBe('2026-09-05');
});

test('el modal del pedido de documentacion guarda la fecha y desde ahi se cuentan los dias', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id, 'fecha_pedido_documentacion' => null,
        'fecha_ok_rrhh' => '2026-02-26', 'requiere_ok_rrhh' => true,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertSee('Sin esta fecha no se pueden contar los días de cada área.')
        ->assertDontSee('tardó')
        ->call('editarPedido')
        ->assertSet('enEdicion', 'pedido')
        ->set('fecha', '2026-02-20')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Enviado el 20/02/2026')
        ->assertSee('tardó 6 días');

    expect($oc->fresh()->fecha_pedido_documentacion->format('Y-m-d'))->toBe('2026-02-20');
});

test('el modal de un area rechaza una fecha invalida y un area que no existe', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_ok_ma' => null]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'ma')
        ->set('fecha', 'ayer')
        ->call('guardar')
        ->assertHasErrors(['fecha']);

    expect($oc->fresh()->fecha_ok_ma)->toBeNull();

    Livewire::test(OkAreas::class, ['oc' => $oc])->call('editarArea', 'cualquiera')->assertStatus(422);

    // El área también se valida al guardar: con ella se arma el nombre de la columna.
    Livewire::test(OkAreas::class, ['oc' => $oc])->set('enEdicion', 'estado')->set('fecha', '2026-01-01')->call('guardar')->assertStatus(422);
});

test('un usuario sin permiso de editar no puede guardar los ok de areas', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_ok_legales' => null, 'fecha_pedido_documentacion' => null]);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    // Abre el modal en modo lectura («Ver»): ve las fechas, pero sin campos para cambiarlas ni botón de guardar.
    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertSeeHtml('wire:click="editarArea')
        ->assertDontSeeHtml('>Editar</button>')
        ->call('editarArea', 'legales')
        ->assertSet('open', true)
        ->assertSee('Proveedor → Producción')
        ->assertSee('Cerrar')
        ->assertDontSeeHtml('wire:model="fecha"')
        ->assertDontSeeHtml('wire:model="requiere"')
        ->assertDontSeeHtml('wire:click="guardar"')
        ->set('enEdicion', 'legales')
        ->set('fecha', '2026-05-05')
        ->call('guardar')
        ->assertForbidden();

    Livewire::test(OkAreas::class, ['oc' => $oc])->set('enEdicion', 'pedido')->set('fecha', '2026-05-05')->call('guardar')->assertForbidden();

    expect($oc->fresh()->fecha_ok_legales)->toBeNull()
        ->and($oc->fresh()->fecha_pedido_documentacion)->toBeNull();
});

test('una oc nueva necesita los cinco ok por defecto', function () {
    $oc = OrdenCompra::create(['tipo' => 'servicio']);

    // En memoria, recién armada, y también como quedó guardada en la base.
    expect($oc->requiere_ok_rrhh)->toBeTrue()
        ->and($oc->requiere_ok_legales)->toBeTrue();

    $guardada = $oc->fresh();

    expect([$guardada->requiere_ok_rrhh, $guardada->requiere_ok_seh, $guardada->requiere_ok_ma, $guardada->requiere_ok_tesoreria, $guardada->requiere_ok_legales])
        ->each->toBeTrue();
});

test('el modal de un area permite marcar que su ok no se necesita', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'requiere_ok_legales' => true, 'fecha_ok_legales' => null, 'requiere_ok_rrhh' => true]);
    $user = usuarioDeModales($area);

    $this->actingAs($user);

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'legales')
        ->assertSet('requiere', true)
        ->set('requiere', false)
        ->call('guardar')
        ->assertSet('open', false);

    expect($oc->fresh()->requiere_ok_legales)->toBeFalse()
        ->and($oc->fresh()->requiere_ok_rrhh)->toBeTrue()
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'requiere_ok_legales')->first()->only(['antes', 'despues', 'user_id']))
        ->toBe(['antes' => 'Sí', 'despues' => 'No', 'user_id' => $user->id]);
});

test('la tarjeta de ok de areas muestra no aplica solo cuando no se necesita y no tiene fecha', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'requiere_ok_tesoreria' => false, 'fecha_ok_tesoreria' => null,
        'requiere_ok_legales' => false, 'fecha_ok_legales' => '2026-05-05',
        'requiere_ok_rrhh' => true, 'fecha_ok_rrhh' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertSee('No aplica')                      // Tesorería: no se necesita y no tiene fecha
        ->assertSee('05/05/2026')                      // Legales: no se necesita, pero igual dio el OK
        ->assertSee('Pendiente');                     // RRHH: se necesita y falta
});

// --- Pólizas ----------------------------------------------------------------

test('el modal de poliza de adjudicacion guarda y convierte el si no', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'poliza_adjudicacion' => null, 'poliza_adjudicacion_numero' => null]);

    $this->actingAs(usuarioDeModales($area));

    $modal = Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('poliza_adjudicacion', '')
        ->set('poliza_adjudicacion', '1')
        ->set('poliza_adjudicacion_numero', '123456')
        ->set('poliza_adjudicacion_fecha', '2026-06-01')
        ->set('poliza_adjudicacion_devolucion_ok_proveedor', '2026-12-01')
        ->set('poliza_adjudicacion_observaciones', 'Falta el endoso')
        ->call('guardar')
        ->assertSet('open', false);

    $oc = $oc->fresh();

    expect($oc->poliza_adjudicacion)->toBeTrue()
        ->and($oc->poliza_adjudicacion_numero)->toBe('123456')
        ->and($oc->poliza_adjudicacion_devolucion_ok_proveedor->format('Y-m-d'))->toBe('2026-12-01')
        ->and($oc->poliza_adjudicacion_observaciones)->toBe('Falta el endoso');

    // "No" se guarda como falso y "Sin definir" como null (no son lo mismo).
    $modal->call('editar')->set('poliza_adjudicacion', '0')->call('guardar');
    expect($oc->fresh()->poliza_adjudicacion)->toBeFalse();

    $modal->call('editar')->set('poliza_adjudicacion', '')->call('guardar');
    expect($oc->fresh()->poliza_adjudicacion)->toBeNull();
});

test('el modal de poliza de reparo guarda y deja el cambio en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'poliza_reparo' => false,
        'poliza_reparo_numero' => null,
        'poliza_reparo_fecha' => null,
        'poliza_reparo_devolucion_ok_proveedor' => null,
        'poliza_reparo_observaciones' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(PolizaReparo::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('poliza_reparo', '0')
        ->set('poliza_reparo', '1')
        ->set('poliza_reparo_numero', '7654321')
        ->set('poliza_reparo_fecha', '2026-03-06')
        ->set('poliza_reparo_devolucion_ok_proveedor', '2027-03-10')
        ->call('guardar')
        ->assertSet('open', false);

    $oc = $oc->fresh();

    expect($oc->poliza_reparo)->toBeTrue()
        ->and($oc->poliza_reparo_numero)->toBe('7654321')
        ->and($oc->poliza_reparo_devolucion_ok_proveedor->format('Y-m-d'))->toBe('2027-03-10')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'poliza_reparo')->first()->only(['antes', 'despues']))
        ->toBe(['antes' => 'No', 'despues' => 'Sí']);
});

test('la tarjeta de la poliza de reparo calcula cuando hay que devolverla y avisa si falta poco', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'poliza_reparo' => true,
        'poliza_reparo_devolucion_ok_proveedor' => null,
        'fecha_fin_real_obra' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    // Sin fin real de obra todavía no hay fecha.
    Livewire::test(PolizaReparo::class, ['oc' => $oc])
        ->assertSee('Se calcula al cargar el fin real de la obra')
        ->assertDontSee('Faltan');

    // Se devuelve un año después del fin real: si la obra terminó hace un año menos 2 días, faltan 2 días (rojo).
    $oc->update(['fecha_fin_real_obra' => now()->subYear()->addDays(2)]);

    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->assertSee(now()->addDays(2)->format('d/m/Y'))
        ->assertSee('Faltan 2 días')
        ->assertSeeHtml('bg-red-100 text-red-800');

    // A 10 días, amarillo; a 60, sin color.
    $oc->update(['fecha_fin_real_obra' => now()->subYear()->addDays(10)]);
    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])->assertSee('Faltan 10 días')->assertSeeHtml('bg-yellow-100 text-yellow-800');

    $oc->update(['fecha_fin_real_obra' => now()->subYear()->addDays(60)]);
    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->assertSee('Faltan 60 días')
        ->assertDontSeeHtml('bg-yellow-100 text-yellow-800')
        ->assertDontSeeHtml('bg-red-100 text-red-800');

    // Con la devolución confirmada deja de avisar aunque la fecha ya haya pasado.
    $oc->update(['fecha_fin_real_obra' => now()->subYear()->subDays(5), 'poliza_reparo_devolucion_ok_proveedor' => now()->subDay()]);
    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->assertDontSee('Venció hace')
        ->assertDontSeeHtml('bg-red-100 text-red-800');
});

test('un usuario sin permiso de editar no puede guardar las polizas', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'poliza_adjudicacion' => null, 'poliza_reparo' => null]);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc])->set('poliza_adjudicacion', '1')->call('guardar')->assertForbidden();
    Livewire::test(PolizaReparo::class, ['oc' => $oc])->set('poliza_reparo', '1')->call('guardar')->assertForbidden();

    $oc = $oc->fresh();

    expect($oc->poliza_adjudicacion)->toBeNull()
        ->and($oc->poliza_reparo)->toBeNull();
});

test('el micromodal de anticipo guarda el si no y la fecha de pago', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'anticipo_financiero' => false, 'anticipo_fecha_pago' => null]);

    $this->actingAs(usuarioDeModales($area));

    // Lleva anticipo y todavía no se pagó: la fecha queda vacía.
    Livewire::test(AnticipoFinanciero::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('anticipo_financiero', '0')
        ->set('anticipo_financiero', '1')
        ->call('guardar')
        ->assertSet('open', false);

    expect($oc->fresh()->anticipo_financiero)->toBeTrue()
        ->and($oc->fresh()->anticipo_fecha_pago)->toBeNull();

    // Se paga.
    Livewire::test(AnticipoFinanciero::class, ['oc' => $oc->fresh()])
        ->call('editar')
        ->set('anticipo_fecha_pago', '2026-10-05')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($oc->fresh()->anticipo_fecha_pago->format('Y-m-d'))->toBe('2026-10-05');

    // Un valor que no es sí ni no se rechaza y no pisa lo guardado.
    Livewire::test(AnticipoFinanciero::class, ['oc' => $oc->fresh()])
        ->call('editar')
        ->set('anticipo_financiero', 'tal-vez')
        ->call('guardar')
        ->assertHasErrors(['anticipo_financiero']);

    expect($oc->fresh()->anticipo_financiero)->toBeTrue();

    // Al pasar a «No» la fecha de pago se limpia.
    Livewire::test(AnticipoFinanciero::class, ['oc' => $oc->fresh()])
        ->call('editar')
        ->set('anticipo_financiero', '0')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($oc->fresh()->anticipo_financiero)->toBeFalse()
        ->and($oc->fresh()->anticipo_fecha_pago)->toBeNull();
});

test('un usuario sin permiso de editar no puede guardar el anticipo', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'anticipo_financiero' => false, 'anticipo_fecha_pago' => null]);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    Livewire::test(AnticipoFinanciero::class, ['oc' => $oc])->set('anticipo_financiero', '1')->call('guardar')->assertForbidden();

    expect($oc->fresh()->anticipo_financiero)->toBeFalse();
});

test('los dias de traslado se calculan entre el retiro y la entrega en central', function () {
    $oc = OrdenCompra::factory()->material()->make(['fecha_retiro' => '2026-10-01', 'fecha_entrega_central' => '2026-10-08']);

    expect($oc->diasDeTraslado())->toBe(7)
        ->and($oc->fill(['fecha_entrega_central' => null])->diasDeTraslado())->toBeNull()
        ->and($oc->fill(['fecha_retiro' => null, 'fecha_entrega_central' => '2026-10-08'])->diasDeTraslado())->toBeNull();
});

// --- Entrega (materiales) ---------------------------------------------------

test('el modal de entrega guarda y deja el cambio en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_entrega' => '2026-11-01', 'estado_seguimiento' => 'pendiente_fecha',
        'lugar_retiro' => null, 'peso_dimensiones' => null, 'traslado_baesa' => null, 'fecha_retiro' => null, 'fecha_entrega_central' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('open', true)
        ->assertSet('fecha_entrega', '2026-11-01')
        ->assertSet('estado_seguimiento', 'pendiente_fecha')
        ->set('fecha_entrega', '2026-11-20')
        ->set('estado_seguimiento', 'pendiente_entrega_central')
        ->set('lugar_retiro', 'Rosario')
        ->set('peso_dimensiones', '350 kg, 2 pallets')
        ->set('traslado_baesa', 'transportista')
        ->set('fecha_retiro', '2026-11-18')
        ->set('fecha_entrega_central', '2026-11-21')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('open', false)
        ->assertDispatched('oc-actualizada')
        ->assertSee('Días de traslado')
        ->assertSee('3 días');

    $oc = $oc->fresh();

    expect($oc->fecha_entrega->format('Y-m-d'))->toBe('2026-11-20')
        ->and($oc->estado_seguimiento)->toBe('pendiente_entrega_central')
        ->and($oc->lugar_retiro)->toBe('Rosario')
        ->and($oc->peso_dimensiones)->toBe('350 kg, 2 pallets')
        ->and($oc->traslado_baesa)->toBe('transportista')
        ->and($oc->diasDeTraslado())->toBe(3);

    // El historial muestra los nombres, no las claves.
    $cambios = OrdenCompraHistorial::where('orden_compra_id', $oc->id)->get()->keyBy('columna');

    expect($cambios)->toHaveCount(7)
        ->and($cambios['estado_seguimiento']->antes)->toBe('Pendiente fecha')
        ->and($cambios['estado_seguimiento']->despues)->toBe('Pendiente entrega Central')
        ->and($cambios['traslado_baesa']->despues)->toBe('Transportista')
        ->and($cambios['fecha_entrega']->despues)->toBe('20/11/2026');
});

test('el modal de entrega guarda el horario y el contacto de envio aunque entregue el proveedor', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'proveedor',
        'horario_entrega' => null, 'contacto_envio_telefono' => null, 'contacto_envio_email' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->set('horario_entrega', 'Lunes a viernes de 9 a 17')
        ->set('contacto_envio_telefono', '011-4444-5555')
        ->set('contacto_envio_email', 'distribucion@transporte.com')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Lunes a viernes de 9 a 17')
        ->assertSee('011-4444-5555')
        ->assertSee('distribucion@transporte.com');

    $oc = $oc->fresh();

    expect($oc->horario_entrega)->toBe('Lunes a viernes de 9 a 17')
        ->and($oc->contacto_envio_telefono)->toBe('011-4444-5555')
        ->and($oc->contacto_envio_email)->toBe('distribucion@transporte.com');

    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'contacto_envio_telefono')->first()->despues)
        ->toBe('011-4444-5555');
});

test('el modal de entrega rechaza un estado o un traslado que no existe', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'estado_seguimiento' => 'pendiente_fecha', 'traslado_baesa' => null]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->set('estado_seguimiento', 'archivada')
        ->set('traslado_baesa', 'en-burro')
        ->set('fecha_entrega', 'no-es-fecha')
        ->call('guardar')
        ->assertHasErrors(['estado_seguimiento', 'traslado_baesa', 'fecha_entrega']);

    expect($oc->fresh()->estado_seguimiento)->toBe('pendiente_fecha')
        ->and($oc->fresh()->traslado_baesa)->toBeNull();
});

test('el modal de entrega no toca los datos de baesa si entrega el proveedor', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'proveedor',
        'traslado_baesa' => 'propio', 'fecha_retiro' => '2026-09-01', 'fecha_entrega_central' => '2026-09-03',
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->assertDontSee('Traslado a cargo de BAESA')
        ->call('editar')
        ->set('lugar_retiro', 'Bahía Blanca')
        ->set('traslado_baesa', 'transportista')
        ->set('fecha_retiro', '')
        ->call('guardar')
        ->assertHasNoErrors();

    $oc = $oc->fresh();

    expect($oc->lugar_retiro)->toBe('Bahía Blanca')
        ->and($oc->traslado_baesa)->toBe('propio')
        ->and($oc->fecha_retiro->format('Y-m-d'))->toBe('2026-09-01');
});

test('el modal de entrega cambia quien entrega y recien ahi guarda los datos de baesa', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'proveedor', 'traslado_baesa' => null, 'fecha_retiro' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('entrega_a_cargo_de', 'proveedor')
        ->assertDontSee('Fecha de retiro')
        ->set('entrega_a_cargo_de', 'baesa')
        ->assertSee('Fecha de retiro')
        ->set('traslado_baesa', 'propio')
        ->set('fecha_retiro', '2026-11-02')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Traslado a cargo de BAESA');

    $oc = $oc->fresh();

    expect($oc->entrega_a_cargo_de)->toBe('baesa')
        ->and($oc->traslado_baesa)->toBe('propio')
        ->and($oc->fecha_retiro->format('Y-m-d'))->toBe('2026-11-02');

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->set('entrega_a_cargo_de', 'cualquiera')
        ->call('guardar')
        ->assertHasErrors(['entrega_a_cargo_de']);

    expect($oc->fresh()->entrega_a_cargo_de)->toBe('baesa');
});

test('un usuario sin permiso de editar o de otra area no puede guardar la entrega', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'estado_seguimiento' => 'pendiente_fecha']);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    Livewire::test(Entrega::class, ['oc' => $oc])->set('estado_seguimiento', 'finalizada')->call('guardar')->assertForbidden();

    expect($oc->fresh()->estado_seguimiento)->toBe('pendiente_fecha');

    // Con permiso pero de otra área, ni siquiera se monta la tarjeta.
    $this->actingAs(usuarioDeModales(Area::factory()->create()));

    expect(fn () => Livewire::test(Entrega::class, ['oc' => $oc]))->toThrow(ModelNotFoundException::class);
});

// --- Composición del detalle -----------------------------------------------

test('el detalle de un servicio muestra todas las tarjetas y la oc suscripta en datos generales', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => '2026-07-21', 'fecha_inicio_obra' => '2026-08-02']);

    $this->actingAs(usuarioDeModales($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSeeInOrder(['Datos generales', 'OC suscripta', '21/07/2026', 'Inicio de obra', '02/08/2026'])
        ->assertSee('Documentación y OK de las áreas')
        ->assertSee('Póliza de garantía de adjudicación')
        ->assertSee('Póliza de garantía de fondo de reparo')
        ->assertDontSee('Anticipo financiero');
});

test('el detalle de un material solo muestra anticipo y no la tarjeta de fechas', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDeModales($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('OC suscripta')
        ->assertSee('Anticipo financiero')
        ->assertDontSee('Fin real de obra')
        ->assertDontSee('Documentación y OK de las áreas')
        ->assertDontSee('Póliza de garantía de fondo de reparo');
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

test('el modal de entrega guarda el nombre del transportista y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'traslado_baesa' => 'propio', 'transportista_nombre' => null,
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->assertDontSeeHtml('id="transportista_nombre"')
        ->set('traslado_baesa', 'transportista')
        ->assertSeeHtml('id="transportista_nombre"')
        ->set('transportista_nombre', 'Transportes Andreani')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Transportista · Transportes Andreani');

    expect($oc->fresh()->transportista_nombre)->toBe('Transportes Andreani')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'transportista_nombre')->first()->despues)
        ->toBe('Transportes Andreani');
});

test('el nombre del transportista se borra si el traslado deja de ser por transportista', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'traslado_baesa' => 'transportista', 'transportista_nombre' => 'Cruz del Sur',
    ]);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->assertSet('transportista_nombre', 'Cruz del Sur')
        ->set('traslado_baesa', 'propio')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($oc->fresh()->traslado_baesa)->toBe('propio')
        ->and($oc->fresh()->transportista_nombre)->toBeNull();
});
