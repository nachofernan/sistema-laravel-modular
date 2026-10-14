<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Index;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Sede;
use Illuminate\Database\Eloquent\Builder;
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

    /** Rango (aaaa-mm-dd) sobre la fecha que dispara el semáforo: inicio de obra en servicios, fecha de entrega en materiales. */
    public $desde = '';

    public $hasta = '';

    /** Id de la sede (central) por la que se filtra. */
    public $sede = '';

    /** Solo materiales: clave de OrdenCompra::ESTADOS_SEGUIMIENTO. */
    public $estadoSeguimiento = '';

    private const FILTROS = ['desde', 'hasta', 'sede', 'estadoSeguimiento'];

    protected $queryString = [
        'search' => ['except' => ''],
        'estado' => ['except' => 'activa'],
        'desde' => ['except' => ''],
        'hasta' => ['except' => ''],
        'sede' => ['except' => ''],
        'estadoSeguimiento' => ['except' => ''],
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

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, self::FILTROS, true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(self::FILTROS);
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
            ->tap(fn ($query) => $this->aplicarFiltros($query, $esServicio))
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
            'duplicados' => OrdenCompra::numerosDuplicados(auth()->user(), $ordenes->pluck('numero_oc')),
            'esServicio' => $esServicio,
            'sedesParaFiltrar' => Sede::orderBy('nombre')->get(),
            'hayFiltros' => collect(self::FILTROS)->contains(fn (string $filtro) => filled($this->$filtro)),
            'total' => $this->totalDelTipo($esServicio),
            'resumen' => $this->estado !== 'archivada' ? $this->resumenDeAlertas($esServicio) : null,
        ]);
    }

    /**
     * Aplica los filtros del panel. Los valores pueden llegar por la URL, así que lo que no es válido se ignora: una fecha
     * mal escrita, una sede que no es un número o un estado que no existe.
     * Cubierto por: el_rango_de_fechas_filtra_por_inicio_de_obra_en_servicios_y_por_fecha_de_entrega_en_materiales y
     * los_filtros_ignoran_valores_invalidos_que_llegan_por_la_url.
     */
    private function aplicarFiltros(Builder $query, bool $esServicio): void
    {
        $columnaDeFecha = $esServicio ? 'fecha_inicio_obra' : 'fecha_entrega';

        if ($desde = $this->fechaValida($this->desde)) {
            $query->whereDate($columnaDeFecha, '>=', $desde);
        }

        if ($hasta = $this->fechaValida($this->hasta)) {
            $query->whereDate($columnaDeFecha, '<=', $hasta);
        }

        if (ctype_digit((string) $this->sede)) {
            // La pivote orden_compra_sede vive en la base del módulo: no es un cruce entre bases.
            $query->whereHas('ordenCompraSedes', fn ($q) => $q->where('sede_id', (int) $this->sede));
        }

        if (! $esServicio && is_string($this->estadoSeguimiento) && isset(OrdenCompra::ESTADOS_SEGUIMIENTO[$this->estadoSeguimiento])) {
            $query->where('estado_seguimiento', $this->estadoSeguimiento);
        }

    }

    /** La fecha si viene como aaaa-mm-dd y existe; si no, null. */
    private function fechaValida(mixed $valor): ?string
    {
        if (! is_string($valor) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $partes)) {
            return null;
        }

        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]) ? $valor : null;
    }

    /**
     * Cuántas OC del tipo que se está viendo hay para el estado elegido (todas las del usuario, sin contar la búsqueda ni
     * los filtros). De ahí sale el contador «sin alerta».
     */
    private function totalDelTipo(bool $esServicio): int
    {
        return OrdenCompra::query()
            ->visiblesPara(auth()->user())
            ->where('tipo', $esServicio ? 'servicio' : 'material')
            ->where('estado', $this->estado === 'archivada' ? 'archivada' : 'activa')
            ->count();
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
