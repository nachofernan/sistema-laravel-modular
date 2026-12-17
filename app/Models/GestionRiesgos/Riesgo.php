<?php

namespace App\Models\GestionRiesgos;

use App\Enums\GestionRiesgos\Condicion;
use App\Enums\GestionRiesgos\MetodoEvaluacion;
use App\Enums\GestionRiesgos\Responsabilidad;
use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Enums\GestionRiesgos\Temporalidad;
use App\Models\Concerns\HasVisibilityScope;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Riesgo. Tres escalones de valor (D-088): `valor_total` (inherente) = impacto +
 * probabilidad; `valor_residual` descuenta los controles aprobados;
 * `valor_gestionado` además descuenta los planes aprobados. Las
 * `clasificacion_*` traducen esos valores a bajo/moderado/critico (ver clasificacion()). `respuesta` es la
 * estrategia frente al riesgo (mitigar/evitar/compartir/aceptar, ver
 * RespuestaRiesgo) y `fundamento` justifica esa elección: es obligatorio sólo
 * para compartir y aceptar (ver RespuestaRiesgo::exigenFundamento()).
 * Ciclo de vida de estado borrador → validado → aprobado/borrado.
 */
class Riesgo extends Model implements HasMedia
{
    use HasFactory, HasVisibilityScope, InteractsWithMedia, SoftDeletes;

    protected $connection = 'gestionriesgos';

    protected $table = 'riesgos';

    protected $fillable = [
        'nombre',
        'descripcion',
        'impacto',
        'probabilidad',
        'evaluacion',
        'temporalidad',
        'condicion',
        'responsabilidad',
        'mayor_criticidad',
        'respuesta',
        'fundamento',
        'fundamento_dimension',
        'tipo_riesgo_id',
        'estado_id',
        'interno',
        'user_id',
        'area_id',
        'validado_por_id',
        'validado_en',
        'aprobado_por_id',
        'aprobado_en',
        'rechazado_por_id',
        'rechazado_en',
    ];

    protected $casts = [
        'respuesta' => RespuestaRiesgo::class,
        'evaluacion' => 'array',
        'interno' => 'boolean',
        // Sólo la pone CargaInicialSeeder (D-102): fuera de $fillable, ninguna propuesta la toca.
        'carga_inicial' => 'boolean',
        'temporalidad' => Temporalidad::class,
        'condicion' => Condicion::class,
        'responsabilidad' => Responsabilidad::class,
        'validado_en' => 'datetime',
        'aprobado_en' => 'datetime',
        'rechazado_en' => 'datetime',
    ];

    protected $appends = ['valor_total', 'valor_residual', 'valor_gestionado', 'clasificacion_total', 'clasificacion_residual', 'clasificacion_gestionado'];

    // -------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------

