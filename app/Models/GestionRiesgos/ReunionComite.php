<?php

namespace App\Models\GestionRiesgos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Reunión del comité (D-061): N° y fecha. Las aprobaciones, los cambios forzados y las cargas de
 * comité posteriores (Actualizacion) se asocian a una, y su ficha muestra lo resuelto en ella.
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

    /**
     * Reuniones para los selects de aprobación (id => etiqueta), la más reciente primero. Una
     * consulta por request aunque la pantalla tenga varios botones de aprobar.
     */
    public static function opciones(): Collection
    {
        return once(fn () => static::orderByDesc('fecha')->orderByDesc('id')->get()
            ->mapWithKeys(fn (self $r) => [$r->id => $r->etiqueta]));
    }

    /** "N° 12 del 05/11/2026", para selects e historial. */
    public function getEtiquetaAttribute(): string
    {
        return "N° {$this->numero} del {$this->fecha->format('d/m/Y')}";
    }
}
