<?php

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraSede;
use App\Models\Usuarios\Sede;

test('el modelo usa la conexión seguimientooc', function () {
    expect((new OrdenCompra)->getConnectionName())->toBe('seguimientooc');
});

test('puede crear una OC sin ningún dato', function () {
    $oc = OrdenCompra::create([]);

    expect($oc->id)->not->toBeNull()
        ->and($oc->numero_oc)->toBeNull();
});

test('el número de OC puede repetirse', function () {
    OrdenCompra::factory()->create(['numero_oc' => '4900000817']);
    $repetida = OrdenCompra::factory()->create(['numero_oc' => '4900000817']);

    expect(OrdenCompra::where('numero_oc', '4900000817')->count())->toBe(2)
        ->and($repetida->id)->not->toBeNull();
});

test('las fechas y las pólizas se castean', function () {
    $oc = OrdenCompra::factory()->create([
        'fecha_ok_rrhh' => '2026-03-03',
        'poliza_reparo' => 1,
    ])->fresh();

    expect($oc->fecha_ok_rrhh->format('d/m/Y'))->toBe('03/03/2026')
        ->and($oc->poliza_reparo)->toBeTrue();
});

test('la OC se relaciona con su proveedor de otra base', function () {
    $proveedor = Proveedor::factory()->create();
    $oc = OrdenCompra::factory()->create(['proveedor_id' => $proveedor->id]);

    expect($oc->proveedor->id)->toBe($proveedor->id);
});

test('la oc guarda y devuelve sus sedes', function () {
    $sedes = Sede::factory()->count(2)->create();
    $oc = OrdenCompra::factory()->create();

    $oc->asignarSedes($sedes->pluck('id')->all());

    expect($oc->sedes()->pluck('id')->sort()->values()->all())->toBe($sedes->pluck('id')->sort()->values()->all());

    $oc->asignarSedes([$sedes->first()->id, $sedes->first()->id]);

    expect($oc->sedes())->toHaveCount(1);
});

test('borrar una oc borra sus sedes asignadas', function () {
    $sede = Sede::factory()->create();
    $oc = OrdenCompra::factory()->create();
    $oc->asignarSedes([$sede->id]);

    $oc->delete();

    expect(OrdenCompraSede::where('orden_compra_id', $oc->id)->count())->toBe(0);
});
