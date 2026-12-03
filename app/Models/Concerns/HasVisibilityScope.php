<?php

namespace App\Models\Concerns;

use App\Models\GestionRiesgos\Estado;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasVisibilityScope
{
    /**
     * Aprobado y validado son públicos para cualquiera; borrador/borrado se ve si
     * el área propia cae en la entidad, o si la entidad no tiene área (area_id
     * null) pero su responsable (user_id) sí cae en el área que este usuario
     * gestiona — "sin área" no es "público", manda el responsable y su cadena de
     * mando (ver VisibilidadSinAreaTest). GestionRiesgos/Admin ve todo. Los responsables se
     * resuelven aparte (whereIn de ids): viven en otra base, no hay whereHas cross-base.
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

        $propiaIds = $user->idsSubarbolPropio();

        return $query->where(fn ($q) => $q->whereIn('estado_id', $publicoIds)
            ->orWhereIn('area_id', $propiaIds)
            ->orWhere(fn ($q2) => $q2->whereNull('area_id')
                ->whereIn('user_id', User::whereIn('area_id', $propiaIds)->pluck('id'))
            )
        );
    }
}
