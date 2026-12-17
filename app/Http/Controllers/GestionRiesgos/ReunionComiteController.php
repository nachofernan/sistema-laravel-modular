<?php

namespace App\Http\Controllers\GestionRiesgos;

use App\Http\Controllers\Controller;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\Media;
use App\Models\User;
use App\Services\GestionRiesgos\PendientesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Reuniones del comité: ABM (D-061) y ficha hermana de Pendientes (D-070), con lo resuelto en
 * cada una separado en altas, cambios y bajas y, en la próxima, el orden del día (lo que espera
 * al comité en Pendientes). Acceso: ver ReunionComitePolicy (ver, todo el módulo; gestionar,
 * coordinación del comité y admin).
 *
 * D-096: el panel muestra además lo que la gerencia de quien mira mandó al comité y lo que se le
 * resolvió en cada reunión (ver gerenciaVigente()).
 */
class ReunionComiteController extends Controller
{
    /**
     * Listado: la próxima reunión, lo que la gerencia vigente mandó al comité (D-096: haya o no
     * reunión programada; la cola de aprobar filtrada por gerencia) y el historial, con lo
     * resuelto en cada reunión y cuánto de eso es de la gerencia.
     * Tests: el_gerente_ve_lo_que_su_gerencia_mando_al_comite_aunque_no_haya_reunion_programada,
     * el_historial_cuenta_lo_resuelto_de_la_gerencia_del_usuario.
     */
    public function index(Request $request, PendientesService $pendientes)
    {
        $this->authorize('viewAny', ReunionComite::class);

        $user = $request->user();
        $proxima = ReunionComite::proxima();
        $filtro = $this->gerenciaVigente($request);
        $conBorrados = $this->conBorrados();

        $reuniones = ReunionComite::with(['actualizaciones' => fn ($q) => $q->with([
            'actualizable' => fn (MorphTo $morph) => $morph->constrain($conBorrados),
            'registrosComite', 'aprobacionOriginal.registrosComite',
        ])])
            ->when($proxima, fn ($q) => $q->whereKeyNot($proxima->id))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20);

        $conteos = $reuniones->getCollection()->mapWithKeys(fn (ReunionComite $r) => [
            $r->id => array_map(fn ($items) => $items->count(), $r->resueltoPorNaturaleza()),
        ]);

        $conteosGerencia = $filtro['ids'] === null ? [] : $reuniones->getCollection()->mapWithKeys(fn (ReunionComite $r) => [
            $r->id => collect($r->resueltoPorNaturaleza())->flatten(1)
                ->filter(fn (Actualizacion $a) => $this->esDeGerencia($a, $filtro['ids']))->count(),
        ])->all();

        $orden = $pendientes->ordenDelDia($user);
        $ordenDelDia = $proxima ? array_map('count', $orden['colas']) : null;

        // Lo enviado por la gerencia: con "Todas" (quien ve todo), la cola entera.
        $enviado = $filtro['gerencia'] || $filtro['opciones'] !== null
            ? array_map(fn ($claves) => collect($claves)->map(fn ($clave) => $orden['detalles'][$clave])
                ->filter(fn ($d) => $filtro['ids'] === null || PendientesService::deGerencia($d, $filtro['ids']))
                ->values()->all(), $orden['colas'])
            : null;

