<?php

namespace App\Http\Controllers\SeguimientoOC;

use App\Http\Controllers\Controller;
use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrdenCompraController extends Controller
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('permission:SeguimientoOC/OC/Ver', only: ['index', 'show']),
            new Middleware('permission:SeguimientoOC/OC/Crear', only: ['create', 'store']),
        ];
    }

    /**
     * Listado de órdenes de compra. La búsqueda y los filtros los resuelve el componente Livewire.
     */
    public function index(): View
    {
        return view('seguimientooc.ordenes-compra.index');
    }

    /**
     * Formulario de alta con los datos básicos. Cubierto por: un_usuario_sin_permiso_de_crear_no_puede_cargar_una_oc.
     */
    public function create(): View
    {
        $this->exigirArea();

        return view('seguimientooc.ordenes-compra.create', [
            'proveedores' => Proveedor::orderBy('razonsocial')->get(['id', 'razonsocial']),
            'sedes' => Sede::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Guarda la OC en el área del usuario que la carga. Ningún dato es obligatorio.
     * Cubierto por: una_oc_cargada_queda_en_el_area_del_usuario_con_sus_sedes.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->exigirArea();

        $datos = $request->validate([
            'numero_oc' => 'nullable|string|max:50',
            'tipo' => 'nullable|in:servicio,material',
            'proveedor_id' => ['nullable', 'integer', Rule::exists(Proveedor::class, 'id')],
            'entrega_a_cargo_de' => 'nullable|in:proveedor,baesa',
            'fecha_oc_suscripta' => 'nullable|date',
            'sedes' => 'nullable|array',
            'sedes.*' => ['integer', Rule::exists(Sede::class, 'id')],
        ]);

        $ordenCompra = OrdenCompra::create([
            ...collect($datos)->except('sedes')->all(),
            'area_id' => $request->user()->area_id,
            'user_id' => $request->user()->id,
        ]);

        $ordenCompra->asignarSedes($datos['sedes'] ?? []);

        return redirect()->route('seguimientooc.ordenes-compra.index')->with('info', 'Orden de compra cargada');
    }

    /**
     * Detalle completo de una OC. Se busca entre las visibles para el usuario: la de otra área da 404.
     * Cubierto por: un_usuario_no_puede_ver_el_detalle_de_una_oc_de_otra_area.
     */
    public function show(Request $request, int $ordenCompra): View
    {
        $ordenCompra = OrdenCompra::visiblesPara($request->user())->findOrFail($ordenCompra);

        return view('seguimientooc.ordenes-compra.show', [
            'oc' => $ordenCompra,
            'sedes' => $ordenCompra->sedes(),
        ]);
    }

    /**
     * Sin área la OC quedaría invisible para quien la carga (la visibilidad se basa en el área).
     */
    private function exigirArea(): void
    {
        abort_unless(auth()->user()->area_id, 403, 'Tu usuario no tiene un área asignada, por lo que no podés cargar OC.');
    }
}
