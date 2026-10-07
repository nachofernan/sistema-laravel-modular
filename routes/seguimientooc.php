<?php

use App\Http\Controllers\SeguimientoOC\OrdenCompraController;
use Illuminate\Support\Facades\Route;

Route::prefix('seguimientooc')->group(function () {
    Route::get('/', function () {
        return redirect()->route('seguimientooc.ordenes-compra.index');
    })->name('seguimientooc');
});

Route::prefix('seguimientooc')->name('seguimientooc.')->group(function () {

    Route::group(['middleware' => ['role:SeguimientoOC/Acceso', 'PasswordExpiryCheck']], function () {

        Route::resource('ordenes-compra', OrdenCompraController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
            ->parameters(['ordenes-compra' => 'ordenCompra'])
            ->names('ordenes-compra');

        Route::get('ordenes-compra/{ordenCompra}/archivo', [OrdenCompraController::class, 'archivo'])->name('ordenes-compra.archivo');
        Route::post('ordenes-compra/{ordenCompra}/archivar', [OrdenCompraController::class, 'archivar'])->name('ordenes-compra.archivar');
        Route::post('ordenes-compra/{ordenCompra}/reactivar', [OrdenCompraController::class, 'reactivar'])->name('ordenes-compra.reactivar');

    });

});
