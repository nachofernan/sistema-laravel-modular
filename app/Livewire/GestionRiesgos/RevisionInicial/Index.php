<?php

namespace App\Livewire\GestionRiesgos\RevisionInicial;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use App\Services\GestionRiesgos\RevisionInicial\DetectorInconsistencias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pantalla transitoria de revisión de la carga inicial (D-024). Lista cada
 * elemento con sus inconsistencias (DetectorInconsistencias) y su estado de
 * firma por gerencia; el responsable o el coordinador lo marca revisado y el
 * gerente lo firma (RevisionInicialPolicy). Los arreglos se hacen en el show
 * de cada elemento, con el circuito de propuestas de siempre. Comité y auditor
 * ven todo en solo lectura. Se apaga con config('gestionriesgos.revision_inicial.activa').
 * Tests: RevisionInicialPantallaTest.
 */
class Index extends Component
{
    use WithPagination;

    /**
     * Sin tareas: se revisan con su plan (D-091).
     *
     * @var array<string, array{modelo: class-string, label: string, ruta: string}>
     */
    public const TIPOS = [
        'riesgo' => ['modelo' => Riesgo::class, 'label' => 'Riesgos', 'ruta' => 'gestionriesgos.riesgos.show'],
        'control' => ['modelo' => Control::class, 'label' => 'Controles', 'ruta' => 'gestionriesgos.controles.show'],
        'objetivo' => ['modelo' => Objetivo::class, 'label' => 'Objetivos', 'ruta' => 'gestionriesgos.objetivos.show'],
        'plan' => ['modelo' => PlanAccion::class, 'label' => 'Planes de acción', 'ruta' => 'gestionriesgos.planes.show'],
    ];

    public string $tipo = 'riesgo';

    public string $search = '';

    /** pendiente (incluye lo revisado sin firmar) | firmado */
    public string $filtroRevision = 'pendiente';

    /** errores | advertencias | limpios */
    public string $filtroHallazgos = '';

    public ?int $filtroGerencia = null;

    public ?string $mensaje = null;

    protected $queryString = [
        'tipo' => ['except' => 'riesgo'],
        'search' => ['except' => ''],
        'filtroRevision' => ['except' => 'pendiente'],
        'filtroHallazgos' => ['except' => ''],
        'filtroGerencia' => ['except' => null],
    ];

    public function mount(): void
    {
        abort_unless(config('gestionriesgos.revision_inicial.activa'), 404);
    }

    public function updating($propiedad): void
    {
        if (in_array($propiedad, ['tipo', 'search', 'filtroRevision', 'filtroHallazgos', 'filtroGerencia'])) {
            $this->resetPage();
        }
    }

    /** Marca revisado un elemento ante una gerencia. */
    public function marcarRevisado(string $tipo, int $id, int $gerenciaId, ?string $comentario = null): void
    {
        $this->resetErrorBag();
        $this->mensaje = null;
        [$elemento, $gerencia] = $this->resolver($tipo, $id, $gerenciaId);
        $this->authorize('revisar', [RevisionInicial::class, $elemento, $gerencia]);

        RevisionInicial::registrarRevisado($elemento, $gerencia, Auth::user(), $comentario);

        $this->mensaje = "«{$elemento->nombre}» quedó revisado.";
        $this->dispatch('revision-registrada');
    }

    /**
     * Firma del gerente. Las inconsistencias se recalculan acá, no se confía
     * en las que vio la pantalla: si algo cambió entre medio, manda lo actual.
     */
    public function firmar(string $tipo, int $id, int $gerenciaId, ?string $comentario = null): void
    {
        $this->resetErrorBag();
        $this->mensaje = null;
        [$elemento, $gerencia] = $this->resolver($tipo, $id, $gerenciaId);
        $this->authorize('firmar', [RevisionInicial::class, $elemento, $gerencia]);

        if (RevisionInicial::cambiosAValidar($elemento, Auth::user())->isNotEmpty()) {
            throw ValidationException::withMessages(['revision' => 'Tiene cambios sin enviar a comité: usá «Enviar a comité y marcar revisión completa».']);
        }

        $hallazgos = (new DetectorInconsistencias)->detectar($elemento);
        RevisionInicial::registrarFirma($elemento, $gerencia, Auth::user(), $hallazgos, $comentario);

        $this->mensaje = "«{$elemento->nombre}»: revisión completa.";
        $this->dispatch('revision-registrada');
    }

