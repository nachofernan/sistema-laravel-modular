<?php

namespace App\Services\GestionRiesgos\RevisionInicial;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Catálogo de inconsistencias de la revisión de la carga inicial (D-024). Un
 * "error" bloquea la firma hasta arreglarse; una "advertencia" se firma igual,
 * con comentario; lo que ya tiene un arreglo validado sale "en curso" (ver
 * detectar()). Trabaja sobre elementos cargados con consulta(), que suma los
 * conteos que necesita cada regla, para revisar listados enteros sin N+1. Lo
 * consume el componente RevisionInicial\Index, que también decide si se puede
 * firmar.
 * Tests: DetectorInconsistenciasTest.
 */
class DetectorInconsistencias
{
    public const ERROR = 'error';

    public const ADVERTENCIA = 'advertencia';

    /** Resuelta por una propuesta validada que espera al comité: no bloquea. */
    public const EN_CURSO = 'en_curso';

    /**
     * Lo que se revisa y se firma. La tarea no: es parte de su plan (D-078) y
     * se revisa con él, en las reglas de plan() (D-091).
     */
    public const CLASES = [Riesgo::class, Control::class, Objetivo::class, PlanAccion::class];

    /**
     * Consulta base del tipo de elemento con los conteos que usa detectar(). Del
     * plan cuenta y carga sólo las tareas vigentes: las rechazadas pasan a
     * borrado y ya no son del plan (GestionTareas tampoco las muestra).
     */
    public static function consulta(string $clase): Builder
    {
        $vigentes = fn ($q) => $q->where('tareas.estado_id', '!=', Estado::borrado()?->id);

        return match ($clase) {
            Riesgo::class => Riesgo::query()->with('tipoRiesgo')->withCount(['objetivos', 'planesAccion', 'controles']),
            Control::class => Control::query()->withCount('riesgos'),
            Objetivo::class => Objetivo::query()->withCount('riesgos'),
            PlanAccion::class => PlanAccion::query()
                ->withCount(['riesgos', 'tareas' => $vigentes])
                ->with(['tareas' => $vigentes]),
        };
    }

    /**
     * Relaciones que cuentan las reglas, con su inversa del otro lado: una
     * propuesta de un plan que agrega una tarea también arregla la tarea.
     */
    private const RELACIONES = [
        Riesgo::class => [
            'objetivos' => [Objetivo::class, 'riesgos'],
            'planesAccion' => [PlanAccion::class, 'riesgos'],
            'controles' => [Control::class, 'riesgos'],
        ],
        Control::class => ['riesgos' => [Riesgo::class, 'controles']],
        Objetivo::class => ['riesgos' => [Riesgo::class, 'objetivos']],
        PlanAccion::class => ['riesgos' => [Riesgo::class, 'planesAccion'], 'tareas' => [Tarea::class, 'planesAccion']],
    ];

    /** @var array{propias: array, inversas: array}|null propuestas validadas pendientes, indexadas */
    private ?array $propuestas = null;

    /**
     * Con $contarBorradores proyecta también las propuestas en borrador, como si
     * el gerente ya las hubiera validado: es la vista previa de "Validar y firmar".
     */
    public function __construct(private bool $contarBorradores = false) {}

    /**
     * Inconsistencias de un elemento cargado con consulta(). Si sus propuestas
     * ya validadas que esperan al comité la resuelven, la inconsistencia sale
     * con severidad EN_CURSO: se muestra, pero no bloquea ni pide comentario.
     * Las propuestas en borrador no cuentan hasta que el gerente las valida.
     * Tests: un_error_con_arreglo_validado_queda_en_curso_y_no_bloquea,
     * una_propuesta_en_borrador_no_cuenta_como_arreglo.
     *
     * @return list<array{codigo: string, severidad: string, mensaje: string}>
     */
    public function detectar(Model $elemento): array
    {
        $actuales = $this->reglas($elemento);

        // Proponer el borrado también es una forma de resolverlo (D-058): con la
        // propuesta pendiente, todo queda en curso y se firma.
        if ($actuales !== [] && $this->tieneEliminacionPropuesta($elemento)) {
            return array_map(fn ($h) => [
                ...$h,
                'severidad' => self::EN_CURSO,
                'mensaje' => $h['mensaje'].' Tiene una propuesta de eliminación que espera al comité.',
            ], $actuales);
        }

        $proyectado = $this->proyectar($elemento);

        if ($proyectado === null || $actuales === []) {
            return $actuales;
        }

        $siguen = collect($this->reglas($proyectado))->pluck('codigo');

        return array_map(fn ($h) => $siguen->contains($h['codigo']) ? $h : [
            ...$h,
            'severidad' => self::EN_CURSO,
            'mensaje' => $h['mensaje'].' Tiene un arreglo enviado que espera al comité.',
        ], $actuales);
    }

