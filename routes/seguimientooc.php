<?php

use App\Http\Controllers\SeguimientoOC\OrdenCompraController;
use Illuminate\Support\Facades\Route;

Route::prefix('seguimientooc')->group(function () {
    Route::get('/', function () {
        return redirect()->route('seguimientooc.servicios.index');
    })->name('seguimientooc');
});

Route::prefix('seguimientooc')->name('seguimientooc.')->group(function () {

    Route::group(['middleware' => ['role:SeguimientoOC/Acceso', 'PasswordExpiryCheck']], function () {

        // El listado es uno por tipo (nunca se ven juntos): el tipo sale de la ruta, no de un filtro.
        Route::get('servicios', [OrdenCompraController::class, 'index'])->defaults('tipo', 'servicio')->name('servicios.index');
        Route::get('materiales', [OrdenCompraController::class, 'index'])->defaults('tipo', 'material')->name('materiales.index');

        Route::get('materiales/exportar', [OrdenCompraController::class, 'exportarMateriales'])->name('materiales.exportar');
        Route::get('servicios/exportar', [OrdenCompraController::class, 'exportarServicios'])->name('servicios.exportar');
        Route::get('materiales/exportar-traslados', [OrdenCompraController::class, 'exportarTraslados'])->name('materiales.exportar-traslados');

        Route::resource('ordenes-compra', OrdenCompraController::class)
            ->only(['create', 'store', 'show', 'edit', 'update'])
            ->parameters(['ordenes-compra' => 'ordenCompra'])
            ->names('ordenes-compra');

        Route::get('ordenes-compra/{ordenCompra}/archivo', [OrdenCompraController::class, 'archivo'])->name('ordenes-compra.archivo');
        Route::get('ordenes-compra/{ordenCompra}/ok/{area}', [OrdenCompraController::class, 'okArchivo'])
            ->whereIn('area', ['rrhh', 'seh', 'ma', 'tesoreria', 'legales'])
            ->name('ordenes-compra.ok-archivo');
        Route::get('ordenes-compra/{ordenCompra}/adjunto/{coleccion}', [OrdenCompraController::class, 'adjunto'])
            ->whereIn('coleccion', ['pedido_documentacion', 'poliza_reparo_devolucion', 'legales_proveedor_produccion', 'legales_produccion_legales'])
            ->name('ordenes-compra.adjunto');
        Route::get('ordenes-compra/{ordenCompra}/version/{media}', [OrdenCompraController::class, 'version'])
            ->whereNumber('media')
            ->name('ordenes-compra.version');
        Route::post('ordenes-compra/{ordenCompra}/archivar', [OrdenCompraController::class, 'archivar'])->name('ordenes-compra.archivar');
        Route::post('ordenes-compra/{ordenCompra}/reactivar', [OrdenCompraController::class, 'reactivar'])->name('ordenes-compra.reactivar');

    });

});
