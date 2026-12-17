<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Autorización de la revisión de la carga inicial (D-024), por elemento y por
 * gerencia firmante. Revisa el responsable o quien gestiona el área del
 * elemento dentro de esa gerencia; firma el responsable primario (permiso Firmar). Si el responsable es un
 * gerente de esa misma gerencia, sólo esa persona revisa y firma. El comité y
 * el auditor miran, no revisan ni firman. Se usa como
 * `$user->can('firmar', [RevisionInicial::class, $elemento, $gerencia])`.
 */
class RevisionInicialPolicy
{
    /**
     * Revisar es de colaboradores (permiso Revisar): un responsable primario firma o no firma. Si
     * el responsable es gerente de esta gerencia, nadie revisa: sólo ella firma.
     * Tests: el_coordinador_revisa_un_elemento_de_su_area_pero_no_lo_firma,
     * el_gerente_firma_pero_no_revisa, si_el_responsable_es_la_gerente_solo_ella_firma.
     */
    public function revisar(User $user, Model $elemento, Area $gerencia): bool
    {
        if (! $this->habilitada($user, $elemento, $gerencia)
            || ! $user->can('GestionRiesgos/RevisionInicial/Revisar')
            || $user->tieneRolResponsablePrimario()) {
            return false;
        }

        if ($this->responsableGerenteDe($elemento, $gerencia)) {
            return false;
        }

        if ($this->responsableDe($elemento)?->is($user)) {
            return true;
        }

        return $user->areaGerencia()?->is($gerencia)
            && $this->areasEnGerencia($elemento, $gerencia)->contains(fn ($areaId) => $user->puedeGestionarArea($areaId));
    }

    /**
     * Tests: el_gerente_firma_en_su_gerencia_y_no_en_otra,
     * si_el_responsable_es_la_gerente_solo_ella_firma.
     */
    public function firmar(User $user, Model $elemento, Area $gerencia): bool
    {
        if (! $this->habilitada($user, $elemento, $gerencia) || ! $user->can('GestionRiesgos/RevisionInicial/Firmar')) {
            return false;
        }

        if ($responsableGerente = $this->responsableGerenteDe($elemento, $gerencia)) {
            return $responsableGerente->is($user);
        }

        return $user->puedeGestionarArea($gerencia->id);
    }

    /**
     * Condiciones comunes: pantalla activa, elemento de la carga inicial (D-102),
     * usuario con área que no sea comité ni auditor (miran, no firman), la
     * gerencia es una de las que firman el elemento y el usuario puede verlo.
     * Tests: el_comite_y_el_auditor_no_revisan_ni_firman, con_el_flag_apagado_nadie_revisa_ni_firma,
     * no_se_firma_ni_revisa_un_elemento_que_no_es_de_la_carga.
     */
    private function habilitada(User $user, Model $elemento, Area $gerencia): bool
    {
        return config('gestionriesgos.revision_inicial.activa')
            && $elemento->carga_inicial
            && $user->area_id
            && ! $user->esSoloComite()
            && ! $user->esAuditor()
            && RevisionInicial::gerenciasDe($elemento)->contains('id', $gerencia->id)
            && Gate::forUser($user)->allows('view', $elemento);
    }

    /**
     * El responsable del elemento: en el riesgo, el gerente de su gerencia (D-077), así que la
     * revisión de un riesgo con gerente la completa sólo ella y nadie la marca revisada; en el
     * resto, su user_id.
     * Test: en_un_riesgo_solo_su_gerente_completa_la_revision_y_nadie_la_marca_revisada.
     */
    private function responsableDe(Model $elemento): ?User
    {
        return $elemento instanceof Riesgo ? $elemento->responsable() : $elemento->user;
    }

    /** El responsable del elemento, si es gerente de esta gerencia. */
    private function responsableGerenteDe(Model $elemento, Area $gerencia): ?User
    {
        $responsable = $this->responsableDe($elemento);

        return $responsable?->tieneRolResponsablePrimario() && $responsable->areaGerencia()?->is($gerencia)
            ? $responsable
            : null;
    }

    /** El área del elemento, si cae en esta gerencia. */
    private function areasEnGerencia(Model $elemento, Area $gerencia)
    {
        return collect([$elemento->area])
            ->filter(fn (?Area $area) => $area?->gerencia()?->is($gerencia))
            ->pluck('id');
    }
}