    /**
     * Si el elemento tiene una propuesta de eliminación pendiente (validada, o en
     * borrador en la vista previa de "Validar y firmar"). También lo usa la
     * pantalla de la revisión para decir con qué salida se firmó.
     * Tests: una_propuesta_de_eliminacion_deja_todo_en_curso_y_se_firma,
     * una_eliminacion_en_borrador_no_cuenta_hasta_validarla.
     */
    public function tieneEliminacionPropuesta(Model $elemento): bool
    {
        $this->propuestas ??= $this->cargarPropuestas();

        return collect($this->propuestas['propias'][$elemento->getMorphClass().'#'.$elemento->getKey()] ?? [])
            ->contains(fn ($data) => ! empty($data['eliminacion']));
    }

    /**
     * Elementos cuya revisión puede apoyarse en la propuesta $actualizacion: el
     * suyo y los del otro lado de las relaciones que toca. Lo usa
     * RevisionInicial::reabrirTrasRechazo().
     *
     * @return list<array{0: class-string<Model>, 1: int}>
     */
    public static function elementosQueToca(Actualizacion $actualizacion): array
    {
        $clase = $actualizacion->actualizable_type;

        // La tarea no se revisa sola (D-091): su fecha propuesta es un arreglo de sus planes (D-094).
        if ($clase === (new Tarea)->getMorphClass()) {
            return Tarea::find($actualizacion->actualizable_id)?->planesAccion
                ->map(fn (PlanAccion $plan) => [PlanAccion::class, $plan->id])->values()->all() ?? [];
        }

        $elementos = [[$clase, (int) $actualizacion->actualizable_id]];

        foreach ($actualizacion->data['relaciones'] ?? [] as $relacion => $ops) {
            [$claseInversa] = (self::RELACIONES[$clase] ?? [])[$relacion] ?? [null];
            // La tarea ya no tiene revisión propia (D-091): sus firmas viejas no se reabren.
            if (! in_array($claseInversa, self::CLASES, true)) {
                continue;
            }
            $ids = [...self::ids($ops['sync'] ?? []), ...self::ids($ops['attach'] ?? []), ...self::ids($ops['agregar'] ?? []), ...self::ids($ops['detach'] ?? [])];
            foreach (array_unique($ids) as $id) {
                $elementos[] = [$claseInversa, $id];
            }
        }

        return $elementos;
    }

    /**
     * Copia del elemento como quedaría al aplicar sus propuestas validadas
     * pendientes: campos propuestos y conteos de relaciones recalculados con las
     * operaciones de las propuestas propias y de las del otro lado de cada
     * relación. Null si no tiene ninguna que lo toque.
     */
    private function proyectar(Model $elemento): ?Model
    {
        $this->propuestas ??= $this->cargarPropuestas();
        $clave = $elemento->getMorphClass().'#'.$elemento->getKey();
        $propias = $this->propuestas['propias'][$clave] ?? [];
        $inversas = $this->propuestas['inversas'][$clave] ?? [];

        if ($propias === [] && $inversas === []) {
            return null;
        }

        $proyectado = clone $elemento;

        foreach ($propias as $data) {
            $proyectado->forceFill($data['campos'] ?? []);
        }

        foreach (self::RELACIONES[$elemento::class] as $relacion => $inversa) {
            $propiasDeRelacion = array_filter(array_map(fn ($d) => $d['relaciones'][$relacion] ?? null, $propias));
            $inversasDeRelacion = $inversas[$relacion] ?? [];

            if ($propiasDeRelacion === [] && $inversasDeRelacion === []) {
                continue;
            }

            // Del plan cuentan sólo las tareas vigentes, igual que en consulta().
            $ids = collect($relacion === 'tareas'
                ? $elemento->tareas()->where('tareas.estado_id', '!=', Estado::borrado()?->id)->pluck('tareas.id')
                : $elemento->$relacion()->allRelatedIds())->map(fn ($id) => (int) $id);

            foreach ($propiasDeRelacion as $ops) {
                if (isset($ops['sync'])) {
                    $ids = collect(self::ids($ops['sync']));
                }
                $ids = $ids->merge(self::ids($ops['attach'] ?? []))->merge(self::ids($ops['agregar'] ?? []))
                    ->diff(self::ids($ops['detach'] ?? []));
            }
            foreach ($inversasDeRelacion as [$id, $agrega]) {
                $ids = $agrega ? $ids->push($id) : $ids->reject(fn ($otro) => $otro === $id);
            }

            $proyectado->setAttribute(Str::snake($relacion).'_count', $ids->unique()->count());
        }

        return $proyectado;
    }

