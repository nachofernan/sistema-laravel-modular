<?php

namespace App\Models\GestionRiesgos;

use App\Enums\GestionRiesgos\MetodoEvaluacion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Catálogo de tipos de Riesgo (clasificación, no tiene ciclo de vida propio).
 * `restringe_respuesta` marca los tipos que no admiten transferir el riesgo a un
 * tercero ni convivir con él (hoy, Corrupción): ver RespuestaRiesgo::restringidas().
 * `es_integridad` marca los tipos de integridad (hoy, Corrupción): sus riesgos admiten
 * objetivos PEIS (D-054) y planes del Oficial de Cumplimiento (D-069). Ver Riesgo::esDeIntegridad().
 * `metodo_evaluacion` dice con qué wizard se calculan impacto y probabilidad de
 * sus riesgos (hoy, sólo Ambiental usa el suyo; D-043).
 */
class TipoRiesgo extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'gestionriesgos';

    protected $table = 'tipos_riesgo';

    protected $fillable = [
        'nombre',
        'descripcion',
        'restringe_respuesta',
        'es_integridad',
        'metodo_evaluacion',
    ];

    protected $casts = [
        'restringe_respuesta' => 'boolean',
        'es_integridad' => 'boolean',
        'metodo_evaluacion' => MetodoEvaluacion::class,
    ];

    public function riesgos(): HasMany
    {
        return $this->hasMany(Riesgo::class, 'tipo_riesgo_id');
    }
}
