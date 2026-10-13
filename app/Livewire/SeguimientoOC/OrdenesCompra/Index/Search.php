<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Index;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Sede;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * El listado de OC, que además es el panel: se ve un tipo por vez (servicios o materiales) y las OC con alerta salen
 * primero y con color (servicios: inicio de obra contra los OK; materiales: fecha de entrega). Por defecto solo las activas.
 */
class Search extends Component
{
    use WithPagination;

    public $search = '';

    /** 'servicio' o 'material': nunca se ven juntos. Lo fija la ruta (cada tipo tiene su pantalla), no se cambia desde el navegador. */
    #[Locked]
    public string $tipo = 'servicio';

    /** Por defecto solo se ven las activas; las archivadas se piden a propósito. */
    public $estado = 'activa';

    protected $queryString = [
        'search' => ['except' => ''],
        'estado' => ['except' => 'activa'],
    ];

    public function mount(string $tipo = 'servicio')
    {
        $this->authorize('SeguimientoOC/OC/Ver');

        $this->tipo = $tipo === 'material' ? 'material' : 'servicio';
    }

    public function updatingSearch()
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

        $esServicio = $this->tipo !== 'material';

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
            ->where('tipo', $esServicio ? 'servicio' : 'material')
            ->where('estado', $this->estado === 'archivada' ? 'archivada' : 'activa')
            ->with('ordenCompraSedes')
            ->when(
                $esServicio,
                fn ($query) => $query->ordenadasPorUrgencia(),
                fn ($query) => $query->ordenadasPorUrgenciaDeEntrega(),
            )
            ->paginate(15);

        // Una consulta por tabla externa para toda la página (evita una consulta por fila).
        $proveedores = Proveedor::whereIn('id', $ordenes->pluck('proveedor_id')->filter())->get()->keyBy('id');
        $sedes = Sede::whereIn('id', $ordenes->pluck('ordenCompraSedes')->flatten()->pluck('sede_id'))->get()->keyBy('id');

        return view('livewire.seguimientooc.ordenes-compra.index.search', [
            'ordenes' => $ordenes,
            'proveedores' => $proveedores,
            'sedes' => $sedes,
            'esServicio' => $esServicio,
            'conteos' => $this->conteoPorTipo(),
            'resumen' => $this->estado !== 'archivada' ? $this->resumenDeAlertas($esServicio) : null,
        ]);
    }

    /**
     * Cuántas OC hay en cada pestaña para el estado elegido (todas las del usuario, sin contar la búsqueda).
     */
    private function conteoPorTipo(): array
    {
        $porTipo = OrdenCompra::query()
            ->visiblesPara(auth()->user())
            ->where('estado', $this->estado === 'archivada' ? 'archivada' : 'activa')
            ->selectRaw('tipo, count(*) as cantidad')
            ->groupBy('tipo')
            ->pluck('cantidad', 'tipo');

        return ['servicio' => (int) ($porTipo['servicio'] ?? 0), 'material' => (int) ($porTipo['material'] ?? 0)];
    }

    /**
     * Cuántas OC activas del tipo que se está viendo están hoy en rojo y en amarillo (todas las del usuario, no solo la página).
     * Se traen solo las que por fecha podrían alertar y el nivel lo decide OrdenCompra::alerta().
     */
    private function resumenDeAlertas(bool $esServicio): array
    {
        $porNivel = OrdenCompra::query()
            ->visiblesPara(auth()->user())
            ->where('estado', 'activa')
            ->when(
                $esServicio,
                fn ($query) => $query->where('tipo', 'servicio')
                    ->whereNull('fecha_fin_real_obra')
                    ->whereDate('fecha_inicio_obra', '<=', now()->addDays(OrdenCompra::ALERTA_AMARILLO_DIAS)->toDateString()),
                fn ($query) => $query->where('tipo', 'material')
                    ->whereDate('fecha_entrega', '<=', now()->addDays(OrdenCompra::ALERTA_ENTREGA_AMARILLO_DIAS)->toDateString()),
            )
            ->get()
            ->countBy(fn (OrdenCompra $oc) => $oc->alerta());

        return ['rojo' => $porNivel['rojo'] ?? 0, 'amarillo' => $porNivel['amarillo'] ?? 0];
    }
}
