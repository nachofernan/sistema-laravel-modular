<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Index;

use App\Livewire\GestionRiesgos\Concerns\FiltraListado;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de Riesgos: filtros comunes (FiltraListado, D-065; el «responsable» es el gerente de
 * la gerencia del área, D-077) más tipo, estados (varios a la vez) y «sólo mayor criticidad». Ordena también por
 * los accessors calculados valor_total/valor_gestionado (inherente → gestionado, D-089).
 */
class Search extends Component
{
    use FiltraListado {
        limpiarFiltros as limpiarFiltrosComunes;
    }

    private const ORDEN_DEFAULT = 'estado';

    private const POR_PAGINA = 15;

    #[Url(except: self::ORDEN_DEFAULT)]
    public string $ordenarPor = self::ORDEN_DEFAULT;

    #[Url(except: '')]
    public string $filtroTipo = '';

    /** @var array<int, int|string> IDs de estados tildados; "borrado" arranca destildado. */
    #[Url]
    public array $filtroEstados = [];

    #[Url(except: false)]
    public bool $soloAlta = false;

    protected function columnasOrdenables(): array
    {
        return ['estado', 'nombre', 'valor_total', 'valor_gestionado'];
    }

    protected function filtrosPropios(): array
    {
        return ['filtroTipo', 'soloAlta'];
    }

    /**
     * Arranca con todos los estados tildados salvo "borrado" (si la URL no trae otros): un
     * riesgo borrado no interesa por defecto, pero el filtro lo deja disponible.
     */
    public function mount(): void
    {
        if ($this->filtroEstados === []) {
            $this->filtroEstados = $this->estadosPorDefecto();
        }
    }

    private function estadosPorDefecto(): array
    {
        return Estado::where('nombre', '!=', 'borrado')->pluck('id')->all();
    }

    /**
     * El responsable de un riesgo es el gerente de su gerencia (D-077): filtrar por él es filtrar
     * por las áreas de las gerencias que encabeza. whereIn: las áreas viven en la base usuarios.
     * Test: el_listado_de_riesgos_filtra_por_el_gerente_responsable.
     */
    protected function filtrarPorResponsable(Builder $query, string $tabla, int $userId): void
    {
        $areas = $this->gerenciasConGerente()
            ->filter(fn (array $g) => $g['gerente']?->id === $userId)
            ->flatMap(fn (array $g) => $g['gerencia']->obtenerIdsSubarbol());

        $query->whereIn("{$tabla}.area_id", $areas->all() ?: [0]);
    }

    /** @return Collection<int, array{gerencia: Area, gerente: User|null}> */
    private function gerenciasConGerente(): Collection
    {
        return Area::whereIn('id', Gerencia::pluck('area_id'))->get()
            ->map(fn (Area $g) => ['gerencia' => $g, 'gerente' => $g->gerente()]);
    }

    public function limpiarFiltros(): void
    {
        $this->limpiarFiltrosComunes();
        $this->filtroEstados = $this->estadosPorDefecto();
    }

    public function render()
    {
        $user = Auth::user();

        // controles.estado, planesAccion.estado y planesAccion.tareas.estado: los
        // necesita el accessor valor_gestionado, que este listado muestra y usa para
        // ordenar. planesAccion excluye "borrado" (no aportan mitigación de todos
        // modos: PlanAccion::mitiga() sólo cuenta estado "aprobado", así que
        // filtrarlos acá no cambia el cálculo) para no mostrarlos en la columna
        // "Plan de acción".
        $query = Riesgo::query()
            ->with([
                'tipoRiesgo', 'estado', 'area', 'user',
                'controles.estado',
                'planesAccion' => fn ($q) => $q->whereNot('estado_id', Estado::borrado()->id),
                'planesAccion.estado', 'planesAccion.tareas.estado',
            ])
            ->visiblePara($user)
            ->leftJoin('estados', 'estados.id', '=', 'riesgos.estado_id')
            ->select('riesgos.*');

        $this->filtrarComunes($query, 'riesgos', conEstado: false);

        if ($this->filtroTipo !== '') {
            $query->where('riesgos.tipo_riesgo_id', (int) $this->filtroTipo);
        }

        // Filtro por estado: ningún checkbox tildado = ningún resultado, no "todos".
        $query->whereIn('riesgos.estado_id', array_map('intval', $this->filtroEstados) ?: [0]);

        if ($this->soloAlta) {
            $query->where('riesgos.mayor_criticidad', true);
        }

        // El estado manda siempre como criterio primario (aprobado, validado,
        // borrador, borrado) salvo que el usuario esté ordenando explícitamente
        // por la columna "Estado", donde el toggle asc/desc invierte ese orden.
        $columna = $this->columnaOrden();
        $direccion = $this->direccionOrden();

        // valor_total/valor_gestionado son accessors calculados en PHP, no columnas:
        // no se pueden ordenar en SQL, así que se trae todo el resultado filtrado,
        // se ordena en memoria (estado primero, valor como criterio secundario) y
        // se pagina a mano.
        if (in_array($columna, ['valor_total', 'valor_gestionado'], true)) {
            $todos = $query->orderBy('riesgos.nombre')->get()
                ->sortBy([
                    [fn ($r) => Estado::peso($r->estado), 'asc'],
                    [fn ($r) => $r->$columna, $direccion],
                ])->values();

            $pagina = $this->getPage();
            $riesgos = new LengthAwarePaginator(
                $todos->forPage($pagina, self::POR_PAGINA)->values(),
                $todos->count(),
                self::POR_PAGINA,
                $pagina,
            );
        } elseif ($columna === 'estado') {
            $riesgos = $query->orderByRaw(Estado::ordenSql().' '.$direccion)->orderBy('riesgos.nombre')->paginate(self::POR_PAGINA);
        } else {
            $riesgos = $query->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('riesgos.'.$columna, $direccion)
                ->paginate(self::POR_PAGINA);
        }

        return view('livewire.gestionriesgos.riesgo.index.search', [
            'riesgos' => $riesgos,
            'tiposRiesgo' => TipoRiesgo::orderBy('nombre')->get(),
            'gerenciasPorArea' => $this->gerenciasDe($riesgos->getCollection()),
            'responsablesPorArea' => Riesgo::responsablesPorArea($riesgos->getCollection()),
            // El select de responsables lista a los gerentes, no a quienes registraron (D-077).
            'responsables' => $this->gerenciasConGerente()->pluck('gerente')->filter()->unique('id')->sortBy('realname')->values(),
        ] + $this->opcionesComunes(Riesgo::class));
    }
}