        return view('gestionriesgos.reunion-comite.index', compact('reuniones', 'conteos', 'proxima', 'ordenDelDia', 'enviado', 'conteosGerencia') + [
            'gerenciaVigente' => $filtro['gerencia'],
            'opcionesGerencia' => $filtro['opciones'],
        ]);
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
     * comité, cargas de comité posteriores, rechazos) en altas / cambios / bajas / rechazos, y si
     * es la próxima o la en curso, el orden del día armado desde Pendientes. En la en curso
     * (D-084) el orden del día lleva los botones de Pendientes, con la reunión preseleccionada.
     * Tests: la_ficha_separa_lo_resuelto_en_altas_cambios_y_bajas,
     * la_proxima_reunion_muestra_el_orden_del_dia_de_pendientes,
     * la_reunion_en_curso_muestra_el_orden_del_dia_con_acciones.
     */
    public function show(Request $request, ReunionComite $reunion, PendientesService $pendientes)
    {
        $this->authorize('view', $reunion);

        $user = $request->user();
        $this->cargarResuelto($reunion);
        ['gerencia' => $gerencia, 'ids' => $ids] = $this->gerenciaVigente($request);

        $resuelto = array_map(
            fn ($items) => $items->map(fn (Actualizacion $a) => $this->filaResuelta($user, $a, $ids))
                ->sortBy([['orden_tipo', 'asc'], ['fecha_orden', 'asc']])->values()->all(),
            $reunion->resueltoPorNaturaleza(),
        );

        $enCurso = $reunion->estaEnCurso();
        $ordenDelDia = $reunion->tieneOrdenDelDia() ? $pendientes->ordenDelDia($user, conAcciones: $enCurso) : null;
        if ($ordenDelDia) {
            $ordenDelDia['detalles'] = array_map(
                fn (array $d) => $d + ['de_mi_gerencia' => $ids !== null && PendientesService::deGerencia($d, $ids)],
                $ordenDelDia['detalles'],
            );
        }

        return view('gestionriesgos.reunion-comite.show', [
            'reunion' => $reunion,
            'resuelto' => $resuelto,
            'ordenDelDia' => $ordenDelDia,
            'enCurso' => $enCurso,
            'tipos' => PendientesService::TIPOS,
            'gerenciaVigente' => $gerencia,
        ]);
    }

    /**
     * Orden del día en PDF, para llevarlo impreso. La próxima (o la en curso, D-084) lista lo que
     * espera al comité en Pendientes; una realizada, lo tratado en ella (D-100). Las programadas
     * más adelante todavía no tienen temario.
     * Tests: el_pdf_del_orden_del_dia_no_existe_para_una_reunion_programada_mas_adelante,
     * el_orden_del_dia_de_una_reunion_realizada_lista_solo_lo_tratado.
     */
    public function ordenDelDia(Request $request, ReunionComite $reunion, PendientesService $pendientes)
    {
        $this->authorize('view', $reunion);

        $pdf = Pdf::loadView('gestionriesgos.reunion-comite.orden-del-dia-pdf', [
            'reunion' => $reunion,
            'user' => $request->user(),
        ] + $this->datosOrdenDelDia($request->user(), $reunion, $pendientes));

        return $pdf->download('orden-del-dia-comite-'.$reunion->fecha->format('Y-m-d').'.pdf');
    }

    /**
     * Descarga un documento de la reunión (D-101): quien ve la reunión, y sólo si el media es
     * de esa reunión (evita IDs cruzados).
     * Test: un_rol_que_solo_ve_no_sube_documentos_pero_los_descarga, el_documento_de_otra_reunion_da_404.
     */
    public function descargarDocumento(ReunionComite $reunion, Media $media): BinaryFileResponse
    {
        $this->authorize('view', $reunion);

        abort_unless(
            $media->model_type === $reunion->getMorphClass() && (int) $media->model_id === $reunion->id && $media->collection_name === 'documentos',
            404
        );

        return response()->download($media->getPath(), $media->file_name);
    }

    /**
     * Contenido del orden del día (PDF y Word): ['tratado', 'detalles', 'colas']. Próxima o en
     * curso: lo de Pendientes. Realizada (D-100): lo resuelto en ella, con la misma forma de fila
     * y una cola más de rechazos. Cualquier otra: 404.
     */
    private function datosOrdenDelDia(User $user, ReunionComite $reunion, PendientesService $pendientes): array
    {
        if ($reunion->tieneOrdenDelDia()) {
            return ['tratado' => false] + $pendientes->ordenDelDia($user);
        }

        abort_unless($reunion->tieneOrdenDelDiaTratado(), 404);

        $this->cargarResuelto($reunion);
        $detalles = [];
        $colas = [];
        foreach ($reunion->resueltoPorNaturaleza() as $naturaleza => $items) {
            $filas = $items->map(fn (Actualizacion $a) => $this->filaResuelta($user, $a))
                ->sortBy([['orden_tipo', 'asc'], ['fecha_orden', 'asc']])->values();
            $colas[$naturaleza] = $filas->pluck('clave')->all();
            foreach ($filas as $fila) {
                // Misma forma que las filas de Pendientes que leen las vistas.
                $detalles[$fila['clave']] = $fila + [
                    'propietario' => $fila['aprobo'],
                    'revision_inicial' => false,
                ];
                $detalles[$fila['clave']]['junto_con'] = null;
            }
        }

        return ['tratado' => true, 'detalles' => $detalles, 'colas' => $colas];
    }

    /**
     * El mismo orden del día en Word, para editarlo antes de circularlo. Mismo contenido y mismo
     * acceso que el PDF: encabezado de la reunión y una tabla por naturaleza (altas, cambios, bajas
     * y, en una realizada, rechazos).
     * Tests: el_orden_del_dia_se_descarga_en_word, el_orden_del_dia_de_una_reunion_realizada_lista_solo_lo_tratado.
     */
    public function ordenDelDiaWord(Request $request, ReunionComite $reunion, PendientesService $pendientes)
    {
        $this->authorize('view', $reunion);

        ['tratado' => $tratado, 'detalles' => $detalles, 'colas' => $colas] = $this->datosOrdenDelDia($request->user(), $reunion, $pendientes);

        // Sin esto, un "&" o un "<" en un nombre rompe el .docx.
        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord;
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(10);
        $seccion = $word->addSection(['marginLeft' => 900, 'marginRight' => 900, 'marginTop' => 900, 'marginBottom' => 900]);

        $seccion->addText("ORDEN DEL DÍA — REUNIÓN DE COMITÉ N° {$reunion->numero}", ['bold' => true, 'size' => 14, 'color' => '5B21B6'], ['alignment' => 'center']);
        $seccion->addText(ucfirst($reunion->fecha->locale('es')->translatedFormat('l j \d\e F \d\e Y')), ['size' => 11], ['alignment' => 'center']);
        $seccion->addText(
            ($tratado ? 'Temas tratados en la reunión' : 'Lo que espera al comité en Pendientes').' · generado por '.$request->user()->realname.' el '.now()->format('d/m/Y H:i').' hs',
            ['size' => 8, 'color' => '777777'], ['alignment' => 'center', 'spaceAfter' => 240],
        );

        if (collect($colas)->flatten()->isEmpty()) {
            $seccion->addText($tratado ? 'No se resolvió nada en esta reunión.' : 'No hay nada esperando al comité por ahora.', ['italic' => true, 'color' => '777777']);
        }

        $titulos = ['alta' => 'Altas', 'cambio' => 'Cambios', 'baja' => 'Bajas', 'rechazo' => 'Rechazos'];
        $colores = ['alta' => '059669', 'cambio' => '4F46E5', 'baja' => 'BE123C', 'rechazo' => 'B45309'];
        $encabezado = ['bold' => true];
        $celda = ['valign' => 'top'];

        foreach ($colas as $naturaleza => $claves) {
            if ($claves === []) {
                continue;
            }

            $seccion->addText("{$titulos[$naturaleza]} (".count($claves).')', ['bold' => true, 'size' => 11, 'color' => $colores[$naturaleza]], ['spaceBefore' => 240, 'spaceAfter' => 80]);

            $tabla = $seccion->addTable(['borderSize' => 4, 'borderColor' => 'DDDDDD', 'cellMargin' => 70]);
            $tabla->addRow(null, ['tblHeader' => true]);
            foreach ([['#', 500], ['Tipo', 1300], ['Elemento', 3000], ['Área', 1800], [match ($naturaleza) {
                'alta' => $tratado ? 'Aprobado por' : 'Registrado por', 'baja', 'rechazo' => 'Motivo', default => 'Cambios'
            }, 3600]] as [$titulo, $ancho]) {
                $tabla->addCell($ancho, ['bgColor' => 'F4F4F4'])->addText($titulo, $encabezado);
            }

            foreach ($claves as $i => $clave) {
                $d = $detalles[$clave];
                $tabla->addRow();
                $tabla->addCell(500, $celda)->addText((string) ($i + 1));
                $tabla->addCell(1300, $celda)->addText($d['tipo_label']);

                $elemento = $tabla->addCell(3000, $celda);
                $elemento->addText($d['nombre']);
                if ($d['junto_con']) {
                    $elemento->addText("Junto con la baja de «{$d['junto_con']}»", ['size' => 8, 'color' => '777777']);
                }
                if ($d['revision_inicial']) {
                    $elemento->addText('Revisión inicial', ['size' => 8, 'color' => '777777']);
                }

                $tabla->addCell(1800, $celda)->addText($d['area']);

                $detalle = $tabla->addCell(3600, $celda);
                match ($naturaleza) {
                    'alta' => $detalle->addText($d['propietario'] ?? '—'),
                    'baja' => $detalle->addText((string) $d['mensaje']),
                    'rechazo' => $detalle->addText((string) $d['rechazo']['motivo']),
                    default => collect($d['lineas'])->each(fn ($linea) => $detalle->addText($linea)),
                };
                if ($naturaleza === 'rechazo') {
                    $detalle->addText("Rechazó {$d['rechazo']['por']} · {$d['rechazo']['destino']}", ['size' => 8, 'color' => '777777']);
                }
                if ($naturaleza === 'cambio' && $d['mensaje']) {
                    $detalle->addText("“{$d['mensaje']}”", ['size' => 8, 'italic' => true, 'color' => '777777']);
                }
            }
        }

        return response()->streamDownload(
            fn () => IOFactory::createWriter($word, 'Word2007')->save('php://output'),
            'orden-del-dia-comite-'.$reunion->fecha->format('Y-m-d').'.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        );
    }

    /**
     * Marca la reunión como realizada aunque su fecha no haya llegado (D-084): desde ahí se pueden
     * registrar dictámenes en ella, y su orden del día lleva los botones de Pendientes.
     * Test: el_comite_marca_una_reunion_realizada_y_puede_deshacerlo.
     */
    public function marcarRealizada(ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        $reunion->update(['realizada_en' => now()]);

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Reunión marcada como realizada.');
    }

    /**
     * Deshace la marca (D-084). No se puede si ya tiene dictámenes y su fecha no llegó: quedarían
     * asociados a una reunión que todavía no se hizo.
     * Test: el_comite_marca_una_reunion_realizada_y_puede_deshacerlo.
     */
    public function desmarcarRealizada(ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        if ($reunion->fecha->isFuture() && $reunion->actualizaciones()->exists()) {
            return back()->with('error', 'La reunión ya tiene dictámenes registrados: no se puede volver a programada.');
        }

        $reunion->update(['realizada_en' => null]);

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Se quitó la marca de realizada.');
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
     * Gerencia contra la que el panel marca "lo mío" (D-096). Quien tiene área propia ve fija la
     * de su área. Quien ve todas las áreas (comité, admin, UI) la elige: viene en ?gerencia= o,
     * si no, la recordada en la sesión que comparte con los listados (D-095), y arranca en
     * "Todas". ids null = sin filtro; opciones null = no elige.
     * Test: el_comite_elige_gerencia_y_queda_recordada_con_los_listados.
     *
     * @return array{gerencia: ?Area, ids: ?list<int>, opciones: ?\Illuminate\Support\Collection}
     */
    private function gerenciaVigente(Request $request): array
    {
        $user = $request->user();

        if (! $user->veTodasLasAreas()) {
            $gerencia = $user->areaGerencia();

            return ['gerencia' => $gerencia, 'ids' => $gerencia?->obtenerIdsSubarbol(), 'opciones' => null];
        }

        $opciones = Area::whereIn('id', Gerencia::pluck('area_id'))->orderBy('nombre')->get(['id', 'nombre']);

        if ($request->query->has('gerencia')) {
            $elegida = $opciones->firstWhere('id', (int) $request->query('gerencia'));
            session([Gerencia::SESION_LISTADOS => $elegida ? (string) $elegida->id : 'todas']);
        } else {
            $recordada = session(Gerencia::SESION_LISTADOS);
            $elegida = $recordada && $recordada !== 'todas' ? $opciones->firstWhere('id', (int) $recordada) : null;
        }

        // Las opciones vienen recortadas (id, nombre): el subárbol se pide al modelo completo.
        $gerencia = $elegida ? Area::find($elegida->id) : null;

        return ['gerencia' => $gerencia, 'ids' => $gerencia?->obtenerIdsSubarbol(), 'opciones' => $opciones];
    }

    /**
     * Si un registro resuelto en una reunión es de la gerencia (D-096). Una propuesta cuenta para
     * el área que la mandó (Actualizacion::areaQueValida(), D-068); lo demás, para el área del
     * elemento, borrado o no.
     * Tests: el_historial_cuenta_lo_resuelto_de_la_gerencia_del_usuario, la_ficha_marca_lo_resuelto_de_mi_gerencia.
     *
     * @param  list<int>  $ids
     */
    private function esDeGerencia(Actualizacion $registro, array $ids): bool
    {
        $aprobacion = ($registro->data['tipo'] ?? null) === 'comite' ? ($registro->aprobacionOriginal ?? $registro) : $registro;

        if (($aprobacion->data['tipo'] ?? null) === 'cambio') {
            // Misma entidad, ya cargada (con borrados) en el registro.
            $aprobacion->setRelation('actualizable', $registro->actualizable);

            return in_array($aprobacion->areaQueValida(), $ids);
        }

        return in_array($registro->actualizable?->area_id, $ids);
    }

    /** Constraint del morph para traer los elementos dados de baja (soft delete) con su área. */
    private function conBorrados(): array
    {
        return array_fill_keys(
            array_column(PendientesService::TIPOS, 'modelo'),
            fn ($q) => $q->withTrashed()->with('area'),
        );
    }

    /**
     * Lo que la ficha necesita de cada registro de la reunión. Los elementos dados de baja están
     * borrados (soft delete): se traen igual para poder nombrarlos.
     */
    private function cargarResuelto(ReunionComite $reunion): void
    {
        $conBorrados = $this->conBorrados();

        $reunion->load(['actualizaciones' => fn ($q) => $q->with([
            'actualizable' => fn (MorphTo $morph) => $morph->constrain($conBorrados),
            'user', 'aprobadoPor', 'rechazadoPor', 'registrosComite',
            'aprobacionOriginal' => fn ($q) => $q->with(['user', 'aprobadoPor', 'registrosComite']),
        ])->orderBy('created_at')->orderBy('id')]);
    }

    /**
     * Una fila de lo resuelto, con la misma forma que usan las filas de Pendientes donde se
     * puede (tipo, nombre, área, líneas de cambio, motivo). $registro es el asociado a la reunión;
     * si es una carga de comité posterior, los datos de la decisión salen de la aprobación que
     * completa. $idsGerencia marca si es de la gerencia vigente (D-096); null = sin filtro.
     */
    private function filaResuelta(User $user, Actualizacion $registro, ?array $idsGerencia = null): array
    {
        $esCargaPosterior = ($registro->data['tipo'] ?? null) === 'comite';
        $esRechazo = $registro->rechazado_por_id !== null;
        $aprobacion = $esCargaPosterior ? ($registro->aprobacionOriginal ?? $registro) : $registro;
        $esPropuesta = ($aprobacion->data['tipo'] ?? null) === 'cambio';
        $entidad = $registro->actualizable;

        $tipo = $entidad ? collect(PendientesService::TIPOS)->search(fn ($cfg) => $entidad instanceof $cfg['modelo']) : false;
        $cfg = $tipo !== false ? PendientesService::TIPOS[$tipo] : null;
        $vivo = $entidad !== null && ! $entidad->trashed();
        $juntoConId = $aprobacion->data['junto_con_riesgo_id'] ?? null;
        $fecha = $esRechazo ? $registro->rechazado_en : ($aprobacion->aprobado_en ?? $aprobacion->created_at);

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
            'de_mi_gerencia' => $idsGerencia !== null && $this->esDeGerencia($registro, $idsGerencia),
            'rechazo' => $esRechazo ? [
                'por' => $registro->rechazadoPor?->realname,
                'motivo' => $registro->motivo_rechazo,
                'destino' => Actualizacion::DESTINOS_RECHAZO[$registro->data['destino'] ?? 'borrado'],
                'de_propuesta' => $esPropuesta || isset($registro->data['propuesta_id']),
            ] : null,
        ];
    }
}
