<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Index;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Sede;
use Livewire\Component;
use Livewire\WithPagination;

class Search extends Component
{
    use WithPagination;

    public $search = '';

    public $tipo_filter = '';

    /** Por defecto solo se ven las activas; las archivadas se piden a propósito. */
    public $estado = 'activa';

    protected $queryString = [
        'search' => ['except' => ''],
        'tipo_filter' => ['except' => ''],
        'estado' => ['except' => 'activa'],
    ];

    public function mount()
    {
        $this->authorize('SeguimientoOC/OC/Ver');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTipoFilter()
    {
        $this->resetPage();
    }

    public function updatingEstado()
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('SeguimientoOC/OC/Ver');

        $ordenes = OrdenCompra::query()
            ->visiblesPara(auth()->user())
            ->when($this->search, function ($query) {
                // El proveedor vive en otra base: se buscan sus ids aparte, sin join.
                $proveedorIds = Proveedor::where('razonsocial', 'like', '%'.$this->search.'%')
                    ->orWhere('fantasia', 'like', '%'.$this->search.'%')
                    ->pluck('id');

                $query->where(function ($q) use ($proveedorIds) {
                    $q->where('numero_oc', 'like', '%'.$this->search.'%')
                        ->orWhere('legajo_electronico', 'like', '%'.$this->search.'%')
                        ->orWhereIn('proveedor_id', $proveedorIds);
                });
            })
            ->when($this->tipo_filter, fn ($query) => $query->where('tipo', $this->tipo_filter))
            ->where('estado', $this->estado === 'archivada' ? 'archivada' : 'activa')
            ->with('ordenCompraSedes')
            ->orderByDesc('fecha_oc_suscripta')
            ->orderByDesc('id')
            ->paginate(15);

        // Una consulta por tabla externa para toda la página (evita una consulta por fila).
        $proveedores = Proveedor::whereIn('id', $ordenes->pluck('proveedor_id')->filter())->get()->keyBy('id');
        $sedes = Sede::whereIn('id', $ordenes->pluck('ordenCompraSedes')->flatten()->pluck('sede_id'))->get()->keyBy('id');

        return view('livewire.seguimientooc.ordenes-compra.index.search', compact('ordenes', 'proveedores', 'sedes'));
    }
}
