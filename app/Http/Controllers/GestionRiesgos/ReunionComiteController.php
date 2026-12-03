<?php

namespace App\Http\Controllers\GestionRiesgos;

use App\Http\Controllers\Controller;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use App\Services\GestionRiesgos\PendientesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reuniones del comité: ABM (D-061) y ficha hermana de Pendientes (D-070), con lo resuelto en
 * cada una separado en altas, cambios y bajas y, en la próxima, el orden del día (lo que espera
 * al comité en Pendientes). Acceso: ver ReunionComitePolicy (ver, todo el módulo; gestionar,
 * coordinación del comité y admin).
 */
class ReunionComiteController extends Controller
{
    public function index(Request $request, PendientesService $pendientes)
    {
        $this->authorize('viewAny', ReunionComite::class);

        $proxima = ReunionComite::proxima();

        $reuniones = ReunionComite::with(['actualizaciones' => fn ($q) => $q->with(['registrosComite', 'aprobacionOriginal.registrosComite'])])
            ->when($proxima, fn ($q) => $q->whereKeyNot($proxima->id))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20);

        $conteos = $reuniones->getCollection()->mapWithKeys(fn (ReunionComite $r) => [
            $r->id => array_map(fn ($items) => $items->count(), $r->resueltoPorNaturaleza()),
        ]);

        $ordenDelDia = $proxima
            ? array_map('count', $pendientes->ordenDelDia($request->user())['colas'])
            : null;

