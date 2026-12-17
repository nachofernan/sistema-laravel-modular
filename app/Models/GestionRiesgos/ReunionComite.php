<?php

namespace App\Models\GestionRiesgos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Reunión del comité (D-061): N° y fecha. Las aprobaciones, los cambios forzados y las cargas de
 * comité posteriores (Actualizacion) se asocian a una, y su ficha muestra lo resuelto en ella.
 * Se puede programar a futuro (D-070): la próxima muestra como orden del día lo que espera al
 * comité en Pendientes, y no se puede elegir al aprobar hasta que llega su fecha.
 * Se puede marcar realizada a mano (D-084, `realizada_en`), y la marca manda sobre la fecha.
 * Guarda sus documentos (D-101): PDF de orden del día, acta o informe, varios de cada tipo, en
 * la colección 'documentos' con el tipo como custom property.
 */
class ReunionComite extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** Tipos de documento de una reunión (D-101): clave guardada => etiqueta. */
    public const TIPOS_DOCUMENTO = ['orden_del_dia' => 'Orden del día', 'acta' => 'Acta', 'informe' => 'Informe'];

    protected $connection = 'gestionriesgos';

    protected $table = 'reuniones_comite';

    protected $fillable = ['numero', 'fecha', 'realizada_en'];

    protected $casts = [
        'fecha' => 'date',
        'realizada_en' => 'datetime',
    ];

    public function actualizaciones(): HasMany
    {
        return $this->hasMany(Actualizacion::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('documentos')->useDisk('gestionriesgos')->acceptsMimeTypes(['application/pdf']);
    }

    /**
     * Guarda un documento de la reunión con su tipo y quién lo subió (D-101).
     * Test: quien_gestiona_comites_sube_un_pdf_con_su_tipo.
     */
    public function subirDocumento(UploadedFile $archivo, string $tipo, int $userId): void
    {
        $this->addMedia($archivo)
            ->usingFileName($archivo->getClientOriginalName())
            ->withCustomProperties(['tipo' => $tipo, 'user_id' => $userId])
            ->toMediaCollection('documentos');
    }

    /**
     * Las de hoy o antes, o las marcadas realizadas (D-084): las únicas en las que se puede
     * registrar un dictamen (D-070).
     * Test: una_reunion_marcada_realizada_se_puede_elegir_aunque_sea_futura.
     */
    public function scopeRealizadas(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereDate('fecha', '<=', today())->orWhereNotNull('realizada_en'));
    }

    public function estaRealizada(): bool
    {
        return $this->realizada_en !== null || ! $this->fecha->isFuture();
    }

    /**
     * La próxima reunión: la de fecha más cercana desde hoy (incluido) que no se marcó realizada.
     * Arma el orden del día en solo lectura; las programadas más adelante esperan su turno.
     */
    public static function proxima(): ?self
    {
        return once(fn () => static::whereDate('fecha', '>=', today())->whereNull('realizada_en')
            ->orderBy('fecha')->orderBy('id')->first());
    }

    public function esProxima(): bool
    {
        return static::proxima()?->is($this) ?? false;
    }

    /**
     * La reunión en curso (D-084): la de hoy, o una de fecha futura que se marcó realizada (la más
     * cercana). Su orden del día lleva los botones de Pendientes, con ella preseleccionada para
     * dictaminar. Pasada su fecha deja de estar en curso: lo resuelto queda en su ficha.
     * Test: la_reunion_en_curso_muestra_el_orden_del_dia_con_acciones.
     */
    public static function enCurso(): ?self
    {
        return once(fn () => static::whereDate('fecha', '>=', today())
            ->where(fn ($q) => $q->whereDate('fecha', today())->orWhereNotNull('realizada_en'))
            ->orderBy('fecha')->orderBy('id')->first());
    }

    public function estaEnCurso(): bool
    {
        return static::enCurso()?->is($this) ?? false;
    }

    /** La próxima y la en curso arman orden del día (pantalla, PDF y Word). */
    public function tieneOrdenDelDia(): bool
    {
        return $this->esProxima() || $this->estaEnCurso();
    }

    /**
     * Una realizada que ya no arma orden del día (pasó su fecha): su orden del día se descarga
     * igual, pero con lo tratado en ella —lo resuelto—, para completarlo y subirlo (D-100).
     * Test: el_orden_del_dia_de_una_reunion_realizada_lista_solo_lo_tratado.
     */
    public function tieneOrdenDelDiaTratado(): bool
    {
        return $this->estaRealizada() && ! $this->tieneOrdenDelDia();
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
            $this->realizada_en !== null && $this->fecha->isFuture() => 'realizada',
            $this->fecha->isToday() => 'hoy',
            $this->fecha->isPast() => 'realizada',
            $this->esProxima() => 'proxima',
            default => 'programada',
        };
    }

    /**
     * Lo resuelto en la reunión, separado como en Pendientes (D-059, D-070): altas (elementos
     * aprobados), cambios (propuestas aprobadas o establecidas), bajas (eliminaciones) y rechazos
     * del comité (D-083/D-084: lo que volvió a borrador o se borró en la reunión). Una
     * carga de comité posterior cuenta como la aprobación que completa; y cada aprobación se
     * cuenta una sola vez, en la reunión que tiene vigente: si un registro de comité la corrigió,
     * deja de contar en la reunión original.
     * Requiere `actualizaciones` cargadas con `registrosComite` y `aprobacionOriginal.registrosComite`.
     * Tests: la_ficha_separa_lo_resuelto_en_altas_cambios_y_bajas,
     * una_aprobacion_cuyo_comite_se_corrigio_aparece_solo_en_la_reunion_vigente,
     * lo_rechazado_en_la_reunion_aparece_como_rechazo.
     *
     * Cada item es el registro asociado a esta reunión; su naturaleza sale de la aprobación
     * que representa.
     *
     * @return array<'alta'|'cambio'|'baja'|'rechazo', Collection<int, Actualizacion>>
     */
    public function resueltoPorNaturaleza(): array
    {
        $resuelto = ['alta' => collect(), 'cambio' => collect(), 'baja' => collect(), 'rechazo' => collect()];

        foreach ($this->actualizaciones as $actualizacion) {
            // El registro del rechazo del elemento, o la propuesta rechazada misma.
            if ($actualizacion->rechazado_por_id !== null) {
                $resuelto['rechazo']->push($actualizacion);

                continue;
            }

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
