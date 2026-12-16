<?php

namespace App\Models\GestionRiesgos;

use App\Models\Concerns\HasVisibilityScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Tarea de ejecución de uno o más Plan de Acción (many-to-many). Ciclo de vida
 * de estado borrador → validado → aprobado/borrado; ver también
 * ActualizacionTareaController para el registro rápido de `porcentaje_avance`.
 */
class Tarea extends Model implements HasMedia
{
    /** Días de anticipación con los que una tarea se marca "por vencer" en Vencimientos y su contador del menú. */
    public const DIAS_POR_VENCER = 30;

    /**
     * Las tareas de la pantalla Vencimientos: comprometidas (validado o aprobado), sin terminar y del
     * área del usuario con sus sub-áreas (todas, para quien ve todas las áreas). La usan
     * VencimientoController y el contador del menú (ContadoresMenu::vencimientos()).
     */
    public function scopeVencimientosDe(Builder $query, User $user): Builder
    {
        return $query
            ->when(! $user->veTodasLasAreas(), fn ($q) => $q->whereIn('area_id', $user->idsAreasGestionables()))
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', ['validado', 'aprobado']))
            ->where('porcentaje_avance', '<', 100);
    }

    use HasFactory, HasVisibilityScope, InteractsWithMedia, SoftDeletes;

    protected $connection = 'gestionriesgos';

    protected $table = 'tareas';

    protected $fillable = [
        'nombre',
        'descripcion',
        'fecha',
        'porcentaje_avance',
        'estado_id',
        'interno',
        'user_id',
        'area_id',
    ];

    public $casts = [
        'fecha' => 'date',
        'interno' => 'boolean',
    ];

    protected static function booted()
    {
        // Requiere que exista el estado "borrador" (ver EstadoRiesgoSeeder).
        static::creating(function ($tarea) {
            if (! $tarea->estado_id) {
                $borrador = Estado::borrador();
                if ($borrador) {
                    $tarea->estado_id = $borrador->id;
                }
            }
        });
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function actualizaciones(): MorphMany
    {
        return $this->morphMany(Actualizacion::class, 'actualizable')->latest('created_at');
    }

    // Firmas de la revisión de la carga inicial (D-024), una por gerencia.
    public function revisionesIniciales(): MorphMany
    {
        return $this->morphMany(RevisionInicial::class, 'revisable');
    }

    /**
     * Motivo por el que la tarea no se puede eliminar (null si se puede, D-047,
     * D-058): sólo se elimina por propuesta lo aprobado. Borrador y validado se
     * sacan con el rechazo con motivo (D-031). Se revisa al proponer (Policy
     * proponerEliminacion()) y al aplicar (Actualizacion::aplicarEliminacion()).
     */
    public function motivoBloqueoEliminacion(?int $juntoConRiesgoId = null): ?string
    {
        return $this->estado?->nombre === 'aprobado' ? null : 'No está aprobado.';
    }

    public function planesAccion(): BelongsToMany
    {
        return $this->belongsToMany(PlanAccion::class, 'plan_accion_tarea')
            ->withTimestamps();
    }

    /**
     * Una tarea sin plan vigente es un huérfano borrado (D-078). De las tareas $ids, pasa a
     * "borrado" las que ya no están en ningún plan vigente (ni borrado ni eliminado) y lo deja en
     * su historial. Lo llaman quienes desvinculan tareas de un plan o borran un plan; no se usa
     * al crear, porque una tarea nueva con el vínculo todavía propuesto aún no tiene plan.
     * Tests: borrar_un_plan_en_borrador_borra_sus_tareas_huerfanas,
     * quitar_una_tarea_de_su_unico_plan_la_borra.
     *
     * @param  iterable<int>  $ids
     */
    public static function borrarHuerfanas(iterable $ids, User $usuario, string $motivo): void
    {
        $borrado = Estado::borrado()->id;

        static::whereIn('id', collect($ids)->all())
            ->where('estado_id', '!=', $borrado)
            ->whereDoesntHave('planesAccion', fn ($q) => $q->where('planes_accion.estado_id', '!=', $borrado))
            ->get()
            ->each(function (Tarea $tarea) use ($borrado, $usuario, $motivo) {
                $tarea->update(['estado_id' => $borrado]);
                $tarea->actualizaciones()->create([
                    'user_id' => $usuario->id,
                    'mensaje' => $motivo,
                    'estado_id' => Estado::aprobado()->id,
                    'data' => ['tipo' => 'eliminacion', 'sin_plan' => true],
                ]);
            });
    }

    /**
     * Deja en la actividad de cada plan que contiene la tarea una entrada con su
     * cambio de estado ('validada' | 'aprobada' | 'rechazada'), quién y el motivo
     * (D-031). Append-only: no es una propuesta ni entra al ciclo (sin estado),
     * y no es una nota (lleva data). La llaman TareaController::validar/aprobar/rechazar
     * y ValidacionMasivaService (cascada desde el plan).
     * Tests: rechazar_la_tarea_lo_deja_en_la_actividad_del_plan_con_el_motivo,
     * validar_el_plan_en_cascada_lo_deja_en_la_actividad_del_plan.
     */
    public function registrarEnSusPlanes(string $evento, User $usuario, ?string $motivo = null): void
    {
        // El evento es la clave que lee la línea de tiempo; "validada" se lee "enviada a comité" (D-074).
        $verbo = match ($evento) {
            'validada' => 'enviada a comité',
            'devuelta' => 'devuelta a borrador por el comité',
            'envio_cancelado' => 'retirada del comité',
            default => $evento,
        };
        $mensaje = "La tarea «{$this->nombre}» fue {$verbo} por {$usuario->realname}".($motivo ? ": {$motivo}" : '');

        foreach ($this->planesAccion()->get() as $plan) {
            $plan->actualizaciones()->create([
                'user_id' => $usuario->id,
                'mensaje' => $mensaje,
                'estado_id' => null,
                'data' => array_filter([
                    'tipo' => 'estado_tarea',
                    'tarea_id' => $this->id,
                    'tarea' => $this->nombre,
                    'evento' => $evento,
                    'motivo' => $motivo,
                ]),
            ]);
        }
    }
}