        return view('gestionriesgos.reunion-comite.index', compact('reuniones', 'conteos', 'proxima', 'ordenDelDia'));
    }

    public function create()
    {
        $this->authorize('create', ReunionComite::class);

        return view('gestionriesgos.reunion-comite.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', ReunionComite::class);

        $reunion = ReunionComite::create($this->validar($request));

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Reunión de comité creada.');
    }

    /**
     * Ficha de la reunión: lo resuelto en ella (aprobaciones, cambios y bajas establecidos por el
     * comité, cargas de comité posteriores) en altas / cambios / bajas, y si es la próxima, el
     * orden del día armado desde Pendientes.
     * Tests: la_ficha_separa_lo_resuelto_en_altas_cambios_y_bajas,
     * la_proxima_reunion_muestra_el_orden_del_dia_de_pendientes.
     */
    public function show(Request $request, ReunionComite $reunion, PendientesService $pendientes)
    {
        $this->authorize('view', $reunion);

        $user = $request->user();
        $this->cargarResuelto($reunion);

        $resuelto = array_map(
            fn ($items) => $items->map(fn (Actualizacion $a) => $this->filaResuelta($user, $a))
                ->sortBy([['orden_tipo', 'asc'], ['fecha_orden', 'asc']])->values()->all(),
            $reunion->resueltoPorNaturaleza(),
        );

        $ordenDelDia = $reunion->esProxima() ? $pendientes->ordenDelDia($user) : null;

        return view('gestionriesgos.reunion-comite.show', [
            'reunion' => $reunion,
            'resuelto' => $resuelto,
            'ordenDelDia' => $ordenDelDia,
            'tipos' => PendientesService::TIPOS,
        ]);
    }

    /**
     * Orden del día de la próxima reunión en PDF, para llevarlo impreso. Sólo existe para la
     * próxima: las pasadas ya tienen lo resuelto y las posteriores todavía no tienen temario.
     * Test: el_pdf_del_orden_del_dia_solo_existe_para_la_proxima_reunion.
     */
    public function ordenDelDia(Request $request, ReunionComite $reunion, PendientesService $pendientes)
    {
        $this->authorize('view', $reunion);
        abort_unless($reunion->esProxima(), 404);

        $pdf = Pdf::loadView('gestionriesgos.reunion-comite.orden-del-dia-pdf', [
            'reunion' => $reunion,
            'user' => $request->user(),
        ] + $pendientes->ordenDelDia($request->user()));

        return $pdf->download('orden-del-dia-comite-'.$reunion->fecha->format('Y-m-d').'.pdf');
    }

    public function edit(ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        return view('gestionriesgos.reunion-comite.edit', compact('reunion'));
    }

    public function update(Request $request, ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        $reunion->update($this->validar($request, $reunion));

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Reunión de comité actualizada.');
    }

    public function destroy(ReunionComite $reunion)
    {
        $this->authorize('delete', $reunion);

        $reunion->delete();

        return redirect()->route('gestionriesgos.reuniones-comite.index')->with('ok', 'Reunión de comité eliminada.');
    }

    /** La fecha puede ser futura: así se programa la próxima reunión (D-070). */
    private function validar(Request $request, ?ReunionComite $reunion = null): array
    {
        return $request->validate([
            'numero' => ['required', 'string', 'max:20', Rule::unique('gestionriesgos.reuniones_comite', 'numero')->ignore($reunion)],
            'fecha' => 'required|date',
        ], [
            'numero.required' => 'Ingresá el número de la reunión.',
            'numero.max' => 'El número no puede superar 20 caracteres.',
            'numero.unique' => 'Ya hay una reunión de comité con ese número.',
            'fecha.required' => 'Ingresá la fecha de la reunión.',
            'fecha.date' => 'La fecha no es válida.',
        ]);
    }

    /**
     * Lo que la ficha necesita de cada registro de la reunión. Los elementos dados de baja están
     * borrados (soft delete): se traen igual para poder nombrarlos.
     */
    private function cargarResuelto(ReunionComite $reunion): void
    {
        $conBorrados = array_fill_keys(
            array_column(PendientesService::TIPOS, 'modelo'),
            fn ($q) => $q->withTrashed()->with('area'),
        );

        $reunion->load(['actualizaciones' => fn ($q) => $q->with([
            'actualizable' => fn (MorphTo $morph) => $morph->constrain($conBorrados),
            'user', 'aprobadoPor', 'registrosComite',
            'aprobacionOriginal' => fn ($q) => $q->with(['user', 'aprobadoPor', 'registrosComite']),
        ])->orderBy('created_at')->orderBy('id')]);
    }

    /**
     * Una fila de lo resuelto, con la misma forma que usan las filas de Pendientes donde se
     * puede (tipo, nombre, área, líneas de cambio, motivo). $registro es el asociado a la reunión;
     * si es una carga de comité posterior, los datos de la decisión salen de la aprobación que
     * completa.
     */
    private function filaResuelta(User $user, Actualizacion $registro): array
    {
        $esCargaPosterior = ($registro->data['tipo'] ?? null) === 'comite';
        $aprobacion = $esCargaPosterior ? ($registro->aprobacionOriginal ?? $registro) : $registro;
        $esPropuesta = ($aprobacion->data['tipo'] ?? null) === 'cambio';
        $entidad = $registro->actualizable;

        $tipo = $entidad ? collect(PendientesService::TIPOS)->search(fn ($cfg) => $entidad instanceof $cfg['modelo']) : false;
        $cfg = $tipo !== false ? PendientesService::TIPOS[$tipo] : null;
        $vivo = $entidad !== null && ! $entidad->trashed();
        $juntoConId = $aprobacion->data['junto_con_riesgo_id'] ?? null;
        $fecha = $aprobacion->aprobado_en ?? $aprobacion->created_at;

        return [
            'clave' => "resuelto-{$registro->id}",
            'tipo' => $tipo ?: null,
            'orden_tipo' => $tipo !== false ? array_search($tipo, array_keys(PendientesService::TIPOS)) : 99,
            'tipo_label' => $cfg['singular'] ?? 'Elemento',
            'nombre' => $entidad?->nombre ?? '(elemento eliminado)',
            'url' => $vivo && $user->can('view', $entidad) ? route($cfg['prefijo'].'.show', $entidad) : null,
            'area' => $entidad?->area?->nombre ?? 'Sin área',
            'propuso' => $esPropuesta && $aprobacion->user_id !== $aprobacion->aprobado_por_id ? $aprobacion->user?->realname : null,
            'aprobo' => ($aprobacion->aprobadoPor ?? $aprobacion->user)?->realname,
            'fecha' => $fecha?->format('d/m/Y H:i'),
            'fecha_orden' => $fecha?->timestamp ?? 0,
            'lineas' => $esPropuesta ? $aprobacion->lineasDeCambio() : [],
            'mensaje' => $esPropuesta ? $aprobacion->mensaje : null,
            'junto_con' => $juntoConId ? true : false,
            'carga_posterior' => $esCargaPosterior ? $registro->user?->realname : null,
        ];
    }
}
