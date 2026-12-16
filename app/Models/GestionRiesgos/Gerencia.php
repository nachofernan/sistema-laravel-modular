<?php

namespace App\Models\GestionRiesgos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marca de "gerencia a efectos de riesgo": las áreas del organigrama (usuarios.areas) que son tope
 * de la jerarquía de Gestión de Riesgos. Vive en la base del módulo porque es una regla de Gestión de Riesgos, no del
 * organigrama (Prensa es una Coordinación pero valida sus propios riesgos).
 */
class Gerencia extends Model
{
    protected $connection = 'gestionriesgos';

    protected $table = 'gerencias';

    protected $fillable = ['area_id'];

    /**
     * Gerencia elegida en los listados y en el panel de reuniones de comité, en la sesión
     * (D-095, D-096); 'todas' = sin filtro.
     */
    public const SESION_LISTADOS = 'gestionriesgos.listados.gerencia';

    /** Relación cross-base resuelta en Eloquent (sin FK). */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
