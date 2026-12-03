<?php

namespace App\Models\GestionRiesgos;

use App\Models\Usuarios\Area as AreaPlataforma;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * El área del organigrama de plataforma (usuarios.areas, jerarquía por `area_id`) vista desde
 * Gestión de Riesgos: suma los recorridos del árbol que usa la autorización por jerarquía. Un responsable
 * primario gestiona su área y todas sus sub-áreas. El tope ("gerencia" a efectos de riesgo) no es
 * el tipo de área del organigrama sino la marca propia del módulo (tabla `gerencias`, ver Gerencia).
 */
class Area extends AreaPlataforma
{
    use HasFactory;

    protected $table = 'areas';

    // padre/hijos redeclarados para que el árbol se recorra con esta clase (y sus métodos).
    public function padre(): BelongsTo
    {
        return $this->belongsTo(static::class, 'area_id');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(static::class, 'area_id')->orderBy('orden');
    }

    /**
     * IDs de esta área más todos sus descendientes, recorriendo `hijos`
     * recursivamente. Se usa para incluir sub-áreas en filtros/autorización.
     */
    public function obtenerIdsSubarbol(): array
    {
        $ids = [$this->id];
        foreach ($this->hijos as $hijo) {
            $ids = array_merge($ids, $hijo->obtenerIdsSubarbol());
        }

        return $ids;
    }

    /**
     * IDs de esta área más todos sus ancestros hasta la raíz. Complemento ascendente de
     * obtenerIdsSubarbol(); permite expresar "¿esta gerencia es ancestro-o-igual del área del
     * usuario?" como un whereIn contra esta lista.
     */
    public function obtenerIdsAncestros(): array
    {
        $ids = [$this->id];
        $area = $this;
        while ($area?->area_id) {
            $ids[] = $area->area_id;
            $area = static::find($area->area_id);
        }

        return $ids;
    }

    /**
     * Áreas cuyos usuarios pueden ser responsables de un elemento de esta área:
     * ella, sus sub-áreas y sus ancestros hasta la primera gerencia inclusive
     * (D-023). Base de OpcionesAreaResponsable.
     * Tests: el_responsable_puede_ser_de_un_area_ancestro,
     * el_responsable_no_puede_estar_por_encima_de_la_gerencia.
     */
    public function idsAreasDeResponsables(): array
    {
        $ids = $this->obtenerIdsSubarbol();
        $area = $this;
        while (! $area->esGerencia() && $area->area_id) {
            $area = static::find($area->area_id);
            $ids[] = $area->id;
        }

        return $ids;
    }

    /** true si $this es igual o ancestro del área con $areaId (recorre hacia arriba). */
    public function esAncestroOIgual(int $areaId): bool
    {
        if ($this->id === $areaId) {
            return true;
        }

        $area = static::find($areaId);
        while ($area?->area_id) {
            if ($area->area_id === $this->id) {
                return true;
            }
            $area = static::find($area->area_id);
        }

        return false;
    }

    /**
     * Si el área actúa como gerencia en Gestión de Riesgos (marca en la tabla `gerencias`), con
     * independencia de su tipo en el organigrama.
     * Test: un_area_marcada_como_gerencia_es_tope_aunque_su_tipo_sea_coordinacion.
     */
    public function esGerencia(): bool
    {
        return Gerencia::where('area_id', $this->id)->exists();
    }

    /**
     * Gerencia a la que pertenece esta área: la primera, empezando por sí misma y subiendo,
     * marcada como gerencia. Null si ninguna ancestro-o-igual lo está.
     */
    public function gerencia(): ?Area
    {
        $area = $this;
        while ($area) {
            if ($area->esGerencia()) {
                return $area;
            }
            $area = $area->area_id ? static::find($area->area_id) : null;
        }

        return null;
    }

    protected static function newFactory()
    {
        return \Database\Factories\GestionRiesgos\AreaFactory::new();
    }
}
