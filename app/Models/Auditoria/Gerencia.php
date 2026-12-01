<?php

namespace App\Models\Auditoria;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marca de "gerencia a efectos de riesgo": las áreas del organigrama (usuarios.areas) que son tope
 * de la jerarquía de Auditoría. Vive en la base del módulo porque es una regla de Auditoría, no del
 * organigrama (Prensa es una Coordinación pero valida sus propios riesgos).
 */
class Gerencia extends Model
{
    protected $connection = 'auditoria';

    protected $table = 'gerencias';

    protected $fillable = ['area_id'];

    /** Relación cross-base resuelta en Eloquent (sin FK). */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