    /**
     * Una sola consulta con todas las propuestas validadas que esperan al
     * comité, indexadas por elemento ('propias') y por el elemento del otro lado
     * de cada relación que tocan ('inversas', [id del origen, agrega?]).
     */
    private function cargarPropuestas(): array
    {
        $indice = ['propias' => [], 'inversas' => []];

        $pendientes = Actualizacion::query()->propuestasPendientes()
            ->whereIn('estado_id', array_filter([Estado::validado()?->id, $this->contarBorradores ? Estado::borrador()?->id : null]))
            ->orderBy('created_at')
            ->get(['id', 'actualizable_type', 'actualizable_id', 'data']);

        foreach ($pendientes as $propuesta) {
            $data = $propuesta->data;
            $indice['propias'][$propuesta->actualizable_type.'#'.$propuesta->actualizable_id][] = $data;

            foreach ($data['relaciones'] ?? [] as $relacion => $ops) {
                [$claseInversa, $relacionInversa] = (self::RELACIONES[$propuesta->actualizable_type] ?? [])[$relacion] ?? [null, null];
                if (! $claseInversa) {
                    continue;
                }
                $origen = (int) $propuesta->actualizable_id;
                $agregados = [...self::ids($ops['sync'] ?? []), ...self::ids($ops['attach'] ?? []), ...self::ids($ops['agregar'] ?? [])];
                foreach ($agregados as $id) {
                    $indice['inversas'][(new $claseInversa)->getMorphClass().'#'.$id][$relacionInversa][] = [$origen, true];
                }
                foreach (self::ids($ops['detach'] ?? []) as $id) {
                    $indice['inversas'][(new $claseInversa)->getMorphClass().'#'.$id][$relacionInversa][] = [$origen, false];
                }
            }
        }

        return $indice;
    }

    /** Ids de una operación: lista de ids (sync, detach) o [id => pivot] (agregar). */
    private static function ids(array $ops): array
    {
        return array_map('intval', array_is_list($ops) ? $ops : array_keys($ops));
    }

    private function reglas(Model $elemento): array
    {
        $hallazgos = [
            ...(! $elemento->area_id ? [$this->error('sin_area', 'No tiene área asignada: ninguna gerencia puede firmarlo.')] : []),
            // El responsable del riesgo se deriva de su gerencia (D-077): no hay nada que cargar en él.
            ...(! $elemento instanceof Riesgo && ! $elemento->user_id ? [$this->advertencia('sin_responsable', 'No tiene responsable.')] : []),
        ];

        return [...$hallazgos, ...match (true) {
            $elemento instanceof Riesgo => $this->riesgo($elemento),
            $elemento instanceof Control => $this->control($elemento),
            $elemento instanceof Objetivo => $this->objetivo($elemento),
            $elemento instanceof PlanAccion => $this->plan($elemento),
        }];
    }

    /** True si alguna inconsistencia es un error, que bloquea la firma. */
    public static function tieneErrores(array $hallazgos): bool
    {
        return collect($hallazgos)->contains('severidad', self::ERROR);
    }

    private function riesgo(Riesgo $riesgo): array
    {
        $hallazgos = [];

        if ($riesgo->objetivos_count === 0) {
            $hallazgos[] = $this->error('sin_objetivo', 'No tiene objetivos asociados.');
        }
        if ($riesgo->respuesta === RespuestaRiesgo::Mitigar && $riesgo->planes_accion_count === 0) {
            $hallazgos[] = $this->error('mitigar_sin_plan', 'La respuesta es Reducir/Mitigar pero no tiene plan de acción.');
        }
        if ($riesgo->respuesta?->exigeFundamento() && blank($riesgo->fundamento)) {
            $hallazgos[] = $this->error('sin_fundamento', "La respuesta {$riesgo->respuesta->label()} exige fundamento y no lo tiene.");
        }
        // La carga inicial llega sin respuestas: todo riesgo tiene que pasar por el
        // wizard antes de firmarse (D-046). Un recálculo validado lo deja en curso.
        if (($riesgo->evaluacion['metodo'] ?? null) !== $riesgo->metodoEvaluacion()->value) {
            $hallazgos[] = $this->error('sin_evaluacion', 'No tiene evaluación vigente: hay que recalcular impacto y probabilidad.');
        }
        if ($riesgo->controles_count === 0) {
            $hallazgos[] = $this->advertencia('sin_controles', 'No tiene controles asociados.');
        }

        return $hallazgos;
    }

