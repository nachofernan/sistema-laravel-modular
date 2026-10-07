<?php

namespace App\Http\Controllers\SeguimientoOC;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class OrdenCompraController extends Controller
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('permission:SeguimientoOC/OC/Ver', only: ['index']),
        ];
    }

    /**
     * Listado de órdenes de compra. La búsqueda y los filtros los resuelve el componente Livewire.
     */
    public function index(): View
    {
        return view('seguimientooc.ordenes-compra.index');
    }
}