    /** Valida los cambios en borrador y firma, todo o nada (RevisionInicial::validarYFirmar()). */
    public function validarYFirmar(string $tipo, int $id, int $gerenciaId, ?string $comentario = null): void
    {
        $this->resetErrorBag();
        $this->mensaje = null;
        [$elemento, $gerencia] = $this->resolver($tipo, $id, $gerenciaId);
        $this->authorize('firmar', [RevisionInicial::class, $elemento, $gerencia]);

        $validados = RevisionInicial::validarYFirmar($elemento, $gerencia, Auth::user(), $comentario);

        $this->mensaje = "«{$elemento->nombre}»: {$validados} cambio(s) enviado(s) a comité y revisión completa.";
        $this->dispatch('revision-registrada');
    }

    /** @return array{0: Model, 1: Area} */
    private function resolver(string $tipo, int $id, int $gerenciaId): array
    {
        abort_unless(isset(self::TIPOS[$tipo]), 404);

        return [
            DetectorInconsistencias::consulta(self::TIPOS[$tipo]['modelo'])->findOrFail($id),
            Area::findOrFail($gerenciaId),
        ];
    }

    /** Comité, auditor y superusuario miran todas las gerencias. */
    private function miraTodo(User $user): bool
    {
        return $user->esAdminGestionRiesgos() || $user->esComite() || $user->esAuditor();
    }

