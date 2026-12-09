<?php

namespace App\Models\GestionRiesgos;

use App\Enums\GestionRiesgos\Condicion;
use App\Enums\GestionRiesgos\Responsabilidad;
use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Enums\GestionRiesgos\Temporalidad;
use App\Models\User;
use App\Services\GestionRiesgos\EvaluacionControl;
use App\Services\GestionRiesgos\EvaluacionPlan;
use App\Services\GestionRiesgos\EvaluacionRiesgo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Registro polimórfico (actualizable: Riesgo, Control, Objetivo, PlanAccion o
 * Tarea) de un mensaje o propuesta de cambio, con su propio ciclo de vida
 * borrador → validado → aprobado/borrado. `data` guarda los campos/relaciones
 * propuestos. Las transiciones (marcarValidada/marcarAprobada/marcarRechazada)
 * y la aplicación de esos cambios (aplicarCambios) viven acá porque hasta ahora
 * estaban duplicadas en ActualizacionController, GestionActualizaciones y
 * ValidacionMasivaService.
 */
class Actualizacion extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $connection = 'gestionriesgos';

    protected $table = 'actualizaciones';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected $fillable = [
        'user_id',
        'mensaje',
        'data',
        'estado_id',
        'validado_por_id',
        'validado_en',
        'aprobado_por_id',
        'aprobado_en',
        'reunion_comite_id',
        'comite_de_id',
        'rechazado_por_id',
        'rechazado_en',
        'motivo_rechazo',
    ];

    protected static function booted()
    {
        // Requiere que exista el estado "borrador" (ver EstadoRiesgoSeeder). Si el
        // creador pasó `estado_id` explícitamente (aunque sea null, como hace un
        // mensaje puro sin ciclo de validación: ver GestionActualizaciones::guardar()),
        // se respeta tal cual — el default sólo aplica cuando ni se mencionó la clave.
        static::creating(function ($actualizacion) {
            if (! array_key_exists('estado_id', $actualizacion->getAttributes())) {
                $borrador = Estado::borrador();
                if ($borrador) {
                    $actualizacion->estado_id = $borrador->id;
                }
            }

            // El default useCurrent() de la migración devuelve UTC en SQLite
            // (no respeta APP_TIMEZONE): se fuerza acá para que quede en
            // horario local.
            if (! $actualizacion->created_at) {
                $actualizacion->created_at = now();
            }

            // Un cambio que nace aprobado es una edición directa del comité sobre algo
            // aprobado (estadoInicialParaCambio()): queda como aprobación suya, para
            // que se le pueda cargar el comité después (D-039). Cubre todos los
            // caminos que la crean (fichas, bloques de relaciones, recalcular).
            if ((int) $actualizacion->estado_id === Estado::aprobado()?->id
                && ($actualizacion->data['tipo'] ?? null) === 'cambio'
                && ! $actualizacion->aprobado_por_id) {
                $actualizacion->aprobado_por_id = $actualizacion->user_id;
                $actualizacion->aprobado_en ??= $actualizacion->created_at;
            }
        });
    }

    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
        'validado_en' => 'datetime',
        'aprobado_en' => 'datetime',
        'rechazado_en' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('adjuntos')->useDisk('gestionriesgos');
    }

    public function actualizable(): MorphTo
    {
        return $this->morphTo();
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

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    /** Reunión del comité que dictaminó esta aprobación o este registro de comité (D-061). */
    public function reunionComite(): BelongsTo
    {
        return $this->belongsTo(ReunionComite::class);
    }

    /** Aprobación cuyo comité completa o corrige este registro de comité (D-039). */
    public function aprobacionOriginal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'comite_de_id');
    }

    /** Entradas que completan o corrigen el comité de esta aprobación (D-039). */
    public function registrosComite(): HasMany
    {
        return $this->hasMany(self::class, 'comite_de_id');
    }

    /**
     * Reglas del comité que acompaña una aprobación (D-039, D-061): la reunión, elegida
     * de las ya cargadas, es opcional salvo al cargar el comité de una aprobación hecha
     * ($obligatoria). Sólo vale una reunión de hoy o pasada, o marcada realizada (D-084): una
     * programada a futuro es el orden del día, todavía no resolvió nada (D-070). Las usan los controladores y
     * componentes que aprueban.
     * Tests: una_reunion_inexistente_se_rechaza_al_aprobar,
     * una_reunion_futura_no_aparece_en_el_select_ni_se_acepta_al_aprobar.
     */
    public static function reglasComite(string $prefijo = 'comite', bool $obligatoria = false): array
    {
        return [
            "{$prefijo}.reunion_id" => [
                $obligatoria ? 'required' : 'nullable',
                'integer',
                Rule::exists('gestionriesgos.reuniones_comite', 'id')
                    ->where(fn ($q) => $q->where(fn ($q) => $q->whereDate('fecha', '<=', today())->orWhereNotNull('realizada_en'))),
            ],
        ];
    }

    public static function mensajesComite(string $prefijo = 'comite'): array
    {
        return [
            "{$prefijo}.reunion_id.required" => 'Elegí la reunión de comité.',
            "{$prefijo}.reunion_id.integer" => 'La reunión de comité elegida no existe.',
            "{$prefijo}.reunion_id.exists" => 'La reunión de comité elegida no existe o todavía no se hizo.',
        ];
    }

    /** Pasa el comité del formulario (['reunion_id']) a columnas; vacío queda en null. */
    public static function columnasComite(?array $comite): array
    {
        return [
            'reunion_comite_id' => filled($comite['reunion_id'] ?? null) ? (int) $comite['reunion_id'] : null,
        ];
    }

    /**
     * Si es una aprobación a la que se le puede cargar el comité (D-039): la de un
     * elemento ("Aprobado por…", sin `data`) o una propuesta o edición que alguien
     * aprobó (`aprobado_por_id`). No lo son los registros de comité ni las altas o
     * cambios que quedaron aprobados de rebote al aprobarse el elemento.
     * Tests: una_edicion_directa_del_comite_queda_como_aprobacion_y_admite_comite,
     * solo_el_comite_carga_el_comite_y_solo_sobre_una_aprobacion.
     */
    public function esAprobacion(): bool
    {
        if ($this->estado?->nombre !== 'aprobado' || $this->comite_de_id !== null || ($this->data['tipo'] ?? null) === 'comite') {
            return false;
        }
        // La propagación del default de un control a sus riesgos (D-040, ya no
        // existe) era consecuencia de otra aprobación, y la reevaluación del
        // auditor (D-051) no es una aprobación del comité: ninguna admite comité.
        if (in_array($this->data['origen'] ?? null, ['default_control', 'reevaluacion_auditor'], true)) {
            return false;
        }

        return $this->aprobado_por_id !== null
            || ($this->data === null && str_starts_with($this->mensaje, 'Aprobado por'));
    }

    /**
     * Última aprobación del elemento ("Aprobado por…"). Null si se aprobó sin dejar
     * registro, como lo que cargan los seeders.
     */
    public static function ultimaAprobacionDe(Model $entidad): ?self
    {
        return $entidad->actualizaciones()
            ->reorder()
            ->with(['reunionComite', 'registrosComite.reunionComite'])
            ->where('estado_id', Estado::aprobado()->id)
            ->whereNull('data')
            ->whereNull('comite_de_id')
            ->where('mensaje', 'like', 'Aprobado por%')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Comité vigente del elemento, para su ficha (D-039): el de su última aprobación
     * o, si se aprobó sin registro, el último registro de comité suelto. Null si
     * nunca se cargó.
     * Test: el_comite_se_carga_desde_la_ficha_de_un_elemento_sin_registro_de_aprobacion.
     */
    public static function comiteVigenteDe(Model $entidad): ?ReunionComite
    {
        if ($aprobacion = static::ultimaAprobacionDe($entidad)) {
            return $aprobacion->comiteVigente();
        }

        $suelto = $entidad->actualizaciones()
            ->reorder()
            ->whereNull('comite_de_id')
            ->where('data->tipo', 'comite')
            ->orderByDesc('id')
            ->first();

        return $suelto?->reunionComite;
    }

    /**
     * Carga o corrige el comité de una aprobación con una entrada nueva (D-039,
     * historial append-only): no toca la aprobación original. Sin $aprobacion es
     * el comité de un elemento aprobado sin registro de aprobación (lo sembrado).
     * Quien llama ya autorizó con ActualizacionPolicy::registrarComite() y validó;
     * acá la reunión es obligatoria (un registro de comité vacío no dice nada).
     * Tests: una_segunda_carga_corrige_el_comite_sin_tocar_la_aprobacion,
     * el_comite_se_carga_desde_la_ficha_de_un_elemento_sin_registro_de_aprobacion.
     */
    public static function registrarComite(User $usuario, Model $entidad, ?self $aprobacion, array $comite): self
    {
        $reunion = ReunionComite::findOrFail($comite['reunion_id']);
        $de = $aprobacion ? 'la aprobación del '.$aprobacion->created_at->format('d/m/Y') : 'la aprobación';

        return $entidad->actualizaciones()->create([
            'user_id' => $usuario->id,
            'mensaje' => "Comité {$reunion->etiqueta} para {$de}",
            'estado_id' => Estado::aprobado()->id,
            'comite_de_id' => $aprobacion?->id,
            'reunion_comite_id' => $reunion->id,
            'data' => ['tipo' => 'comite'],
        ]);
    }

    /**
     * Reunión de comité que vale para esta aprobación: la del último registro que la
     * completó o corrigió y, si no hay, la propia. Null si nunca se cargó. Requiere
     * `reunionComite` y `registrosComite.reunionComite` eager-loaded para no consultar por fila.
     * Test: una_segunda_carga_corrige_el_comite_sin_tocar_la_aprobacion.
     */
    public function comiteVigente(): ?ReunionComite
    {
        $fuente = $this->registrosComite->sortByDesc('id')->first() ?? $this;

        return $fuente->reunionComite;
    }

    /**
     * Estado inicial de una propuesta de cambio según el rol de quien la crea,
     * relativo al estado de la entidad editada. Todo nace en borrador (D-072): el
     * responsable primario también, y validar es su "enviar al comité". La excepción
     * es el comité, que no propone sino que carga lo resuelto en reunión: sobre algo
     * aprobado nace aprobado (se aplica en el acto) y en cualquier otro caso validado.
     * Con rol de responsable primario y de comité (D-052), en su propio subárbol
     * ($areaId) actúa como responsable primario salvo que elija $comoComite sobre lo
     * aprobado; fuera de su subárbol sólo puede actuar como comité. Un $comoComite de
     * quien no tiene el rol se ignora. La usan registrarCambio*(), EligeRol y
     * RiesgoController::recalcularStore(), para no duplicar la regla.
     * Tests: un_responsable_primario_propone_sobre_lo_validado_y_queda_en_borrador_hasta_que_lo_valida,
     * el_comite_puro_sobre_lo_validado_sigue_aplicando_en_el_acto,
     * con_doble_rol_en_su_area_una_propuesta_nace_en_borrador,
     * con_doble_rol_establece_como_comite_y_queda_con_los_datos_del_comite.
     */
    public static function estadoInicialParaCambio(User $usuario, ?string $estadoEntidad, ?int $areaId = null, bool $comoComite = false): int
    {
        if (! $usuario->esComite()) {
            return Estado::borrador()->id;
        }

        $actuaComoComite = ! $usuario->actuaComoResponsablePrimarioEn($areaId);

        if ($estadoEntidad === 'aprobado' && ($comoComite || $actuaComoComite)) {
            return Estado::aprobado()->id;
        }

        return $actuaComoComite ? Estado::validado()->id : Estado::borrador()->id;
    }

    /**
     * Si llevar la entidad al área dada la saca de su gerencia (D-066). Sin gerencia vigente
     * (sin área), cualquier destino cuenta como otra.
     */
    public static function esOtraGerencia(Model $entidad, mixed $areaDestino): bool
    {
        return $areaDestino !== null
            && ! in_array((int) $areaDestino, $entidad->area?->gerencia()?->obtenerIdsSubarbol() ?? [], true);
    }

    /** El área de destino si la propuesta lleva la entidad a otra gerencia; si no, null. */
    public function areaDestinoOtraGerencia(): ?int
    {
        $destino = $this->data['campos']['area_id'] ?? null;

        return ($this->data['tipo'] ?? null) === 'cambio' && $this->actualizable
            && static::esOtraGerencia($this->actualizable, $destino) ? (int) $destino : null;
    }

    /**
     * Área de quien valida la propuesta (D-068): la de la entidad o, si la lleva a otra
     * gerencia, la de destino, que es quien la va a recibir. La usan ActualizacionPolicy
     * (validar/rechazar) y propuestasEn() (Pendientes, contador del Panel).
     * Tests: el_cambio_a_otra_gerencia_lo_valida_el_destino_y_no_el_origen,
     * el_cambio_a_otra_gerencia_aparece_en_pendientes_del_destino.
     */
    public function areaQueValida(): ?int
    {
        return $this->areaDestinoOtraGerencia() ?? $this->actualizable?->area_id;
    }

    /**
     * Propuestas (tipo cambio) en el estado dado sobre los modelos dados, la más nueva primero.
     * Con $areaIds, sólo las que valida alguien de esas áreas (areaQueValida()). Lo usan
     * PendienteController y el contador del Panel, para que digan lo mismo.
     *
     * @param  list<class-string>  $morphClases
     * @param  list<int>|null  $areaIds  null = sin restricción de área
     */
    public static function propuestasEn(string $estadoNombre, array $morphClases, ?array $areaIds): \Illuminate\Support\Collection
    {
        // Sólo propuestas ('cambio'): los registros de historial (creacion, edicion…) también nacen
        // en borrador y se sellan a validado junto con su elemento, pero ya están aplicados.
        $query = static::where('data->tipo', 'cambio')
            ->whereHas('estado', fn ($q) => $q->where('nombre', $estadoNombre))
            ->whereHasMorph('actualizable', $morphClases)
            ->with(['actualizable.area', 'actualizable.estado', 'user', 'estado']);

        if ($areaIds !== null) {
            // Prefiltro en SQL (área vigente o de destino) y la regla exacta en PHP.
            $query->where(fn ($q) => $q
                ->whereHasMorph('actualizable', $morphClases, fn ($e) => $e->whereIn('area_id', $areaIds))
                ->orWhereIn('data->campos->area_id', $areaIds));
        }

        $propuestas = $query->latest('created_at')->get();

        return $areaIds === null
            ? $propuestas
            : $propuestas->filter(fn (self $p) => in_array($p->areaQueValida(), $areaIds))->values();
    }

    /**
     * Área contra la que se decide el rol con que actúa quien edita: la propia de
     * la entidad o, si no tiene, la de su responsable (mismo criterio que el
     * areaEfectiva() de las Policies).
     */
    public static function areaDe(Model $entidad): ?int
    {
        return $entidad->area_id ?? $entidad->user?->area_id;
    }

    /**
     * Columnas del comité (la reunión, D-061) para un cambio que se establece como
     * comité (D-052): sólo si de verdad nace aprobado. $comoComite null es una
     * propuesta común.
     */
    public static function columnasComiteSiAplica(int $estadoId, ?array $comoComite): array
    {
        return $comoComite !== null && $estadoId === Estado::aprobado()->id
            ? static::columnasComite($comoComite)
            : [];
    }

    /**
     * Nota suelta sobre la entidad (mensaje, con o sin adjuntos que se agregan
     * después): estado_id null la deja fuera del ciclo borrador→validado→aprobado,
     * así no aparece en Pendientes ni ofrece validar/rechazar (ver
     * ActualizacionPolicy). La usan GestionActualizaciones y Conversacion.
     * Quien llama ya autorizó 'update' sobre la entidad.
     */
    public static function registrarNota(Model $entidad, User $usuario, string $mensaje): self
    {
        return $entidad->actualizaciones()->create([
            'user_id' => $usuario->id,
            'mensaje' => $mensaje,
            'estado_id' => null,
            'data' => null,
        ]);
    }

    /**
     * Registra un cambio de campos sobre la entidad. Nace en el estado que le toca
     * al rol (estadoInicialParaCambio()); se aplica en el acto si nace aprobado,
     * o validado sobre una entidad validada.
     * Guarda el diff (antes → después) que pintan el historial y las tarjetas de
     * propuesta. Sale de GestionActualizaciones::guardar() para que también lo use
     * FichaRiesgo. Quien llama ya validó los campos y autorizó 'update'.
     * Test: un_empleado_edita_la_ficha_y_queda_propuesta_solo_con_los_campos_que_cambiaron.
     */
    public static function registrarCambioCampos(Model $entidad, User $usuario, string $mensaje, array $campos, ?array $comoComite = null): self
    {
        $estadoEntidad = $entidad->estado?->nombre;
        $estadoId = static::estadoInicialParaCambio($usuario, $estadoEntidad, static::areaDe($entidad), $comoComite !== null);
        $columnasComite = static::columnasComiteSiAplica($estadoId, $comoComite);

        $diff = [];
        foreach ($campos as $campo => $nuevo) {
            $antes = $entidad->$campo;
            // respuesta castea a RespuestaRiesgo (BackedEnum): sin esto, comparar
            // el enum contra el string crudo del select nunca da igual y el diff
            // mostraría "cambio" aunque se reeligiera el mismo valor.
            if ($antes instanceof \BackedEnum) {
                $antes = $antes->value;
            }
            // Las fechas casteadas (fecha_objetivo, fecha) llegan como Carbon: se
            // comparan y guardan en el mismo formato que manda el input date.
            if ($antes instanceof \DateTimeInterface) {
                $antes = $antes->format('Y-m-d');
            }
            if ($antes != $nuevo) {
                $diff[$campo] = ['antes' => $antes, 'despues' => $nuevo];
            }
        }

        $data = ['tipo' => 'cambio', 'campos' => $campos];
        if (! empty($diff)) {
            $data['diff'] = ['campos' => $diff];
        }
        $aplicar = static::seAplicaAlRegistrar($estadoId, $estadoEntidad);
        if ($aplicar) {
            $data['activated_by'] = $usuario->realname;
        }

        return DB::connection('gestionriesgos')->transaction(function () use ($entidad, $usuario, $mensaje, $campos, $estadoId, $data, $aplicar, $columnasComite) {
            $actualizacion = $entidad->actualizaciones()->create([
                'user_id' => $usuario->id,
                'mensaje' => $mensaje,
                'estado_id' => $estadoId,
                'data' => $data,
            ] + $columnasComite);

            if ($aplicar) {
                $entidad->update($campos);
            }

            return $actualizacion;
        });
    }

    /**
     * Registra el reemplazo completo de una relación de la entidad (hoy, las sedes
     * del riesgo desde su ficha). Misma regla de estado inicial y de aplicación
     * que registrarCambioCampos(): si se aplica en el acto hace el sync; si no,
     * queda como propuesta y aplicarCambios() hace el sync al validar o aprobar.
     * $diff es ['agrega' => [[id, nombre]], 'quita' => [...]], para el historial.
     * $campos son campos que viajan atados a la relación en la misma propuesta (el
     * fundamento de las dimensiones, D-032): se validan o rechazan juntos.
     * Quien llama ya validó los ids y autorizó 'proponer'.
     * Tests: un_empleado_propone_cambiar_las_sedes_y_se_aplica_al_validar,
     * un_gerente_cambia_las_sedes_de_un_riesgo_validado_en_el_acto,
     * un_empleado_propone_dimensiones_con_fundamento_y_se_aplican_juntos_al_validar.
     */
    public static function registrarCambioSync(Model $entidad, User $usuario, string $mensaje, string $relacion, array $ids, array $diff, array $campos = [], ?array $comoComite = null): self
    {
        $estadoId = static::estadoInicialParaCambio($usuario, $entidad->estado?->nombre, static::areaDe($entidad), $comoComite !== null);
        $columnasComite = static::columnasComiteSiAplica($estadoId, $comoComite);
        $aplicar = static::seAplicaAlRegistrar($estadoId, $entidad->estado?->nombre);

        $data = [
            'tipo' => 'cambio',
            'relaciones' => [$relacion => ['sync' => $ids]],
            'diff' => ['relaciones' => [$relacion => $diff]],
        ];
        if (! empty($campos)) {
            $data['campos'] = $campos;
            $data['diff']['campos'] = collect($campos)
                ->map(fn ($nuevo, $campo) => ['antes' => $entidad->$campo, 'despues' => $nuevo])
                ->all();
        }
        if ($aplicar) {
            $data['activated_by'] = $usuario->realname;
        }

        return DB::connection('gestionriesgos')->transaction(function () use ($entidad, $usuario, $mensaje, $relacion, $ids, $campos, $estadoId, $data, $aplicar, $columnasComite) {
            $actualizacion = $entidad->actualizaciones()->create([
                'user_id' => $usuario->id,
                'mensaje' => $mensaje,
                'estado_id' => $estadoId,
                'data' => $data,
            ] + $columnasComite);

            if ($aplicar) {
                $entidad->$relacion()->sync($ids);
                if (! empty($campos)) {
                    $entidad->update($campos);
                }
            }

            return $actualizacion;
        });
    }

    /**
     * Propuesta de eliminación de un elemento aprobado (D-047): un 'cambio' con la
     * marca `eliminacion`, así recorre el circuito de siempre (Pendientes, validar,
     * aprobar, rechazar, retirar). Nace según el rol (estadoInicialParaCambio()):
     * la del empleado en borrador, la del gerente validada y la del comité se
     * aplica en el acto. $juntoConRiesgoId marca un control o plan que se propuso
     * junto con la eliminación de ese riesgo: es sólo referencia, las propuestas se
     * resuelven por separado. Quien llama ya autorizó y validó las observaciones.
     * Tests: un_gerente_propone_eliminar_y_el_riesgo_queda_borrado_cuando_aprueba_el_comite,
     * el_comite_elimina_en_el_acto.
     */
    public static function registrarEliminacion(Model $entidad, User $usuario, string $observaciones, ?int $juntoConRiesgoId = null, ?array $comoComite = null): self
    {
        $estadoId = static::estadoInicialParaCambio($usuario, $entidad->estado?->nombre, static::areaDe($entidad), $comoComite !== null);
        $columnasComite = static::columnasComiteSiAplica($estadoId, $comoComite);

        $diff = ['campos' => ['estado' => ['antes' => $entidad->estado?->nombre, 'despues' => 'borrado']]];
        if ($entidad instanceof PlanAccion && ($tareas = $entidad->tareasQueCaen())->isNotEmpty()) {
            $diff['relaciones'] = ['tareas' => ['quita' => $tareas->map(fn (Tarea $t) => ['id' => $t->id, 'nombre' => $t->nombre])->all()]];
        }

        $data = array_filter([
            'tipo' => 'cambio',
            'eliminacion' => true,
            'junto_con_riesgo_id' => $juntoConRiesgoId,
            'diff' => $diff,
        ]);
        $aplicar = $estadoId === Estado::aprobado()->id;
        if ($aplicar) {
            $data['activated_by'] = $usuario->realname;
        }

        return DB::connection('gestionriesgos')->transaction(function () use ($entidad, $usuario, $observaciones, $estadoId, $data, $aplicar, $columnasComite) {
            $actualizacion = $entidad->actualizaciones()->create([
                'user_id' => $usuario->id,
                'mensaje' => $observaciones,
                'estado_id' => $estadoId,
                'data' => $data,
            ] + $columnasComite);

            if ($aplicar) {
                $actualizacion->aplicarEliminacion($usuario);
            }

            return $actualizacion;
        });
    }

    /** Propuesta de eliminación pendiente del elemento (D-047), o null. */
    public static function eliminacionPendienteDe(Model $entidad): ?self
    {
        return $entidad->actualizaciones()->propuestasPendientes()
            ->whereJsonContainsKey('data->eliminacion')
            ->first();
    }

    /**
     * Pasa a borrado la entidad de una propuesta de eliminación (D-047). Vuelve a
     * revisar las condiciones antes de aplicar, porque entre la propuesta y la
     * aprobación el control o el plan pudo quedar asociado a otro riesgo, y un plan
     * no deja sin plan a un riesgo vigente que se mitiga. Si no se puede, corta con
     * ValidationException y la transacción de quien llama no aplica nada. Un plan se
     * lleva sus tareas que no están en ningún otro plan vigente.
     * Tests: un_control_asociado_despues_a_otro_riesgo_no_se_elimina_al_aprobar,
     * al_eliminar_el_plan_caen_sus_tareas_que_no_estan_en_otro_plan.
     */
    private function aplicarEliminacion(User $usuario): void
    {
        $entidad = $this->actualizable;
        $juntoCon = $this->data['junto_con_riesgo_id'] ?? null;
        // Propuesto solo (D-058), un plan se elimina aunque deje sin plan a un
        // riesgo: la inconsistencia aparece en ese riesgo, no frena el borrado.
        $motivo = match (true) {
            $entidad instanceof Riesgo => $entidad->motivoBloqueoEliminacion(),
            $entidad instanceof PlanAccion && $juntoCon !== null => $entidad->motivoBloqueoEliminacion($juntoCon)
                ?? $entidad->motivoBloqueoRechazo('eliminar'),
            default => $entidad->motivoBloqueoEliminacion($juntoCon),
        };
        if ($motivo) {
            throw ValidationException::withMessages(['eliminacion' => $motivo]);
        }

        $tareas = $entidad instanceof PlanAccion ? $entidad->tareasQueCaen() : collect();

        $entidad->update(['estado_id' => Estado::borrado()->id]);

        foreach ($tareas as $tarea) {
            $tarea->update(['estado_id' => Estado::borrado()->id]);
            $tarea->actualizaciones()->create([
                'user_id' => $usuario->id,
                'mensaje' => "Eliminada junto con el plan «{$entidad->nombre}»",
                'estado_id' => Estado::aprobado()->id,
                'data' => ['tipo' => 'eliminacion', 'plan_id' => $entidad->id],
            ]);
            $tarea->registrarEnSusPlanes('eliminada', $usuario, $this->mensaje);
        }
    }

    /**
     * Si un cambio recién registrado se aplica en el acto: nace aprobado, o nace
     * validado sobre una entidad que ya está validada.
     */
    private static function seAplicaAlRegistrar(int $estadoId, ?string $estadoEntidad): bool
    {
        return $estadoId === Estado::aprobado()->id
            || ($estadoId === Estado::validado()->id && $estadoEntidad === 'validado');
    }

    /**
     * Propuestas de cambio que todavía no se aplicaron a su entidad: tipo
     * "cambio", en borrador (espera validación) o validada sin `activated_by`
     * (espera al comité). Con `$parte` se acota a las que tocan esa parte de la
     * entidad: una relación ('objetivos', 'controles', 'planesAccion', 'tareas', 'sedes') o
     * 'campos'. Lo consumen los bloques de riesgo/show para mostrar lo propuesto
     * debajo de lo vigente. Solo lectura.
     * Test: propuestas_pendientes_incluye_solo_cambios_sin_aplicar_y_filtra_por_parte.
     */
    public function scopePropuestasPendientes($query, ?string $parte = null)
    {
        $query->where('data->tipo', 'cambio')
            ->whereNull('data->activated_by')
            ->whereIn('estado_id', [Estado::borrador()->id, Estado::validado()->id]);

        if ($parte === 'campos') {
            $query->whereJsonContainsKey('data->diff->campos');
        } elseif ($parte) {
            $query->whereJsonContainsKey("data->diff->relaciones->{$parte}");
        }

        return $query;
    }

    /**
     * El diff de `data` en texto listo para pintar: 'campos' = filas
     * [campo, etiqueta, antes, despues] con los valores ya formateados (tipo de
     * riesgo por nombre, respuesta por label, fechas d/m/Y, avance en %), y
     * 'relaciones' = [parte => [etiqueta, items: [op, nombre, detalle]]] con op
     * agrega/quita/cambia. Lo consumen x-gestionriesgos.propuesta-pendiente (sólo
     * 'campos') y el modal de Pendientes, para que las dos pantallas no se
     * desincronicen en etiquetas ni formato.
     */
    public function diffLegible(): array
    {
        $diff = $this->data['diff'] ?? [];

        $tiposRiesgo = [];
        if (isset($diff['campos']['tipo_riesgo_id'])) {
            $tiposRiesgo = TipoRiesgo::whereIn('id', array_filter($diff['campos']['tipo_riesgo_id']))->pluck('nombre', 'id');
        }
        // Cambio de área / responsable (D-064): se muestran por nombre, no por id.
        $areas = isset($diff['campos']['area_id'])
            ? Area::whereIn('id', array_filter($diff['campos']['area_id']))->pluck('nombre', 'id') : [];
        $usuarios = isset($diff['campos']['user_id'])
            ? User::whereIn('id', array_filter($diff['campos']['user_id']))->pluck('realname', 'id') : [];

        $etiquetas = [
            'nombre' => 'Nombre', 'descripcion' => 'Descripción', 'respuesta' => 'Respuesta',
            'fundamento' => 'Fundamento', 'fundamento_dimension' => 'Fundamento de dimensión', 'tipo_riesgo_id' => 'Tipo de riesgo',
            'impacto' => 'Impacto', 'probabilidad' => 'Probabilidad', 'evaluacion' => 'Respuestas del cuestionario',
            'temporalidad' => 'Temporalidad', 'condicion' => 'Condición', 'responsabilidad' => 'Responsabilidad',
            'mitigacion_default' => 'Mitigación', 'checks' => 'Checks', 'efectividad' => 'Efectividad', 'fecha_objetivo' => 'Fecha objetivo',
            'fecha' => 'Fecha límite', 'porcentaje_avance' => 'Avance', 'interno' => 'Interno',
            'eje' => 'Eje que mitiga', 'area_id' => 'Área', 'user_id' => 'Responsable', 'estado' => 'Estado', 'evaluacion_estimada' => 'Valor estimado', 'evaluacion_final' => 'Valor final',
        ];
        $formatear = function ($campo, $valor) use ($tiposRiesgo, $areas, $usuarios) {
            if ($valor === null || $valor === '') {
                return '—';
            }

            return (string) match ($campo) {
                'tipo_riesgo_id' => $tiposRiesgo[$valor] ?? '#'.$valor,
                'area_id' => $areas[$valor] ?? '#'.$valor,
                'user_id' => $usuarios[$valor] ?? '#'.$valor,
                'evaluacion', 'evaluacion_estimada', 'evaluacion_final' => self::resumenEvaluacion($this->actualizable_type, $campo, $valor),
                'temporalidad' => Temporalidad::tryFrom($valor)?->label() ?? $valor,
                'condicion' => Condicion::tryFrom($valor)?->label() ?? $valor,
                'responsabilidad' => Responsabilidad::tryFrom($valor)?->label() ?? $valor,
                'respuesta' => RespuestaRiesgo::tryFrom($valor)?->label() ?? $valor,
                'eje' => Control::EJES[$valor] ?? $valor,
                'fecha_objetivo', 'fecha' => Carbon::parse($valor)->format('d/m/Y'),
                'porcentaje_avance', 'efectividad' => $valor.'%',
                // Sólo lo propone una eliminación (D-047).
                'estado' => $valor === 'borrado' ? 'Eliminado' : ucfirst($valor),
                default => is_bool($valor) ? ($valor ? 'Sí' : 'No') : $valor,
            };
        };

        $campos = [];
        foreach ($diff['campos'] ?? [] as $campo => $cambio) {
            $campos[] = [
                'campo' => $campo,
                'etiqueta' => $etiquetas[$campo] ?? ucfirst(str_replace('_', ' ', $campo)),
                'antes' => $formatear($campo, $cambio['antes'] ?? null),
                'despues' => $formatear($campo, $cambio['despues'] ?? null),
                // Un recálculo: qué preguntas cambiaron, para que «antes → después» se entienda.
                'detalle' => self::cambiosEvaluacion($this->actualizable_type, $campo, $cambio['antes'] ?? null, $cambio['despues'] ?? null),
            ];
        }

        $partes = [
            'objetivos' => 'Objetivos', 'controles' => 'Controles', 'planesAccion' => 'Planes de acción',
            'tareas' => 'Tareas', 'sedes' => 'Sedes', 'dimensiones' => 'Dimensiones', 'peis' => 'PEIS',
        ];
        $relaciones = [];
        foreach ($diff['relaciones'] ?? [] as $parte => $ops) {
            $items = [];
            foreach (['agrega', 'quita', 'cambia'] as $op) {
                foreach ($ops[$op] ?? [] as $elemento) {
                    $detalle = match (true) {
                        $op === 'agrega' && isset($elemento['mitigacion']) => 'mit. '.$elemento['mitigacion'],
                        $op === 'cambia' => 'mit. '.($elemento['mitigacion_antes'] ?? '—').' → '.($elemento['mitigacion_despues'] ?? '—'),
                        default => null,
                    };
                    $items[] = ['op' => $op, 'nombre' => $elemento['nombre'] ?? '—', 'detalle' => $detalle];
                }
            }
            if ($items) {
                $relaciones[$parte] = ['etiqueta' => $partes[$parte] ?? ucfirst($parte), 'items' => $items];
            }
        }

        return ['campos' => $campos, 'relaciones' => $relaciones];
    }

    /**
     * Un cuestionario guardado (riesgo, control o plan) en una línea, según de quién es el campo.
     * Lo usan diffLegible() y el modal de actividad.
     */
    public static function resumenEvaluacion(?string $actualizableType, string $campo, mixed $valor): string
    {
        return match (true) {
            in_array($campo, ['evaluacion_estimada', 'evaluacion_final']) => EvaluacionPlan::resumen(is_array($valor) ? $valor : null),
            $actualizableType === Control::class => EvaluacionControl::resumen(is_array($valor) ? $valor : null),
            default => EvaluacionRiesgo::resumen(is_array($valor) ? $valor : null),
        };
    }

    /**
     * Las preguntas que cambiaron entre dos versiones de un cuestionario, una línea cada una;
     * vacío si el campo no es un cuestionario. Lo usan diffLegible() y el modal de actividad.
     * Tests: el_diff_de_un_recalculo_nombra_la_pregunta_que_cambio y sus pares de control y plan.
     *
     * @return list<string>
     */
    public static function cambiosEvaluacion(?string $actualizableType, string $campo, mixed $antes, mixed $despues): array
    {
        $antes = is_array($antes) ? $antes : null;
        $despues = is_array($despues) ? $despues : null;

        return match (true) {
            $campo === 'evaluacion_estimada' => EvaluacionPlan::cambios($antes, $despues, 'estimada'),
            $campo === 'evaluacion_final' => EvaluacionPlan::cambios($antes, $despues, 'final'),
            $campo !== 'evaluacion' => [],
            $actualizableType === Control::class => EvaluacionControl::cambios($antes, $despues),
            default => EvaluacionRiesgo::cambios($antes, $despues),
        };
    }

    /**
     * Una línea de texto por cambio, a partir de diffLegible(). La usan la fila de
     * Pendientes y el modal de "Validar y firmar" de la revisión inicial.
     *
     * @return list<string>
     */
    public function lineasDeCambio(): array
    {
        $diff = $this->diffLegible();
        $verbos = ['agrega' => 'agregar', 'quita' => 'quitar', 'cambia' => 'cambiar'];

        return [
            ...array_map(fn ($c) => "{$c['etiqueta']}: {$c['antes']} → {$c['despues']}", $diff['campos']),
            ...collect($diff['relaciones'])->flatMap(fn ($r) => array_map(
                fn ($i) => "{$r['etiqueta']}: ".($verbos[$i['op']] ?? $i['op'])." {$i['nombre']}".($i['detalle'] ? " ({$i['detalle']})" : ''),
                $r['items'],
            ))->all(),
        ];
    }

    /** Si la propuesta es la eliminación del elemento (D-047, D-058). */
    public function esEliminacion(): bool
    {
        return ! empty($this->data['eliminacion']);
    }

    /**
     * Valida la actualización y, si la entidad relacionada ya estaba en
     * "validado", aplica los cambios en el mismo paso (no espera una
     * aprobación aparte). Por acá pasa todo "validar" de una propuesta
     * (GestionActualizaciones y "Validar y firmar" de la revisión inicial);
     * quien llama ya autorizó con ActualizacionPolicy::validar().
     * Tests: validar_y_firmar_valida_los_cambios_y_firma,
     * una_propuesta_sobre_un_riesgo_validado_se_aplica_con_la_validacion_de_su_gerente.
     */
    public function marcarValidada(User $usuario): void
    {
        DB::connection('gestionriesgos')->transaction(function () use ($usuario) {
            $this->update([
                'estado_id' => Estado::validado()->id,
                'validado_por_id' => $usuario->id,
                'validado_en' => now(),
            ]);

            if ($this->actualizable?->estado?->nombre === 'validado') {
                $this->update(['data' => array_merge($this->data ?? [], ['activated_by' => $usuario->realname])]);
                $this->fresh()->aplicarCambios($usuario);
            }
        });
    }

    /**
     * Aprueba la actualización y aplica sus cambios, sin importar el estado de
     * validación previo. $comite (['reunion_id'], opcional) es la reunión del comité que
     * la dictaminó (D-039); quien llama ya lo validó con reglasComite().
     * Test: aprobar_una_propuesta_guarda_el_comite.
     */
    public function marcarAprobada(User $usuario, ?array $comite = null): void
    {
        DB::connection('gestionriesgos')->transaction(function () use ($usuario, $comite) {
            $this->update([
                'estado_id' => Estado::aprobado()->id,
                'aprobado_por_id' => $usuario->id,
                'aprobado_en' => now(),
                'data' => array_merge($this->data ?? [], ['activated_by' => $usuario->realname]),
            ] + static::columnasComite($comite));
            $this->fresh()->aplicarCambios($usuario);
        });
    }

    /**
     * Rechaza la propuesta con su motivo, que es obligatorio (D-031): quien llama ya
     * lo validó y autorizó con ActualizacionPolicy::rechazar(). Si una firma de la
     * revisión inicial se apoyaba en ella, se anula (D-058).
     * Si la rechaza el comité (estaba validada, D-083), trae la reunión ($comite, ya
     * validada con reglasRechazoComite()) y el destino: 'borrado' la descarta; 'borrador'
     * la devuelve a borrador, sin marcas de envío, y deja el rechazo registrado aparte en
     * el historial de la entidad (registrarRechazo()), así la reunión queda asentada sin
     * pisar la de una aprobación futura.
     * Tests: rechazar_una_propuesta_exige_motivo_y_lo_guarda,
     * si_el_comite_rechaza_la_eliminacion_la_firma_se_anula,
     * el_comite_devuelve_una_propuesta_a_borrador_y_queda_registrada_la_reunion.
     */
    public function marcarRechazada(User $usuario, string $motivo, ?array $comite = null, string $destino = 'borrado'): void
    {
        DB::connection('gestionriesgos')->transaction(function () use ($usuario, $motivo, $comite, $destino) {
            if ($destino === 'borrador') {
                $this->update(['estado_id' => Estado::borrador()->id, 'validado_por_id' => null, 'validado_en' => null]);
                static::registrarRechazo($this->actualizable, $usuario, $motivo, $comite, 'borrador', $this);
            } else {
                $this->update([
                    'estado_id' => Estado::borrado()->id,
                    'rechazado_por_id' => $usuario->id,
                    'rechazado_en' => now(),
                    'motivo_rechazo' => $motivo,
                ] + static::columnasComite($comite));
            }

            RevisionInicial::reabrirTrasRechazo($this, $usuario);
        });
    }

    /**
     * Cancela el envío a comité de la propuesta (D-083): vuelve a borrador sin dictamen, y
     * queda asentado en el historial de la entidad. Quien llama ya autorizó con
     * ActualizacionPolicy::cancelarEnvio().
     * Test: cancelar_el_envio_de_una_propuesta_la_devuelve_a_borrador.
     */
    public function cancelarEnvio(User $usuario, ?string $motivo = null): void
    {
        DB::connection('gestionriesgos')->transaction(function () use ($usuario, $motivo) {
            $this->update(['estado_id' => Estado::borrador()->id, 'validado_por_id' => null, 'validado_en' => null]);
            static::registrarEnvioCancelado($this->actualizable, $usuario, $motivo, $this);
        });
    }

    /** Destinos de un rechazo del comité (D-083). */
    public const DESTINOS_RECHAZO = ['borrador' => 'Vuelve a borrador', 'borrado' => 'Se borra'];

    /**
     * Reglas del rechazo del comité sobre algo validado (D-083): la reunión es obligatoria y hay
     * que elegir el destino. El motivo se valida aparte, como en todo rechazo (D-031).
     */
    public static function reglasRechazoComite(): array
    {
        return static::reglasComite(obligatoria: true) + [
            'destino' => ['required', Rule::in(array_keys(self::DESTINOS_RECHAZO))],
        ];
    }

    public static function mensajesRechazoComite(): array
    {
        return static::mensajesComite() + [
            'destino.required' => 'Elegí si vuelve a borrador o se borra.',
            'destino.in' => 'Elegí si vuelve a borrador o se borra.',
        ];
    }

    /**
     * Registro append-only del rechazo de un elemento: queda en su historial como rechazo,
     * con quién, cuándo y el motivo (D-031). Antes se registraba en estado aprobado y la
     * actividad lo pintaba como "Aplicada". Si lo dictamina el comité (D-083), guarda la
     * reunión y el destino; con $propuesta, es la constancia de una propuesta que el comité
     * devolvió a borrador. Lo usan los *Controller::rechazar() vía Concerns\RechazaElemento
     * y marcarRechazada().
     */
    public static function registrarRechazo(Model $entidad, User $usuario, string $motivo, ?array $comite = null, string $destino = 'borrado', ?self $propuesta = null): self
    {
        $mensaje = match (true) {
            $propuesta !== null => "Propuesta devuelta a borrador por el comité ({$usuario->realname}): {$motivo}",
            $destino === 'borrador' => "Devuelto a borrador por el comité ({$usuario->realname}): {$motivo}",
            default => "Rechazado por {$usuario->realname}: {$motivo}",
        };

        return $entidad->actualizaciones()->create([
            'user_id' => $usuario->id,
            'mensaje' => $mensaje,
            'estado_id' => Estado::borrado()->id,
            'rechazado_por_id' => $usuario->id,
            'rechazado_en' => now(),
            'motivo_rechazo' => $motivo,
            'data' => array_filter([
                'tipo' => 'rechazo',
                'destino' => $comite !== null ? $destino : null,
                'propuesta_id' => $propuesta?->id,
            ]),
        ] + static::columnasComite($comite));
    }

    /**
     * Constancia de que se canceló un envío a comité (D-083), del elemento o de una de sus
     * propuestas ($propuesta): un registro sin estado, que no entra al ciclo.
     */
    public static function registrarEnvioCancelado(Model $entidad, User $usuario, ?string $motivo = null, ?self $propuesta = null): self
    {
        $que = $propuesta ? 'Envío a comité de una propuesta cancelado' : 'Envío a comité cancelado';

        return $entidad->actualizaciones()->create([
            'user_id' => $usuario->id,
            'mensaje' => "{$que} por {$usuario->realname}".($motivo ? ": {$motivo}" : ''),
            'estado_id' => null,
            'data' => array_filter([
                'tipo' => 'envio_cancelado',
                'propuesta_id' => $propuesta?->id,
                'motivo' => $motivo,
            ]),
        ]);
    }

    /**
     * Aplica sobre la entidad relacionada (`actualizable`) los cambios guardados en `data`:
     * actualiza los campos de `data['campos']` (o el objeto completo si viene en formato
     * legacy sin las claves `campos`/`relaciones`) y sincroniza las relaciones many-to-many
     * indicadas en `data['relaciones']` (sync/attach/detach). No hace nada si `data` está
     * vacío o si el tipo de actualización no es 'cambio'. $usuario es quien la hace
     * efectiva (lo usa la eliminación).
     */
    public function aplicarCambios(?User $usuario = null): void
    {
        $data = $this->data ?? [];
        if (empty($data)) {
            return;
        }

        $tipo = $data['tipo'] ?? null;
        if ($tipo !== null && $tipo !== 'cambio') {
            return;
        }

        if (! empty($data['eliminacion'])) {
            $this->aplicarEliminacion($usuario ?? $this->user);

            return;
        }

        $model = $this->actualizable;

        if (isset($data['campos']) || isset($data['relaciones'])) {
            if (! empty($data['campos'])) {
                $model->update($data['campos']);
            }
        } else {
            // Legacy format
            $model->update(collect($data)->except(['tipo', 'diff', 'activated_by'])->toArray());
        }

        if (! empty($data['relaciones'])) {
            $tareasAntes = static::tareasEnJuego($model, array_keys($data['relaciones']));
            foreach ($data['relaciones'] as $relacion => $ops) {
                if (isset($ops['sync'])) {
                    $model->$relacion()->sync($ops['sync']);
                }
                if (isset($ops['attach'])) {
                    $model->$relacion()->attach($ops['attach']);
                }
                if (isset($ops['detach'])) {
                    $model->$relacion()->detach($ops['detach']);
                }
                static::aplicarOperacionesPorElemento($model, $relacion, $ops);
            }
            static::borrarTareasHuerfanas($model, $tareasAntes, $usuario ?? $this->user);
        }
    }

    /**
     * Tareas que un cambio de relaciones puede dejar sin plan: las del plan si se toca su bloque
     * de tareas, o la propia tarea si se tocan sus planes. Se toman antes de aplicar (D-078).
     *
     * @param  list<string>  $relaciones
     */
    private static function tareasEnJuego(Model $entidad, array $relaciones): Collection
    {
        return match (true) {
            $entidad instanceof PlanAccion && in_array('tareas', $relaciones, true) => $entidad->tareas()->pluck('tareas.id'),
            $entidad instanceof Tarea && in_array('planesAccion', $relaciones, true) => collect([$entidad->id]),
            default => collect(),
        };
    }

    /** Pasa a borrado las de $ids que quedaron sin plan vigente (Tarea::borrarHuerfanas(), D-078). */
    private static function borrarTareasHuerfanas(Model $entidad, Collection $ids, User $usuario): void
    {
        if ($ids->isEmpty()) {
            return;
        }
        $motivo = $entidad instanceof PlanAccion
            ? "Quitada del plan «{$entidad->nombre}»: sin plan, queda borrada"
            : 'Sin plan de acción: queda borrada';
        Tarea::borrarHuerfanas($ids, $usuario, $motivo);
    }

    /**
     * Operaciones puntuales sobre un solo elemento de la relación, las que generan
     * las propuestas por elemento de riesgo/show (ver PropuestasEnBloque): 'agregar'
     * [id => pivot] asocia sin duplicar si ya estaba. A diferencia de 'sync', no pisa
     * al resto del bloque, así dos propuestas sobre elementos distintos no se
     * contradicen. También la llama RiesgoController::aplicarCambiosActualizacion().
     * Test: validar_una_propuesta_aplica_solo_su_elemento_y_rechazar_otra_no_toca_nada.
     */
    public static function aplicarOperacionesPorElemento(Model $model, string $relacion, array $ops): void
    {
        if (isset($ops['agregar'])) {
            $model->$relacion()->syncWithoutDetaching($ops['agregar']);
        }
    }
}
