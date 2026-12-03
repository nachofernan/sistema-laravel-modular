<?php

namespace App\Models\GestionRiesgos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Reunión del comité (D-061): N° y fecha. Las aprobaciones, los cambios forzados y las cargas de
 * comité posteriores (Actualizacion) se asocian a una, y su ficha muestra lo resuelto en ella.
 * Se puede programar a futuro (D-070): la próxima muestra como orden del día lo que espera al
 * comité en Pendientes, y no se puede elegir al aprobar hasta que llega su fecha.
 */
class ReunionComite extends Model
{
    protected $connection = 'gestionriesgos';

    protected $table = 'reuniones_comite';

    protected $fillable = ['numero', 'fecha'];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function actualizaciones(): HasMany
    {
        return $this->hasMany(Actualizacion::class);
    }

    /** Las de hoy o antes: las únicas en las que se puede registrar una aprobación (D-070). */
    public function scopeRealizadas(Builder $query): Builder
    {
        return $query->whereDate('fecha', '<=', today());
    }

    /**
     * La próxima reunión: la de fecha más cercana desde hoy (incluido). Es la única que arma
     * orden del día; las programadas más adelante esperan su turno.
     */
    public static function proxima(): ?self
    {
        return once(fn () => static::whereDate('fecha', '>=', today())->orderBy('fecha')->orderBy('id')->first());
    }

    public function esProxima(): bool
    {
        return static::proxima()?->is($this) ?? false;
    }

    /**
     * Reuniones para los selects de aprobación (id => etiqueta), la más reciente primero. Sólo
     * las realizadas: una programada a futuro todavía no resolvió nada. Una consulta por request
     * aunque la pantalla tenga varios botones de aprobar.
     * Test: una_reunion_futura_no_aparece_en_el_select_ni_se_acepta_al_aprobar.
     */
    public static function opciones(): Collection
    {
        return once(fn () => static::realizadas()->orderByDesc('fecha')->orderByDesc('id')->get()
            ->mapWithKeys(fn (self $r) => [$r->id => $r->etiqueta]));
    }

    /** "N° 12 del 05/11/2026", para selects e historial. */
    public function getEtiquetaAttribute(): string
    {
        return "N° {$this->numero} del {$this->fecha->format('d/m/Y')}";
    }

    /** realizada | hoy | proxima | programada, para el badge de la ficha y el listado. */
    public function getSituacionAttribute(): string
    {
        return match (true) {
            $this->fecha->isToday() => 'hoy',
            $this->fecha->isPast() => 'realizada',
            $this->esProxima() => 'proxima',
            default => 'programada',
        };
    }

    /**
     * Lo resuelto en la reunión, separado como en Pendientes (D-059, D-070): altas (elementos
     * aprobados), cambios (propuestas aprobadas o establecidas) y bajas (eliminaciones). Una
     * carga de comité posterior cuenta como la aprobación que completa; y cada aprobación se
     * cuenta una sola vez, en la reunión que tiene vigente: si un registro de comité la corrigió,
     * deja de contar en la reunión original.
     * Requiere `actualizaciones` cargadas con `registrosComite` y `aprobacionOriginal.registrosComite`.
     * Tests: la_ficha_separa_lo_resuelto_en_altas_cambios_y_bajas,
     * una_aprobacion_cuyo_comite_se_corrigio_aparece_solo_en_la_reunion_vigente.
     *
     * Cada item es el registro asociado a esta reunión; su naturaleza sale de la aprobación
     * que representa.
     *
     * @return array<'alta'|'cambio'|'baja', Collection<int, Actualizacion>>
     */
    public function resueltoPorNaturaleza(): array
    {
        $resuelto = ['alta' => collect(), 'cambio' => collect(), 'baja' => collect()];

        foreach ($this->actualizaciones as $actualizacion) {
            if (($actualizacion->data['tipo'] ?? null) === 'comite') {
                $original = $actualizacion->aprobacionOriginal;
                // Sólo el último registro de comité de una aprobación es el vigente.
                if ($original && $original->registrosComite->max('id') !== $actualizacion->id) {
                    continue;
                }
            } else {
                // Si la completaron o corrigieron, la representa su último registro de comité.
                if ($actualizacion->registrosComite->isNotEmpty()) {
                    continue;
                }
                $original = $actualizacion;
            }

            $resuelto[static::naturalezaDe($original)]->push($actualizacion);
        }

        return $resuelto;
    }

    /** Alta, cambio o baja según la aprobación; sin aprobación (registro suelto) es un alta. */
    private static function naturalezaDe(?Actualizacion $aprobacion): string
    {
        if (($aprobacion?->data['tipo'] ?? null) !== 'cambio') {
            return 'alta';
        }

        return $aprobacion->esEliminacion() ? 'baja' : 'cambio';
    }
}
