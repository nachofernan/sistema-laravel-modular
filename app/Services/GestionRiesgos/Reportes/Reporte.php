<?php

namespace App\Services\GestionRiesgos\Reportes;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Base de los reportes del panel (D-033). Todos son de sólo lectura y comparten
 * el universo del panel: el alcance elegido (FiltrosReporte::idsAreas, D-086),
 * nunca borradores ni borrados (D-007), y los filtros de FiltrosReporte. Cada subclase
 * devuelve arrays planos que consumen tanto la pestaña Livewire como el Excel:
 * ningún número se recalcula fuera de acá, y el valor del riesgo sale siempre
 * de los accessors del modelo.
 */
abstract class Reporte
{
    public const CRITICIDADES = ['critico' => 'Crítico', 'moderado' => 'Moderado', 'bajo' => 'Bajo'];

    /** Los tres escalones del valor de un riesgo (D-088), en orden; las claves son las de conteos(). */
    public const ESCALONES = ['inherente' => 'Inherente', 'residual' => 'Residual', 'gestionado' => 'Gestionado'];

    public const SITUACIONES_PLAN = ['sin_plan' => 'Sin plan', 'vigente' => 'Plan vigente', 'vencido' => 'Plan vencido'];

    /** area_id de la gerencia de cada área, resuelto en memoria una sola vez. */
    private ?array $gerencias = null;

    /** Nombre de cada área, para nombrar las gerencias. */
    private array $nombres = [];

    public function __construct(
        protected readonly User $user,
        protected readonly FiltrosReporte $filtros,
    ) {}

    abstract public function datos(): array;

    /**
     * Riesgos del panel con todo lo que necesitan los accessors de valor y los
     * cortes de los reportes, eager-loaded.
     */
    protected function riesgos(): Collection
    {
        $estados = $this->filtros->soloAprobados ? ['aprobado'] : ['aprobado', 'validado'];

        return $this->consultaRiesgos()
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', $estados))
            ->with(['estado', 'tipoRiesgo', 'dimensiones', 'controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])
            ->orderBy('nombre')
            ->get();
    }

    /** Alcance del panel + filtros de tipo y respuesta, sin restricción de estado. */
    protected function consultaRiesgos(): Builder
    {
        $ids = $this->filtros->idsAreas($this->user);

        return Riesgo::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('area_id', $ids))
            ->when($this->filtros->tipoId, fn ($q, $id) => $q->where('tipo_riesgo_id', $id))
            ->when($this->filtros->respuesta, fn ($q, $r) => $q->where('respuesta', $r));
    }

    /**
     * Planes de acción del alcance del panel (por su propia área), vigentes según
     * el toggle del panel. Mismo recorte que los riesgos.
     */
    protected function consultaPlanes(): Builder
    {
        $estados = $this->filtros->soloAprobados ? ['aprobado'] : ['aprobado', 'validado'];
        $ids = $this->filtros->idsAreas($this->user);

        return PlanAccion::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('area_id', $ids))
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', $estados));
    }

    /**
     * Nombre de la gerencia a la que pertenece un área (Area::gerencia(), pero
     * sobre el árbol cargado en memoria para no pegar una consulta por riesgo).
     * Lo que cuelga de la raíz cae en la raíz, que también está marcada como
     * gerencia ("Comité de Riesgo").
     */
    protected function gerenciaDe(?int $areaId): string
    {
        if (! $areaId) {
            return 'Sin área';
        }
        $gerenciaId = $this->gerenciaIdDe($areaId);

        return $gerenciaId ? $this->nombres[$gerenciaId] : 'Sin gerencia';
    }

    /** area_id de la gerencia de un área (ver gerenciaDe()); null si no tiene. */
    protected function gerenciaIdDe(?int $areaId): ?int
    {
        if ($this->gerencias === null) {
            $areas = Area::all()->keyBy('id');
            $tope = Gerencia::pluck('area_id')->flip();
            $this->nombres = $areas->map->nombre->all();
            $this->gerencias = $areas->map(function (Area $area) use ($areas, $tope) {
                while ($area) {
                    if ($tope->has($area->id)) {
                        return $area->id;
                    }
                    $area = $areas->get($area->area_id);
                }

                return null;
            })->all();
        }

        return $areaId ? ($this->gerencias[$areaId] ?? null) : null;
    }

