<?php

namespace App\Http\Controllers\SeguimientoOC;

use App\Exports\SeguimientoOC\MaterialesExport;
use App\Exports\SeguimientoOC\ServiciosExport;
use App\Exports\SeguimientoOC\TrasladosExport;
use App\Http\Controllers\Controller;
use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Sede;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrdenCompraController extends Controller
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('permission:SeguimientoOC/OC/Ver', only: ['index', 'show', 'archivo', 'okArchivo', 'adjunto', 'exportarMateriales', 'exportarServicios', 'exportarTraslados']),
            new Middleware('permission:SeguimientoOC/OC/Crear', only: ['create', 'store']),
            new Middleware('permission:SeguimientoOC/OC/Editar', only: ['edit', 'update', 'archivar', 'reactivar']),
        ];
    }

    /**
     * Listado de órdenes de compra de un tipo (servicio o material; lo fija la ruta). La búsqueda y los filtros los
     * resuelve el componente Livewire. Cubierto por: cada_listado_muestra_solo_las_oc_de_su_tipo.
     */
    public function index(Request $request, string $tipo): View
    {
        // Años con OC de este tipo para el modal de «Exportar reporte» (siempre se ofrece el año en curso).
        $anios = OrdenCompra::visiblesPara($request->user())
            ->where('tipo', $tipo)
            ->whereNotNull('fecha_oc_suscripta')
            ->selectRaw('YEAR(fecha_oc_suscripta) as anio')
            ->pluck('anio')
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        // Los traslados se acotan por fecha de retiro, así que su selector de año sale de esa fecha.
        $aniosTraslados = $tipo === 'material'
            ? OrdenCompra::visiblesPara($request->user())
                ->where('entrega_a_cargo_de', 'baesa')
                ->whereNotNull('fecha_retiro')
                ->selectRaw('YEAR(fecha_retiro) as anio')
                ->pluck('anio')
                ->push(now()->year)
                ->unique()
                ->sortDesc()
                ->values()
            : collect();

        return view('seguimientooc.ordenes-compra.index', ['tipo' => $tipo, 'anios' => $anios, 'aniosTraslados' => $aniosTraslados]);
    }

    /**
     * Descarga el reporte Excel de materiales según el período elegido en el modal (sobre la fecha de suscripción).
     * Solo incluye OC visibles para el usuario. Cubierto por: ExportMaterialesTest.
     */
    public function exportarMateriales(Request $request): BinaryFileResponse
    {
        [$desde, $hasta] = $this->periodoDelModal($request);

        return Excel::download(
            new MaterialesExport($request->user(), $desde, $hasta),
            'seguimiento-oc-materiales-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Descarga el reporte Excel de servicios (gestión de ingreso a planta) según el período elegido en el modal.
     * Solo incluye OC visibles para el usuario. Cubierto por: ExportServiciosTest.
     */
    public function exportarServicios(Request $request): BinaryFileResponse
    {
        [$desde, $hasta] = $this->periodoDelModal($request);

        return Excel::download(
            new ServiciosExport($request->user(), $desde, $hasta),
            'seguimiento-oc-servicios-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Descarga el reporte Excel de traslados: OC con entrega a cargo de BAESA y fecha de retiro, acotadas por esa fecha.
     * Solo incluye OC visibles para el usuario. Cubierto por: ExportTrasladosTest.
     */
    public function exportarTraslados(Request $request): BinaryFileResponse
    {
        [$desde, $hasta] = $this->periodoDelModal($request);

        return Excel::download(
            new TrasladosExport($request->user(), $desde, $hasta),
            'seguimiento-oc-traslados-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Valida el período del modal de exportación y lo traduce a [desde, hasta] (null = sin tope).
     */
    private function periodoDelModal(Request $request): array
    {
        $datos = $request->validate([
            'periodo' => 'required|in:3m,6m,1a,anio,todo',
            'anio' => 'required_if:periodo,anio|nullable|integer|min:2000|max:'.now()->year,
        ]);

        return match ($datos['periodo']) {
            '3m' => [now()->subMonths(3)->startOfDay(), null],
            '6m' => [now()->subMonths(6)->startOfDay(), null],
            '1a' => [now()->subYear()->startOfDay(), null],
            'anio' => [Carbon::create($datos['anio'])->startOfYear(), Carbon::create($datos['anio'])->endOfYear()],
            'todo' => [null, null],
        };
    }

    /**
     * Formulario de alta con los datos básicos. Si llega ?tipo= (desde el listado de ese tipo) ya viene elegido y
     * «Volver al Listado» vuelve ahí. Cubierto por: un_usuario_sin_permiso_de_crear_no_puede_cargar_una_oc.
     */
    public function create(Request $request): View
    {
        $this->exigirArea();

        $tipo = in_array($request->query('tipo'), ['servicio', 'material'], true) ? $request->query('tipo') : null;
        $this->marcarTipoEnElSidebar($request, $tipo);

        return view('seguimientooc.ordenes-compra.create', [
            'tipoInicial' => $tipo,
            ...$this->opcionesDelFormulario(),
        ]);
    }

    /**
     * Guarda la OC en el área del usuario que la carga. Ningún dato es obligatorio.
     * Cubierto por: una_oc_cargada_queda_en_el_area_del_usuario_con_sus_sedes.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->exigirArea();

        $datos = $request->validate($this->reglasDeLaFicha());

        $ordenCompra = OrdenCompra::create([
            ...collect($datos)->except('sedes')->all(),
            'area_id' => $request->user()->area_id,
            'user_id' => $request->user()->id,
        ]);

        $ordenCompra->asignarSedes($datos['sedes'] ?? []);

        return redirect($ordenCompra->rutaDelListado())->with('info', 'Orden de compra cargada');
    }

    /**
     * Detalle completo de una OC. Se busca entre las visibles para el usuario: la de otra área da 404.
     * Cubierto por: un_usuario_no_puede_ver_el_detalle_de_una_oc_de_otra_area.
     */
    public function show(Request $request, int $ordenCompra): View
    {
        $ordenCompra = $this->buscarVisible($request, $ordenCompra);
        $this->marcarTipoEnElSidebar($request, $ordenCompra->tipo);

        return view('seguimientooc.ordenes-compra.show', [
            'oc' => $ordenCompra,
            'sedes' => $ordenCompra->sedes(),
        ]);
    }

    /**
     * Muestra el PDF de la OC en el navegador. Pasa por acá (y no por la URL del disco) para chequear permiso y área:
     * la OC de otra área, o una sin PDF, da 404. Cubierto por: el_pdf_se_ve_solo_si_la_oc_es_del_area_del_usuario.
     */
    public function archivo(Request $request, int $ordenCompra): BinaryFileResponse
    {
        $archivo = $this->buscarVisible($request, $ordenCompra)->archivo();

        abort_if($archivo === null, 404);

        return response()->file($archivo->getPath(), ['Content-Type' => 'application/pdf'])
            ->setContentDisposition('inline', $archivo->file_name);
    }

    /**
     * Muestra el PDF adjunto al OK de un área, con el mismo control de área que el PDF de la OC.
     * Cubierto por: el_pdf_de_un_ok_se_ve_solo_si_la_oc_es_del_area_del_usuario.
     */
    public function okArchivo(Request $request, int $ordenCompra, string $area): BinaryFileResponse
    {
        $archivo = $this->buscarVisible($request, $ordenCompra)->okArchivo($area);

        abort_if($archivo === null, 404);

        return response()->file($archivo->getPath(), ['Content-Type' => 'application/pdf'])
            ->setContentDisposition('inline', $archivo->file_name);
    }

    /**
     * Muestra uno de los otros PDF de la OC (OrdenCompra::ADJUNTOS: el pedido de documentación o el correo de devolución de la
     * póliza de reparo), con el mismo control de área que el PDF de la OC. La ruta solo deja pasar esas colecciones.
     * Cubierto por: los_adjuntos_se_ven_solo_si_la_oc_es_del_area_del_usuario.
     */
    public function adjunto(Request $request, int $ordenCompra, string $coleccion): BinaryFileResponse
    {
        $archivo = $this->buscarVisible($request, $ordenCompra)->adjunto($coleccion);

        abort_if($archivo === null, 404);

        return response()->file($archivo->getPath(), ['Content-Type' => 'application/pdf'])
            ->setContentDisposition('inline', $archivo->file_name);
    }

    /**
     * Formulario de edición de la ficha principal. La OC de otra área da 404.
     * Cubierto por: un_usuario_no_puede_editar_una_oc_de_otra_area.
     */
    public function edit(Request $request, int $ordenCompra): View
    {
        $ordenCompra = $this->buscarVisible($request, $ordenCompra)->load('ordenCompraSedes');
        $this->marcarTipoEnElSidebar($request, $ordenCompra->tipo);

        return view('seguimientooc.ordenes-compra.edit', [
            'oc' => $ordenCompra,
            ...$this->opcionesDelFormulario(),
        ]);
    }

    /**
     * Actualiza la ficha principal. No cambia el área ni quién la cargó.
     * Cubierto por: editar_la_ficha_actualiza_los_datos_y_las_sedes_sin_cambiar_el_area.
     */
    public function update(Request $request, int $ordenCompra): RedirectResponse
    {
        $ordenCompra = $this->buscarVisible($request, $ordenCompra);

        $datos = $request->validate($this->reglasDeLaFicha());

        $ordenCompra->update(collect($datos)->except('sedes')->all());
        $ordenCompra->asignarSedes($datos['sedes'] ?? []);

        return redirect()->route('seguimientooc.ordenes-compra.show', $ordenCompra->id)->with('info', 'Orden de compra actualizada');
    }

    /**
     * Archiva la OC (sale del listado de activas). La de otra área da 404.
     * Cubierto por: archivar_y_reactivar_una_oc_queda_en_el_historial.
     */
    public function archivar(Request $request, int $ordenCompra): RedirectResponse
    {
        $this->buscarVisible($request, $ordenCompra)->archivar();

        return redirect()->route('seguimientooc.ordenes-compra.show', $ordenCompra)->with('info', 'Orden de compra archivada');
    }

    /**
     * Vuelve a activar una OC archivada. La de otra área da 404.
     * Cubierto por: archivar_y_reactivar_una_oc_queda_en_el_historial.
     */
    public function reactivar(Request $request, int $ordenCompra): RedirectResponse
    {
        $this->buscarVisible($request, $ordenCompra)->reactivar();

        return redirect()->route('seguimientooc.ordenes-compra.show', $ordenCompra)->with('info', 'Orden de compra reactivada');
    }

    /**
     * Reglas de los datos de la ficha principal (las comparten alta y edición). Nada es obligatorio.
     */
    private function reglasDeLaFicha(): array
    {
        return [
            'numero_oc' => 'nullable|string|max:50',
            'legajo_electronico' => 'nullable|string|max:50',
            'importe' => 'nullable|integer|min:0',
            // El tipo es lo único obligatorio: el listado se separa por tipo y una OC sin tipo no aparecería en ninguna pestaña.
            'tipo' => 'required|in:servicio,material',
            'proveedor_id' => ['nullable', 'integer', Rule::exists(Proveedor::class, 'id')],
            'proveedor_contacto_email' => 'nullable|email|max:255',
            'entrega_a_cargo_de' => 'nullable|in:proveedor,baesa',
            'fecha_oc_suscripta' => 'nullable|date',
            'observaciones' => 'nullable|string|max:2000',
            'sedes' => 'nullable|array',
            'sedes.*' => ['integer', Rule::exists(Sede::class, 'id')],
        ];
    }

    /**
     * Las sedes para elegir. El proveedor no va acá: lo busca el componente BuscadorProveedor.
     */
    private function opcionesDelFormulario(): array
    {
        return [
            'sedes' => Sede::orderBy('nombre')->get(),
        ];
    }

    /**
     * Deja anotado en el request de qué tipo es la OC que se está viendo, para que el sidebar marque Servicios o Materiales
     * fuera de los listados (lo lee el active_when de config/sidebar.php).
     */
    private function marcarTipoEnElSidebar(Request $request, ?string $tipo): void
    {
        $request->attributes->set('seguimientooc_tipo', $tipo);
    }

    /**
     * La OC pedida solo si el usuario la puede ver (su área o subáreas); si no, 404.
     */
    private function buscarVisible(Request $request, int $id): OrdenCompra
    {
        return OrdenCompra::visiblesPara($request->user())->findOrFail($id);
    }

    /**
     * Sin área la OC quedaría invisible para quien la carga (la visibilidad se basa en el área).
     */
    private function exigirArea(): void
    {
        abort_unless(auth()->user()->area_id, 403, 'Tu usuario no tiene un área asignada, por lo que no podés cargar OC.');
    }
}
