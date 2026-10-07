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

        Route::get('ordenes-compra', [OrdenCompraController::class, 'index'])->name('ordenes-compra.index');

    });

});
