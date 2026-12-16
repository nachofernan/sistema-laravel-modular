<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\User;

/**
 * Autorización de Objetivo por jerarquía de área: gerente gestiona su área y
 * sub-áreas, comité opera en cualquier área (User::puedeOperarEnArea, D-052).
 */
class ObjetivoPolicy
{
    /** Prefijo de los permisos spatie de este recurso (GestionRiesgos/<Recurso>/<Accion>). */
    private const RECURSO = 'GestionRiesgos/Objetivos';

    /**
     * Visibilidad: aprobado y validado son públicos; comité no ve borrador/borrado
     * ajenos (su área es la raíz del árbol, así que puedeGestionarArea() la
     * trataría como ancestro de cualquier otra — hay que cortar antes de llegar
     * ahí); cualquier otro caso requiere que el área efectiva de la entidad caiga en
     * su columna (D-090, puedeVerBorradorDeArea())
     * (ver areaEfectiva()).
     */
    public function view(User $user, Objetivo $objetivo): bool
    {
        if (! $user->can(self::RECURSO.'/Ver')) {
            return false;
        }
        $estado = $objetivo->estado?->nombre;
        if (in_array($estado, ['aprobado', 'validado'])) {
            return true;
        }
        if ($user->esAdminGestionRiesgos()) {
            return true;
        }
        if ($user->esSoloComite()) {
            return false;
        }

        return $user->puedeVerBorradorDeArea($this->areaEfectiva($objetivo));
    }

    public function create(User $user, mixed $areaId = null): bool
    {
        return $user->can(self::RECURSO.'/Editar') && $user->puedeGestionarArea($areaId);
    }

    public function update(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($objetivo));
    }

    /** Originar una propuesta o nota; ver RiesgoPolicy::proponer(). */
    public function proponer(User $user, Objetivo $objetivo): bool
    {
        return $this->update($user, $objetivo)
            || $user->puedeProponerComoAuditor($objetivo->estado?->nombre);
    }

    /**
     * Borrado directo (soft delete) de lo que todavía no está aprobado. Lo aprobado
     * no se borra directo: se propone (proponerEliminacion(), D-047, D-058).
     */
    public function delete(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($objetivo))
            && $objetivo->estado?->nombre !== 'aprobado';
    }

    /**
     * Proponer la eliminación de lo aprobado (D-047, D-058): quien gestiona el área,
     * salvo el auditor, si no tiene ya una eliminación pendiente. La aplica el
     * comité al aprobarla; si la propone el comité, se aplica en el acto.
     * Tests: EliminacionPorPropuestaTest.
     */
    public function proponerEliminacion(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($objetivo))
            && $objetivo->motivoBloqueoEliminacion() === null
            && Actualizacion::eliminacionPendienteDe($objetivo) === null;
    }

    /**
     * Un borrador interno no se valida: es gestión propia del área y primero hay
     * que quitarle el flag (D-044). Tests: un_borrador_interno_no_se_valida,
     * al_quitar_el_flag_el_borrador_se_valida.
     */
    public function validar(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($objetivo))
            && $objetivo->estado?->nombre === 'borrador'
            && ! $objetivo->interno;
    }

    public function aprobar(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Aprobar')
            && $user->puedeOperarEnArea($this->areaEfectiva($objetivo))
            && $objetivo->estado?->nombre === 'validado';
    }

    /**
     * Ver RiesgoPolicy::rechazar() (D-031). Si un riesgo lo necesita, el
     * controlador lo bloquea (Objetivo::motivoBloqueoRechazo()). Tests: RechazoComiteTest.
     */
    public function rechazar(User $user, Objetivo $objetivo): bool
    {
        if ($user->can(self::RECURSO.'/Aprobar') && $objetivo->estado?->nombre === 'validado') {
            return $user->puedeOperarEnArea($this->areaEfectiva($objetivo));
        }

        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($objetivo))
            && $objetivo->estado?->nombre === 'borrador';
    }

    /**
     * Área contra la que se evalúa el permiso: la propia si la tiene, o si no
     * tiene (area_id null) la de su responsable (user_id) — "sin área" no es
     * "gestionable por cualquiera", manda el responsable y su cadena de mando.
     */
    private function areaEfectiva(Objetivo $objetivo): ?int
    {
        return $objetivo->area_id ?? $objetivo->user?->area_id;
    }

    /**
     * Cancelar el envío a comité (D-083): quien lo envía (Validar, en su área), mientras espera al
     * comité. Vuelve a borrador sin dictamen.
     * Test: solo_quien_envia_cancela_el_envio_y_solo_mientras_espera_al_comite.
     */
    public function cancelarEnvio(User $user, Objetivo $objetivo): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($objetivo))
            && $objetivo->estado?->nombre === 'validado';
    }
}
