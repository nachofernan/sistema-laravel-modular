<?php

namespace App\Models\Concerns;

use App\Models\GestionRiesgos\Estado;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasVisibilityScope
{
    /**
     * Aprobado y validado son públicos para cualquiera; borrador/borrado se ve si
     * el área de la entidad cae en la columna del usuario (D-090: su área, sus
     * sub-áreas y sus ancestros hasta la gerencia, User::idsColumnaBorradorPropia()),
     * o si la entidad no tiene área (area_id null) pero su responsable (user_id) sí
     * cae en esa columna — "sin área" no es "público", manda el responsable (ver
     * VisibilidadSinAreaTest). GestionRiesgos/Admin ve todo. Los responsables se
     * resuelven aparte (whereIn de ids): viven en otra base, no hay whereHas cross-base.
     * Tests: el_scope_respeta_la_columna_de_borradores_con_tope_en_la_gerencia.
     */
    public function scopeVisiblePara(Builder $query, User $user): Builder
    {
        if ($user->esAdminGestionRiesgos()) {
            return $query;
        }

        $publicoIds = array_filter([Estado::aprobado()?->id, Estado::validado()?->id]);

        if ($user->esSoloComite()) {
            return $query->whereIn('estado_id', $publicoIds);
        }

        $propiaIds = $user->idsColumnaBorradorPropia();

        return $query->where(fn ($q) => $q->whereIn('estado_id', $publicoIds)
            ->orWhereIn('area_id', $propiaIds)
            ->orWhere(fn ($q2) => $q2->whereNull('area_id')
                ->whereIn('user_id', User::whereIn('area_id', $propiaIds)->pluck('id'))
            )
        );
    }
}