    /**
     * Riesgos que tuvieron movimiento alguna vez (aprobados, con fecha de
     * aprobación o de rechazo), con lo que necesita aprobadoAl(). No sigue el
     * toggle "solo aprobados": un rechazado también es movimiento.
     */
    protected function riesgosConMovimiento(): Collection
    {
        return $this->consultaRiesgos()
            ->where(fn ($q) => $q->whereNotNull('aprobado_en')
                ->orWhereNotNull('rechazado_en')
                ->orWhereHas('estado', fn ($e) => $e->where('nombre', 'aprobado')))
            ->with(['estado', 'tipoRiesgo'])
            ->orderBy('aprobado_en')
            ->get();
    }

    /**
     * Si el riesgo estaba aprobado (y no rechazado) a esa fecha. Un aprobado sin
     * aprobado_en (anterior a que existiera la columna) cuenta como de siempre.
     */
    protected function aprobadoAl(Riesgo $r, Carbon $fecha, bool $estricto = false): bool
    {
        $aprobado = $r->aprobado_en
            ? ($estricto ? $r->aprobado_en->lt($fecha) : $r->aprobado_en->lte($fecha))
            : $r->estado?->nombre === 'aprobado';

        return $aprobado && ! ($r->rechazado_en && $r->rechazado_en->lte($fecha));
    }

    /**
     * Situación del riesgo respecto de sus planes de acción vigentes (validados o
     * aprobados): sin plan, vencido si alguno está vencido (PlanAccion::esta_vencido)
     * o vigente.
     */
    protected function situacionPlan(Riesgo $riesgo): string
    {
        $planes = $riesgo->planesAccion->filter(
            fn ($p) => in_array($p->estado?->nombre, ['validado', 'aprobado'])
        );

        if ($planes->isEmpty()) {
            return 'sin_plan';
        }

        return $planes->contains(fn ($p) => $p->esta_vencido) ? 'vencido' : 'vigente';
    }

    /**
     * Conteos de un grupo de riesgos en todos los cortes que usan los reportes
     * (a) y (b): total, por tipo, por dimensión (N:M, no suma el total), por
     * gerencia, criticidad inherente, residual y gestionada (D-089), y situación de plan.
     */
    protected function conteos(Collection $riesgos): array
    {
        $fila = [
            'total' => $riesgos->count(),
            'tipos' => [],
            'dimensiones' => [],
            'gerencias' => [],
            'inherente' => array_fill_keys(array_keys(self::CRITICIDADES), 0),
            'residual' => array_fill_keys(array_keys(self::CRITICIDADES), 0),
            'gestionado' => array_fill_keys(array_keys(self::CRITICIDADES), 0),
            'plan' => array_fill_keys(array_keys(self::SITUACIONES_PLAN), 0),
        ];

        foreach ($riesgos as $r) {
            $tipo = $r->tipoRiesgo?->nombre ?? 'Sin tipo';
            $fila['tipos'][$tipo] = ($fila['tipos'][$tipo] ?? 0) + 1;

            foreach ($r->dimensiones as $n) {
                $fila['dimensiones'][$n->nombre] = ($fila['dimensiones'][$n->nombre] ?? 0) + 1;
            }

            $gerencia = $this->gerenciaDe($r->area_id);
            $fila['gerencias'][$gerencia] = ($fila['gerencias'][$gerencia] ?? 0) + 1;

            $fila['inherente'][$r->clasificacion_total['etiqueta']]++;
            $fila['residual'][$r->clasificacion_residual['etiqueta']]++;
            $fila['gestionado'][$r->clasificacion_gestionado['etiqueta']]++;
            $fila['plan'][$this->situacionPlan($r)]++;
        }

        return $fila;
    }
}