    /**
     * Elementos que el usuario tiene en la revisión: los de su área y sub-áreas
     * (el sesgo gerencial de Vencimientos y el Panel) y aquellos de los que es
     * responsable. Sólo lo de la carga inicial (D-102); los rechazados (borrado)
     * no se revisan.
     * Test: la_pantalla_no_lista_ni_cuenta_lo_que_no_es_de_la_carga_inicial.
     */
    private function consultaPara(string $modelo, User $user): Builder
    {
        $query = DetectorInconsistencias::consulta($modelo)
            ->with(['user', 'area', 'estado', 'revisionesIniciales.revisadoPor', 'revisionesIniciales.firmadoPor'])
            ->where('carga_inicial', true)
            ->where('estado_id', '!=', Estado::borrado()?->id);

        if ($this->miraTodo($user)) {
            return $query;
        }

        $ids = $user->idsSubarbolPropio();

        return $query->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('area_id', $ids));
    }

    /**
     * Cada elemento con sus inconsistencias y una entrada por gerencia firmante
     * (revisión registrada, si la hay).
     */
    private function filas(string $modelo, User $user, array $mapa, DetectorInconsistencias $detector, DetectorInconsistencias $previa, Collection $borradores): Collection
    {
        return $this->consultaPara($modelo, $user)->orderBy('nombre')->get()
            ->map(function (Model $elemento) use ($detector, $previa, $borradores, $mapa) {
                $cambios = ($borradores[$elemento->getMorphClass().'#'.$elemento->id] ?? collect())
                    ->each(fn (Actualizacion $a) => $a->setRelation('actualizable', $elemento));

                $gerencias = RevisionInicial::gerenciasDe($elemento, $mapa)->map(fn (Area $g) => [
                    'gerencia' => $g,
                    'revision' => $elemento->revisionesIniciales->firstWhere('gerencia_id', $g->id),
                ]);

                $firmadas = $gerencias->filter(fn ($g) => $g['revision']?->firmado_en)->count();
                $hallazgos = $detector->detectar($elemento);
                $bajaPropuesta = $detector->tieneEliminacionPropuesta($elemento);

                return [
                    'elemento' => $elemento,
                    'hallazgos' => $hallazgos,
                    // Con qué salida quedó (o queda) la firma (D-058): proponiendo el
                    // borrado, o con arreglos que todavía esperan al comité.
                    'salida' => match (true) {
                        $bajaPropuesta => 'baja',
                        collect($hallazgos)->contains('severidad', DetectorInconsistencias::EN_CURSO) => 'arreglos',
                        default => null,
                    },
                    'arreglosEnCurso' => collect($hallazgos)->where('severidad', DetectorInconsistencias::EN_CURSO)->count(),
                    'gerencias' => $gerencias,
                    // Propuestas en borrador (de empleados) y cómo quedaría validándolas.
                    'cambios' => $cambios,
                    'lineasCambios' => $cambios->mapWithKeys(fn (Actualizacion $a) => [$a->id => $a->lineasDeCambio()]),
                    'hallazgosPrevios' => $cambios->isNotEmpty() ? $previa->detectar($elemento) : null,
                    'estado' => $gerencias->isNotEmpty() && $firmadas === $gerencias->count() ? 'firmado' : 'pendiente',
                ];
            });
    }

    private function filtrar(Collection $filas): Collection
    {
        return $filas
            ->when($this->search, fn ($c) => $c->filter(fn ($f) => str_contains(mb_strtolower($f['elemento']->nombre), mb_strtolower($this->search))))
            ->when($this->filtroRevision, fn ($c) => $c->where('estado', $this->filtroRevision))
            ->when($this->filtroGerencia, fn ($c) => $c->filter(fn ($f) => $f['gerencias']->contains(fn ($g) => $g['gerencia']->id === $this->filtroGerencia)))
            ->when($this->filtroHallazgos, fn ($c) => $c->filter(fn ($f) => match ($this->filtroHallazgos) {
                'errores' => DetectorInconsistencias::tieneErrores($f['hallazgos']),
                'advertencias' => ! DetectorInconsistencias::tieneErrores($f['hallazgos']) && $f['hallazgos'] !== [],
                'limpios' => $f['hallazgos'] === [],
                default => true,
            }))
            ->values();
    }

    /**
     * Avance por gerencia sobre los cinco tipos: cuántas firmas lleva, cuántas
     * están revisadas sin firmar, cuántas pendientes, cuántas firmadas esperan
     * todavía al comité (una baja o un arreglo propuestos) y cuántos elementos
     * tienen errores. Cuenta pares elemento-gerencia.
     */
    private function resumen(array $filasPorTipo): Collection
    {
        $resumen = [];

        foreach ($filasPorTipo as $filas) {
            foreach ($filas as $fila) {
                $conErrores = DetectorInconsistencias::tieneErrores($fila['hallazgos']);
                foreach ($fila['gerencias'] as ['gerencia' => $g, 'revision' => $r]) {
                    $resumen[$g->id] ??= ['gerencia' => $g, 'total' => 0, 'firmados' => 0, 'revisados' => 0, 'pendientes' => 0, 'esperan_comite' => 0, 'con_errores' => 0];
                    $resumen[$g->id]['esperan_comite'] += $r?->firmado_en && $fila['salida'] ? 1 : 0;
                    $resumen[$g->id]['total']++;
                    $resumen[$g->id][match (true) {
                        (bool) $r?->firmado_en => 'firmados',
                        (bool) $r?->revisado_en => 'revisados',
                        default => 'pendientes',
                    }]++;
                    $resumen[$g->id]['con_errores'] += $conErrores ? 1 : 0;
                }
            }
        }

        return collect($resumen)->sortBy(fn ($r) => $r['gerencia']->nombre)->values();
    }

    public function render()
    {
        $user = Auth::user();
        $mapa = RevisionInicial::mapaGerencias();

        $detector = new DetectorInconsistencias;
        $previa = new DetectorInconsistencias(contarBorradores: true);
        $borradores = Actualizacion::query()->propuestasPendientes()
            ->where('estado_id', Estado::borrador()->id)
            ->with('user')
            ->latest()
            ->get()
            ->groupBy(fn (Actualizacion $a) => $a->actualizable_type.'#'.$a->actualizable_id);
        $filasPorTipo = collect(self::TIPOS)->map(fn ($cfg) => $this->filas($cfg['modelo'], $user, $mapa, $detector, $previa, $borradores));
        $filas = $this->filtrar($filasPorTipo[$this->tipo] ?? collect());

        $pagina = $this->getPage();
        $paginadas = new LengthAwarePaginator($filas->forPage($pagina, 15), $filas->count(), 15, $pagina);

        return view('livewire.gestionriesgos.revision-inicial.index', [
            'tipos' => self::TIPOS,
            'filas' => $paginadas,
            // En el riesgo el responsable es el gerente de su gerencia (D-077), no user_id.
            'responsablesPorArea' => $this->tipo === 'riesgo'
                ? Riesgo::responsablesPorArea($paginadas->getCollection()->pluck('elemento'))
                : null,
            'conteoPorTipo' => $filasPorTipo->map->count(),
            'resumen' => $this->resumen($filasPorTipo->all()),
            'soloLectura' => $this->miraTodo($user),
            'esComite' => $user->esComite(),
        ]);
    }
}