    private function control(Control $control): array
    {
        $hallazgos = [];

        // D-051: sin cuestionario conserva su número viejo, pero no se puede validar.
        // Obligatorio desde D-094: el valor del control sale del cuestionario (por eso
        // tampoco se advierte un control que mitiga 0: es lo que dio el cuestionario).
        if ($control->evaluacion === null) {
            $hallazgos[] = $this->error('sin_cuestionario', 'Falta contestar el cuestionario del control.');
        }
        // D-060: sin eje cuenta como «ambos»; obligatorio desde D-094.
        if ($control->eje === null) {
            $hallazgos[] = $this->error('sin_eje', 'Falta definir qué eje del riesgo mitiga el control.');
        }
        if ($control->riesgos_count === 0) {
            $hallazgos[] = $this->advertencia('sin_riesgos', 'No mitiga ningún riesgo.');
        }

        return $hallazgos;
    }

    private function objetivo(Objetivo $objetivo): array
    {
        $hallazgos = [];

        // Sin riesgos no se firma (D-055), salvo un PEIS: sus riesgos le llegan por
        // los objetivos que le contribuyen.
        if ($objetivo->riesgos_count === 0 && ! $objetivo->es_peis) {
            $hallazgos[] = $this->error('sin_riesgos', 'No tiene riesgos asociados.');
        }

        return $hallazgos;
    }

    private function plan(PlanAccion $plan): array
    {
        $hallazgos = [];

        if ($plan->riesgos_count === 0) {
            $hallazgos[] = $this->advertencia('sin_riesgos', 'No tiene riesgos asociados.');
        }
        if ($plan->tareas_count === 0) {
            $hallazgos[] = $this->advertencia('sin_tareas', 'No tiene tareas.');
        }
        // Sin estimación el plan no mitiga nada (D-050): así se ven los planes
        // anteriores a la valoración, que pasaron a descontar 0. Obligatorio desde D-094.
        if ($plan->evaluacion_estimada === null) {
            $hallazgos[] = $this->error('sin_valor', 'No tiene el valor estimado: no descuenta del residual de sus riesgos.');
        }

        // Las tareas se revisan con su plan (D-091). La fecha es obligatoria (D-094):
        // se carga en la ficha de cada tarea, así que una tarea con una fecha propuesta
        // pendiente cuenta como arreglo en curso del plan (proyectar() no la ve: sólo
        // mira los campos y relaciones del plan).
        $sinFecha = $plan->tareas->filter(fn (Tarea $t) => ! $t->fecha);
        [$conFechaPropuesta, $faltan] = $sinFecha->partition(fn (Tarea $t) => $this->tieneFechaPropuesta($t));
        if ($faltan->isNotEmpty()) {
            $hallazgos[] = $this->error('tareas_sin_fecha', self::listaTareas($faltan, 'sin fecha', 'sin fecha').'.');
        } elseif ($conFechaPropuesta->isNotEmpty()) {
            $hallazgos[] = ['codigo' => 'tareas_sin_fecha', 'severidad' => self::EN_CURSO,
                'mensaje' => self::listaTareas($conFechaPropuesta, 'sin fecha', 'sin fecha').'. Tienen una fecha propuesta que espera al comité.'];
        }
        $vencidas = $plan->tareas->filter(fn (Tarea $t) => $t->fecha && $t->fecha->isPast() && ! $t->fecha->isToday() && $t->porcentaje_avance < 100);
        if ($vencidas->isNotEmpty()) {
            $hallazgos[] = $this->advertencia('tareas_vencidas', self::listaTareas($vencidas, 'vencida sin terminar', 'vencidas sin terminar').'.');
        }

        return $hallazgos;
    }

    /**
     * Si la tarea tiene una propuesta de fecha pendiente (validada, o también en
     * borrador en la vista previa de "Validar y firmar").
     * Test: una_fecha_propuesta_en_la_tarea_deja_al_plan_en_curso.
     */
    private function tieneFechaPropuesta(Tarea $tarea): bool
    {
        $this->propuestas ??= $this->cargarPropuestas();

        return collect($this->propuestas['propias'][$tarea->getMorphClass().'#'.$tarea->getKey()] ?? [])
            ->contains(fn ($data) => filled($data['diff']['campos']['fecha']['despues'] ?? null));
    }

    /** "2 tareas sin fecha: «A», «B»". */
    private static function listaTareas(Collection $tareas, string $singular, string $plural): string
    {
        $cuantas = $tareas->count() === 1 ? "1 tarea {$singular}" : "{$tareas->count()} tareas {$plural}";

        return "{$cuantas}: ".$tareas->map(fn (Tarea $t) => "«{$t->nombre}»")->join(', ');
    }

    private function error(string $codigo, string $mensaje): array
    {
        return ['codigo' => $codigo, 'severidad' => self::ERROR, 'mensaje' => $mensaje];
    }

    private function advertencia(string $codigo, string $mensaje): array
    {
        return ['codigo' => $codigo, 'severidad' => self::ADVERTENCIA, 'mensaje' => $mensaje];
    }
}