    public function tipoRiesgo(): BelongsTo
    {
        return $this->belongsTo(TipoRiesgo::class, 'tipo_riesgo_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    protected static function booted()
    {
        // Requiere que exista el estado "borrador" (ver EstadoRiesgoSeeder).
        static::creating(function ($riesgo) {
            if (! $riesgo->estado_id) {
                $borrador = Estado::borrador();
                if ($borrador) {
                    $riesgo->estado_id = $borrador->id;
                }
            }
        });
    }

    /**
     * Sesgo gerencial para paneles y listados de situación: cada usuario ve sólo
     * los riesgos de su gerencia y sub-áreas (la cascada del organigrama sobre
     * area_id), nunca los de gerencias hermanas o primas. El comité y
     * GestionRiesgos/Admin ven todo (User::veTodasLasAreas()). A diferencia de
     * scopeVisiblePara(), NO trata lo aprobado/validado como público a toda la
     * organización —eso rompería el sesgo mostrando otras gerencias— y NO filtra
     * por estado: quien consume decide qué estados incluir. Estrenado como criterio
     * en la pantalla de Vencimientos; acá se extrae reusable para el PanelRiesgos.
     */
    public function scopeDeCascadaArea(Builder $query, User $user): Builder
    {
        if ($user->veTodasLasAreas()) {
            return $query;
        }

        $ids = $user->idsSubarbolPropio();

        return $query->whereIn('area_id', $ids);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function validadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validado_por_id');
    }

    public function aprobadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobado_por_id');
    }

    public function rechazadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rechazado_por_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Responsable del riesgo (D-077): el gerente de la gerencia de su área. Se deriva, no se
     * guarda: si cambia el área o el gerente, cambia solo. `user_id` es quien lo registró.
     * Null si no hay área, gerencia o gerente definido. Para listados, ver responsablesPorArea().
     * Tests: el_responsable_de_un_riesgo_es_el_gerente_de_su_gerencia,
     * si_el_riesgo_cambia_de_area_cambia_su_responsable,
     * sin_gerente_definido_el_riesgo_queda_sin_responsable.
     */
    public function responsable(): ?User
    {
        return $this->area?->gerencia()?->gerente();
    }

    /**
     * El responsable de cada área de una colección de riesgos (area_id => User|null), resolviendo
     * una vez por área y una vez por gerencia.
     *
     * @param  iterable<Riesgo>  $riesgos
     * @return array<int, User|null>
     */
    public static function responsablesPorArea(iterable $riesgos): array
    {
        $porGerencia = [];
        $porArea = [];
        foreach ($riesgos as $riesgo) {
            if (! $riesgo->area || array_key_exists($riesgo->area_id, $porArea)) {
                continue;
            }
            $gerencia = $riesgo->area->gerencia();
            if ($gerencia && ! array_key_exists($gerencia->id, $porGerencia)) {
                $porGerencia[$gerencia->id] = $gerencia->gerente();
            }
            $porArea[$riesgo->area_id] = $gerencia ? $porGerencia[$gerencia->id] : null;
        }

        return $porArea;
    }

    /**
     * Motivo por el que $user no puede recalcular impacto/probabilidad ahora mismo
     * (null si puede). Disponible en cualquier estado, y nunca para el comité
     * (su rol es aprobar, no reevaluar impacto/probabilidad). Sobre un aprobado
     * el recálculo es una propuesta que se aplica recién cuando la aprueba el
     * comité (D-046). Lo consultan RiesgoController::recalcular()/recalcularStore()
     * como bloqueo real, y las vistas para no ofrecer el link. Cubierto por
     * el_recalculo_de_un_riesgo_aprobado_queda_como_propuesta_hasta_que_aprueba_el_comite y
     * el_comite_no_puede_recalcular_ni_siquiera_en_borrador.
     */
    public function motivoBloqueoRecalculo(User $user): ?string
    {
        if ($user->esComite() && ! $user->actuaComoResponsablePrimarioEn($this->area_id)) {
            return 'El comité no puede recalcular impacto y probabilidad.';
        }

        return null;
    }

    /**
     * Motivo por el que el riesgo no se puede eliminar (null si se puede, D-047): la
     * eliminación por propuesta es sólo para lo aprobado. Borrador y validado se
     * sacan con el rechazo con motivo (D-031). Se revisa al proponer
     * (RiesgoPolicy::delete()) y al aplicar (Actualizacion::aplicarEliminacion()).
     */
    public function motivoBloqueoEliminacion(): ?string
    {
        return $this->estado?->nombre === 'aprobado' ? null : 'Sólo se elimina un riesgo aprobado.';
    }

    /**
     * Controles y planes del riesgo que se ofrecen para eliminar junto con él
     * (D-047). Sólo se pueden elegir los que $user puede eliminar, están aprobados,
     * no se asocian a otro riesgo vigente y no tienen ya una eliminación
     * pendiente. Los demás vienen con el motivo, para mostrarlos deshabilitados.
     * Cada plan trae las tareas que caerían con él. Lo consumen show() (modal) y
     * proponerEliminacion() (que valida contra los seleccionables).
     * Tests: solo_se_ofrecen_los_controles_y_planes_de_una_sola_asociacion,
     * no_se_puede_colar_un_control_compartido.
     *
     * @return array{controles: list<array>, planes: list<array>}
     */
    public function dependientesEliminables(User $user): array
    {
        $borrado = Estado::borrado()->id;
        $describir = function (Model $elemento) use ($user): array {
            $motivo = $elemento->motivoBloqueoEliminacion($this->id)
                ?? (Actualizacion::eliminacionPendienteDe($elemento) ? 'Ya tiene una eliminación propuesta.' : null)
                ?? (! $user->can('proponerEliminacion', $elemento) ? 'No lo gestionás.' : null);

            return ['id' => $elemento->id, 'nombre' => $elemento->nombre, 'seleccionable' => $motivo === null, 'motivo' => $motivo];
        };

        return [
            'controles' => $this->controles()->with('estado')->where('controles.estado_id', '!=', $borrado)->orderBy('nombre')->get()
                ->map($describir)->values()->all(),
            'planes' => $this->planesAccion()->with('estado')->where('planes_accion.estado_id', '!=', $borrado)->orderBy('nombre')->get()
                ->map(fn (PlanAccion $plan) => $describir($plan) + [
                    'tareas' => $plan->tareasQueCaen()->pluck('nombre')->all(),
                ])->values()->all(),
        ];
    }

    /** Sedes a las que corresponde el riesgo (al menos una, D-029). Informativa: no da acceso. */
    public function sedes(): BelongsToMany
    {
        return $this->belongsToMany(Sede::class, 'riesgo_sede')->withTimestamps();
    }

    /** Dimensiones del riesgo (al menos una, D-032). Informativa: no da acceso ni cambia el valor. */
    public function dimensiones(): BelongsToMany
    {
        return $this->belongsToMany(Dimension::class, 'dimension_riesgo')->withTimestamps();
    }

    public function controles(): BelongsToMany
    {
        return $this->belongsToMany(Control::class, 'control_riesgo')
            ->using(ControlRiesgo::class)
            ->withPivot('efectividad')
            ->withTimestamps();
    }

    public function objetivos(): BelongsToMany
    {
        return $this->belongsToMany(Objetivo::class, 'objetivo_riesgo')
            ->withTimestamps();
    }

    public function actualizaciones(): MorphMany
    {
        return $this->morphMany(Actualizacion::class, 'actualizable')->latest('created_at');
    }

    // Firmas de la revisión de la carga inicial (D-024) ante la gerencia del riesgo.
    public function revisionesIniciales(): MorphMany
    {
        return $this->morphMany(RevisionInicial::class, 'revisable');
    }

    public function planesAccion(): BelongsToMany
    {
        return $this->belongsToMany(PlanAccion::class, 'plan_accion_riesgo')
            ->withTimestamps();
    }

    // -------------------------------------------------------
    // Accessors
    // -------------------------------------------------------

    public function getValorTotalAttribute(): int
    {
        return $this->impacto + $this->probabilidad;
    }

    /**
     * Riesgo residual (D-088): el inherente (valor_total) menos lo que mitigan sólo
     * los controles aprobados, por eje (reduccionControlesPorEje()). Los planes no
     * entran: bajan el gestionado. Nunca baja de 1 (pisoResidual(), D-080). Consumir
     * con `controles.estado` eager-loaded.
     * Tests: el_residual_solo_descuenta_controles_y_el_gestionado_suma_los_planes,
     * el_valor_residual_nunca_baja_de_uno.
     */
    public function getValorResidualAttribute(): int
    {
        return static::pisoResidual($this->valor_total - $this->mitigacion_controles);
    }

    /**
     * Riesgo gestionado (D-088): el residual menos lo que mitigan los planes aprobados,
     * por eje y sobre lo que dejaron los controles, en proporción a su avance (D-037).
     * Sin planes es igual al residual. Nunca baja de 1. Consumir con `controles.estado`,
     * `planesAccion.estado` y `planesAccion.tareas.estado` eager-loaded.
     * Tests: los_planes_mitigan_sobre_lo_que_dejaron_los_controles_en_cada_eje,
     * sin_plan_el_gestionado_es_igual_al_residual, el_gestionado_nunca_baja_de_uno.
     */
    public function getValorGestionadoAttribute(): int
    {
        return static::pisoResidual($this->valor_total - $this->mitigacion_controles - $this->mitigacion_planes);
    }

    /** Lo menos que vale un residual: por más que se mitigue, un riesgo no llega a 0 (D-080). */
    public const RESIDUAL_MINIMO = 1;

    /**
     * Regla única del piso del residual (D-080): sin mitigación el riesgo vale al menos 2 (1 + 1,
     * D-076); controles y planes lo pueden bajar hasta 1, nunca a 0. La usan los residuales oficial
     * y proyectado y las previews de GestionControles y GestionPlanes.
     * Tests: el_valor_residual_nunca_baja_de_uno, la_preview_de_controles_tampoco_baja_de_uno.
     */
    public static function pisoResidual(int $valor): int
    {
        return max(self::RESIDUAL_MINIMO, $valor);
    }

    /** Plazo, en meses, en el que un riesgo de cada nivel residual debería tener su plan terminado (D-081). */
    public const PLAZO_COBERTURA = ['critico' => 6, 'moderado' => 12];

    /**
     * Aviso de cobertura de la ficha (D-081), medido sobre la clasificación residual: un
     * riesgo crítico o moderado tiene que tener un plan que termine dentro de su plazo
     * (PLAZO_COBERTURA). Cuentan los planes validados o aprobados (como Reporte::situacionPlan()),
     * y "termina" es PlanAccion::finalizacion. Avisa, en este orden: un plan que termina pasado el
     * plazo; ninguno dentro del plazo porque alguno no tiene fecha (sin tareas o con las pendientes
     * sin fecha); todos ya terminados y el riesgo sigue alto; o sin plan. null si está cubierto.
     * Consumir con el mismo eager loading que valor_residual.
     * Tests: la_advertencia_de_cobertura_sigue_el_nivel_y_el_plazo_del_plan,
     * un_plan_terminado_que_deja_bajo_el_gestionado_no_avisa.
     */
    public function advertenciaCobertura(): ?string
    {
        $nivel = $this->clasificacion_residual['etiqueta'];
        $meses = self::PLAZO_COBERTURA[$nivel] ?? null;
        if ($meses === null) {
            return null;
        }

        $nombreNivel = $nivel === 'critico' ? 'crítico' : 'moderado';
        $plazo = $meses === 12 ? 'un año' : "{$meses} meses";
        $planes = $this->planesAccion->filter(fn ($plan) => in_array($plan->estado?->nombre, ['validado', 'aprobado']));

        if ($planes->isEmpty()) {
            return "Riesgo {$nombreNivel} sin plan de acción: debería tener uno que termine dentro de {$plazo}.";
        }

        $limite = now()->startOfDay()->addMonths($meses);
        $tardio = $planes
            ->filter(fn ($plan) => $plan->finalizacion?->gt($limite))
            ->sortByDesc(fn ($plan) => $plan->finalizacion)
            ->first();
        if ($tardio) {
            return "Riesgo {$nombreNivel} con un plan que termina en más de {$plazo}: «{$tardio->nombre}» termina el {$tardio->finalizacion->format('d/m/Y')}.";
        }
        if ($planes->contains(fn ($plan) => $plan->finalizacion !== null)) {
            return null;
        }

        // Ningún plan tiene fecha de finalización: o no la tiene (sin tareas, o pendientes sin
        // fecha), o ya terminó todas sus tareas y el riesgo igual sigue alto.
        $vivas = fn ($plan) => $plan->tareas->reject(fn ($tarea) => $tarea->estado?->nombre === 'borrado');
        $sinFecha = $planes->first(fn ($plan) => $vivas($plan)->isEmpty() || $vivas($plan)->contains(fn ($tarea) => $tarea->porcentaje_avance < 100));
        if ($sinFecha) {
            return "Riesgo {$nombreNivel} con un plan sin fecha de finalización: «{$sinFecha->nombre}» no tiene tareas pendientes con fecha.";
        }

        // Los planes bajan el gestionado, no el residual (D-088): si con ellos ya quedó bajo, está cubierto.
        if (! array_key_exists($this->clasificacion_gestionado['etiqueta'], self::PLAZO_COBERTURA)) {
            return null;
        }

        return "Riesgo {$nombreNivel} con su plan ya terminado («{$planes->first()->nombre}»): hace falta otro plan para bajarlo.";
    }

    /** Si el piso se está comiendo parte de la mitigación de los controles (para explicarlo en la cuenta). */
    public function getResidualEnPisoAttribute(): bool
    {
        return $this->valor_total - $this->mitigacion_controles < self::RESIDUAL_MINIMO;
    }

    /** Si el piso se está comiendo parte de la mitigación de controles y planes. */
    public function getGestionadoEnPisoAttribute(): bool
    {
        return $this->valor_total - $this->mitigacion_controles - $this->mitigacion_planes < self::RESIDUAL_MINIMO;
    }

    /**
     * Los controles que descuentan del residual (Control::mitiga(): los aprobados),
     * cada uno con lo que descuenta su relación con este riesgo
     * (ControlRiesgo::mitigacionEfectiva(): valor × tramo de evidencia, hacia abajo).
     *
     * @return Collection<int, array{eje:?string, valor:int}>
     */
    private function controlesQueMitigan(bool $proyectado = false): Collection
    {
        return $this->controles
            ->filter(fn ($control) => $proyectado ? $control->mitigaProyectado() : $control->mitiga())
            ->map(fn ($control) => [
                'eje' => $control->eje,
                'valor' => $control->pivot->mitigacionEfectiva((int) $control->mitigacion_default),
            ]);
    }

    /** Las reducciones por eje de los planes que descuentan del gestionado (PlanAccion::mitiga()), según su avance. */
    private function planesQueMitigan(bool $proyectado = false): Collection
    {
        return $proyectado
            ? $this->planesAccion->filter(fn ($plan) => $plan->mitigaProyectado())->map(fn ($plan) => $plan->reduccion_efectiva_proyectada)
            : $this->planesAccion->filter(fn ($plan) => $plan->mitiga())->map(fn ($plan) => $plan->reduccion_efectiva);
    }

    /**
     * Cuánto baja cada eje en cada escalón (D-088): lo que descuentan los controles y,
     * sobre lo que ellos dejaron, los planes. Lo usa la card de valor de la ficha para
     * mostrar la cuenta por eje.
     *
     * @return array{controles: array{impacto:int, probabilidad:int}, planes: array{impacto:int, probabilidad:int}}
     */
    public function desgloseEjes(bool $proyectado = false): array
    {
        $controles = $this->reduccionControlesPorEje($this->controlesQueMitigan($proyectado));

        return [
            'controles' => $controles,
            'planes' => $this->reduccionPlanesPorEje($this->planesQueMitigan($proyectado), $controles),
        ];
    }

    /**
     * Impacto y probabilidad del riesgo en cada escalón (D-088, D-089): el inherente,
     * lo que dejan los controles (residual) y lo que dejan además los planes
     * (gestionado). Sin el piso de 1 del valor total: es la posición en la matriz de
     * calor y la cuenta por eje de la ficha. Mismo eager loading que valor_gestionado.
     * Test: la_matriz_ubica_cada_riesgo_en_su_posicion_real_en_los_tres_escalones.
     *
     * @return array{inherente: array{impacto:int, probabilidad:int}, residual: array{impacto:int, probabilidad:int}, gestionado: array{impacto:int, probabilidad:int}}
     */
    public function ejesPorEscalon(): array
    {
        $desglose = $this->desgloseEjes();
        $inherente = ['impacto' => (int) $this->impacto, 'probabilidad' => (int) $this->probabilidad];
        $residual = [
            'impacto' => $inherente['impacto'] - $desglose['controles']['impacto'],
            'probabilidad' => $inherente['probabilidad'] - $desglose['controles']['probabilidad'],
        ];

        return [
            'inherente' => $inherente,
            'residual' => $residual,
            'gestionado' => [
                'impacto' => $residual['impacto'] - $desglose['planes']['impacto'],
                'probabilidad' => $residual['probabilidad'] - $desglose['planes']['probabilidad'],
            ],
        ];
    }

    /**
     * Lo que descuentan los controles aprobados, sumando los dos ejes
     * (reduccionControlesPorEje(), D-088). Es lo que separa inherente de residual.
     * Tests: el_residual_solo_descuenta_controles_y_el_gestionado_suma_los_planes,
     * la_mitigacion_efectiva_se_redondea_por_relacion.
     */
    public function getMitigacionControlesAttribute(): int
    {
        return array_sum($this->desgloseEjes()['controles']);
    }

    /**
     * Lo que descuentan los planes aprobados, sumando los dos ejes, sobre lo que
     * dejaron los controles (reduccionPlanesPorEje(), D-088). Es lo que separa
     * residual de gestionado.
     * Tests: los_planes_mitigan_sobre_lo_que_dejaron_los_controles_en_cada_eje,
     * un_plan_al_50_baja_el_gestionado_en_proporcion.
     */
    public function getMitigacionPlanesAttribute(): int
    {
        return array_sum($this->desgloseEjes()['planes']);
    }

    /**
     * Lo que mitigan $reducciones de planes en este riesgo sumando los dos ejes, con
     * tope en lo que dejaron los controles aprobados en cada eje (D-088). La usa lo
     * que muestra cada plan por riesgo (riesgos-plan). Requiere `controles.estado`.
     * Test: lo_que_muestra_un_plan_por_riesgo_respeta_lo_que_dejaron_los_controles.
     *
     * @param  iterable<array{impacto:int, probabilidad:int}>  $reducciones
     */
    public function mitigacionPorEjes(iterable $reducciones): int
    {
        return array_sum($this->reduccionPlanesPorEje($reducciones, $this->desgloseEjes()['controles']));
    }

    /**
     * Regla única de los planes por eje (D-050, D-088): suma por separado lo que
     * reducen $reducciones en impacto y en probabilidad, y cada suma no pasa de lo
     * que dejaron los controles en ese eje ($controlesPorEje, de
     * reduccionControlesPorEje()). Ej.: riesgo 6/6 con controles que bajaron 5/2, un
     * plan 2 imp / 2 prob mitiga 1 + 2 = 3.
     * Tests: los_planes_mitigan_sobre_lo_que_dejaron_los_controles_en_cada_eje,
     * un_plan_mitiga_por_eje_hasta_el_valor_de_cada_eje.
     *
     * @param  iterable<array{impacto:int, probabilidad:int}>  $reducciones
     * @param  array{impacto:int, probabilidad:int}  $controlesPorEje
     * @return array{impacto:int, probabilidad:int}
     */
    public function reduccionPlanesPorEje(iterable $reducciones, array $controlesPorEje = ['impacto' => 0, 'probabilidad' => 0]): array
    {
        $impacto = $probabilidad = 0;
        foreach ($reducciones as $r) {
            $impacto += $r['impacto'];
            $probabilidad += $r['probabilidad'];
        }

        return [
            'impacto' => min(max(0, (int) $this->impacto - $controlesPorEje['impacto']), $impacto),
            'probabilidad' => min(max(0, (int) $this->probabilidad - $controlesPorEje['probabilidad']), $probabilidad),
        ];
    }

    /**
     * Regla única de los controles por eje (D-088, reemplaza la de D-060): los de
     * impacto o probabilidad suman su valor entero en su eje; los de «ambos» o sin
     * eje suman la mitad hacia abajo en cada eje, control por control (5 → 2 y 2).
     * Cada eje no pasa del impacto o la probabilidad del riesgo. La usan los
     * accessors oficial y proyectado y las previews de GestionControles y GestionPlanes.
     * Tests: un_control_de_ambos_mitiga_la_mitad_hacia_abajo_en_cada_eje,
     * un_control_de_impacto_no_mitiga_mas_que_el_impacto_del_riesgo.
     *
     * @param  iterable<array{eje:?string, valor:int}>  $controles
     * @return array{impacto:int, probabilidad:int}
     */
    public function reduccionControlesPorEje(iterable $controles): array
    {
        $impacto = $probabilidad = 0;
        foreach ($controles as $c) {
            if ($c['eje'] === 'impacto') {
                $impacto += $c['valor'];
            } elseif ($c['eje'] === 'probabilidad') {
                $probabilidad += $c['valor'];
            } else {
                $impacto += intdiv($c['valor'], 2);
                $probabilidad += intdiv($c['valor'], 2);
            }
        }

        return [
            'impacto' => min((int) $this->impacto, $impacto),
            'probabilidad' => min((int) $this->probabilidad, $probabilidad),
        ];
    }

    /**
     * Residual y gestionado proyectados de un borrador interno (D-044): igual que los
     * oficiales, pero también descuentan los controles y planes en borrador con flag (y
     * un plan cuenta también sus tareas internas). No reemplazan a los oficiales: sólo
     * los muestran los elementos internos y el panel interno. Mismo eager loading.
     * Tests: el_residual_proyectado_suma_lo_aprobado_y_lo_interno,
     * un_borrador_sin_flag_o_un_validado_no_proyectan,
     * la_proyeccion_no_cambia_el_residual_oficial.
     */
    public function getValorResidualProyectadoAttribute(): int
    {
        return static::pisoResidual($this->valor_total - $this->mitigacion_controles_proyectada);
    }

    /** Ver getValorResidualProyectadoAttribute(). */
    public function getValorGestionadoProyectadoAttribute(): int
    {
        return static::pisoResidual($this->valor_total - $this->mitigacion_controles_proyectada - $this->mitigacion_planes_proyectada);
    }

    /** Ver getValorResidualProyectadoAttribute() y Control::mitigaProyectado(). */
    public function getMitigacionControlesProyectadaAttribute(): int
    {
        return array_sum($this->desgloseEjes(proyectado: true)['controles']);
    }

    /** Ver getValorResidualProyectadoAttribute() y PlanAccion::reduccion_efectiva_proyectada. */
    public function getMitigacionPlanesProyectadaAttribute(): int
    {
        return array_sum($this->desgloseEjes(proyectado: true)['planes']);
    }

    /**
     * Devuelve ['etiqueta' => 'bajo|moderado|critico', 'color' => 'verde|amarillo|rojo']
     * para cualquier valor numérico de riesgo (0-20).
     */
    public static function clasificacion(int $valor): array
    {
        if ($valor <= 9) {
            return ['etiqueta' => 'bajo', 'color' => 'verde'];
        }

        if ($valor <= 13) {
            return ['etiqueta' => 'moderado', 'color' => 'amarillo'];
        }

        return ['etiqueta' => 'critico', 'color' => 'rojo'];
    }

    public function getClasificacionTotalAttribute(): array
    {
        return static::clasificacion($this->valor_total);
    }

    public function getClasificacionResidualAttribute(): array
    {
        return static::clasificacion($this->valor_residual);
    }

    public function getClasificacionGestionadoAttribute(): array
    {
        return static::clasificacion($this->valor_gestionado);
    }

    /**
     * Prerequisitos duros para pasar a "validado", más allá de la cascada de
     * ValidacionMasivaService: al menos un objetivo asociado que ya esté
     * validado (o aprobado), y si la respuesta es mitigar, al menos un plan de
     * acción también validado (o aprobado) — a ninguno de los dos alcanza con
     * que exista, porque un objetivo o un plan en borrador no son un respaldo
     * creíble. Devuelve los motivos de bloqueo (vacío si puede validarse).
     * Usado por RiesgoController::validar() y por
     * ValidacionMasivaService::ejecutar().
     */
    public function motivosBloqueoValidacion(): array
    {
        $motivos = [];

        $objetivos = $this->objetivos()->with('estado')->get();

        if ($objetivos->isEmpty()) {
            $motivos[] = 'El riesgo debe tener al menos un objetivo asociado para poder enviarse a comité.';
        } elseif (! $objetivos->contains(fn ($objetivo) => in_array($objetivo->estado?->nombre, ['validado', 'aprobado']))) {
            $motivos[] = 'El objetivo asociado debe estar enviado a comité (o aprobado) para poder enviar este riesgo.';
        }

        if ($this->respuesta === RespuestaRiesgo::Mitigar) {
            $planes = $this->planesAccion()->with('estado')->get();

            if ($planes->isEmpty()) {
                $motivos[] = 'Un riesgo con respuesta "Reducir/Mitigar" debe tener al menos un plan de acción asociado para poder enviarse a comité.';
            } elseif (! $planes->contains(fn ($plan) => in_array($plan->estado?->nombre, ['validado', 'aprobado']))) {
                $motivos[] = 'El plan de acción asociado debe estar enviado a comité (o aprobado) para poder enviar este riesgo.';
            }
        }

        return $motivos;
    }

    /**
     * Prerequisito duro para pasar a "aprobado": al menos uno de los objetivos
     * asociados debe estar aprobado, y si la respuesta es mitigar, al menos uno
     * de los planes de acción también — la misma exigencia de
     * motivosBloqueoValidacion() pero un escalón más arriba. Devuelve los
     * motivos de bloqueo (vacío si puede aprobarse). Usado por
     * RiesgoController::aprobar() y por ValidacionMasivaService::ejecutar().
     */
    public function motivosBloqueoAprobacion(): array
    {
        $motivos = [];

        $objetivos = $this->objetivos()->with('estado')->get();

        if (! $objetivos->contains(fn ($objetivo) => $objetivo->estado?->nombre === 'aprobado')) {
            $motivos[] = 'El objetivo asociado debe estar aprobado para poder aprobar este riesgo.';
        }

        if ($this->respuesta === RespuestaRiesgo::Mitigar) {
            $planes = $this->planesAccion()->with('estado')->get();

            if (! $planes->contains(fn ($plan) => $plan->estado?->nombre === 'aprobado')) {
                $motivos[] = 'Un riesgo con respuesta "Reducir/Mitigar" debe tener su plan de acción aprobado para poder aprobarse.';
            }
        }

        return $motivos;
    }

    /**
     * Reglas de validación para `respuesta` según el tipo de riesgo elegido:
     * obligatoria siempre (ver D-012, docs/DECISIONES.md); un TipoRiesgo con
     * `restringe_respuesta` (Corrupción) además no admite
     * RespuestaRiesgo::restringidas(). Única fuente de verdad: la consumen
     * RiesgoController::store/update y GestionActualizaciones::guardar() (cambio
     * de respuesta sobre un riesgo ya validado/aprobado) para no duplicar la regla.
     *
     * @return array<int, mixed>
     */
    public static function reglaRespuesta(mixed $tipoRiesgoId): array
    {
        $reglas = ['required', Rule::enum(RespuestaRiesgo::class)];

        if (TipoRiesgo::whereKey($tipoRiesgoId)->value('restringe_respuesta')) {
            $reglas[] = Rule::notIn(array_column(RespuestaRiesgo::restringidas(), 'value'));
        }

        return $reglas;
    }

    /** Ver reglaRespuesta(): `fundamento` es obligatorio sólo para las respuestas de RespuestaRiesgo::exigenFundamento(). */
    public static function reglaFundamento(): array
    {
        $exigen = array_column(RespuestaRiesgo::exigenFundamento(), 'value');

        return ['nullable', 'string', 'required_if:respuesta,'.implode(',', $exigen)];
    }

    /**
     * Con dos o más dimensiones hay que fundamentar por qué (D-032); con una sola
     * el fundamento no aplica. La consumen RiesgoController y FichaRiesgo.
     * Test: con_dos_dimensiones_el_fundamento_es_obligatorio.
     */
    public static function reglaFundamentoDimension(array $dimensiones): array
    {
        return ['nullable', 'string', Rule::requiredIf(count($dimensiones) >= 2)];
    }

    public const MENSAJE_CRUCE_TIPO = 'No se puede cambiar entre un tipo ambiental y uno que no lo es: se evalúan con cuestionarios distintos.';

    /** Método con el que se evalúa: lo define su tipo (D-043). */
    public function metodoEvaluacion(): MetodoEvaluacion
    {
        return $this->tipoRiesgo?->metodo_evaluacion ?? MetodoEvaluacion::Clasica;
    }

    /**
     * Regla para cambiar el tipo de un riesgo existente: el tipo nuevo tiene que
     * usar el mismo método de evaluación que el actual. Si no, impacto y
     * probabilidad quedarían calculados con el wizard equivocado (D-043). La
     * consumen RiesgoController::update(), FichaRiesgo::guardar() y
     * GestionActualizaciones::guardar().
     * Tests: no_se_puede_pasar_un_riesgo_clasico_a_ambiental_desde_el_borrador,
     * no_se_puede_sacar_un_riesgo_de_ambiental_desde_la_ficha,
     * no_se_puede_proponer_cruzar_a_ambiental_desde_actualizaciones,
     * el_tipo_sigue_cambiando_libre_entre_tipos_clasicos.
     */
    public function reglaTipoRiesgo(): array
    {
        $mismoMetodo = TipoRiesgo::where('metodo_evaluacion', $this->metodoEvaluacion()->value)->pluck('id')->all();

        return [
            'exists:gestionriesgos.tipos_riesgo,id',
            Rule::in($mismoMetodo),
            // Con objetivos PEIS asociados, el tipo nuevo también tiene que admitirlos (D-054).
            function (string $atributo, mixed $valor, Closure $fallar) {
                if ($this->tienePeis() && ! TipoRiesgo::whereKey($valor)->value('es_integridad')) {
                    $fallar(self::MENSAJE_TIPO_CON_PEIS);
                }
            },
        ];
    }

    public const MENSAJE_TIPO_CON_PEIS = 'El riesgo tiene objetivos PEIS asociados y el tipo elegido no los admite: primero hay que quitarlos.';

    public const MENSAJE_PEIS_NO_ADMITIDO = 'Los objetivos PEIS sólo se asocian a riesgos de Corrupción.';

    /**
     * Si el riesgo es de integridad: lo define su tipo (`es_integridad`, hoy sólo
     * Corrupción; D-054, D-069). Sólo estos admiten objetivos PEIS (GestionObjetivos:
     * modal, agregar() y guardar(); reglaTipoRiesgo()) y reciben propuestas de planes
     * del Unidad de Integridad (User::puedeAsesorarEnIntegridad()).
     * Tests: un_riesgo_de_corrupcion_asocia_un_objetivo_peis,
     * un_riesgo_que_no_es_de_corrupcion_no_puede_asociar_un_peis.
     */
    public function esDeIntegridad(): bool
    {
        return (bool) $this->tipoRiesgo?->es_integridad;
    }

    /** Si tiene asociado algún objetivo PEIS no rechazado (los rechazados quedan en limbo). */
    public function tienePeis(): bool
    {
        return $this->objetivos()
            ->where('objetivos.es_peis', true)
            ->whereNot('objetivos.estado_id', Estado::borrado()->id)
            ->exists();
    }
}
