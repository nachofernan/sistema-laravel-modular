<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;

/**
 * Autorización de Riesgo por jerarquía de área: gerente gestiona su área y
 * sub-áreas, comité opera en cualquier área (User::puedeOperarEnArea, D-052). El riesgo
 * pertenece sólo a su area_id, como el resto de las entidades.
 * Tests: RiesgoAccesoPorAreaTest, VisibilidadTest.
 */
class RiesgoPolicy
{
    /** Prefijo de los permisos spatie de este recurso (GestionRiesgos/<Recurso>/<Accion>). */
    private const RECURSO = 'GestionRiesgos/Riesgos';

    /**
     * Visibilidad: sin el permiso Ver no se ve nada; aprobado y validado son
     * públicos; GestionRiesgos/Admin ve todo; comité no ve borrador/borrado ajenos;
     * cualquier otro caso requiere que el área del riesgo caiga en su columna
     * (D-090, puedeVerBorradorDeArea()): ver no es gestionar.
     */
    public function view(User $user, Riesgo $riesgo): bool
    {
        if (! $user->can(self::RECURSO.'/Ver')) {
            return false;
        }
        $estado = $riesgo->estado?->nombre;
        if (in_array($estado, ['aprobado', 'validado'])) {
            return true;
        }
        if ($user->esAdminGestionRiesgos()) {
            return true;
        }
        if ($user->esSoloComite()) {
            return false;
        }

        return $user->puedeVerBorradorDeArea($riesgo->area_id);
    }

    public function create(User $user, mixed $areaId = null): bool
    {
        return $user->can(self::RECURSO.'/Editar') && $user->puedeGestionarArea($areaId);
    }

    public function update(User $user, Riesgo $riesgo): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($riesgo->area_id);
    }

    /**
     * Originar una propuesta de cambio o una nota (ficha, bloques de relaciones,
     * conversación, recálculo). Quien gestiona el riesgo, o un auditor sobre uno
     * validado/aprobado de cualquier gerencia (D-020). No habilita mutar directo:
     * eso sigue siendo update().
     */
    public function proponer(User $user, Riesgo $riesgo): bool
    {
        return $this->update($user, $riesgo)
            || $user->puedeProponerComoAuditor($riesgo->estado?->nombre);
    }

    /**
     * Proponer altas y bajas de planes del riesgo (bloque Planes): quien propone sobre el riesgo
     * o el Unidad de Integridad sobre uno de integridad validado o aprobado (D-069). A la unidad
     * no le abre nada más del riesgo.
     * Tests: la_unidad_propone_un_plan_en_un_riesgo_de_corrupcion_y_lo_valida_el_dueno,
     * la_unidad_no_propone_en_un_riesgo_que_no_es_de_corrupcion.
     */
    public function proponerPlanes(User $user, Riesgo $riesgo): bool
    {
        return $this->proponer($user, $riesgo) || $user->puedeAsesorarEnIntegridad($riesgo);
    }

    /**
     * Proponer la eliminación (D-047): quien gestiona el área, salvo el auditor, sobre
     * un riesgo aprobado que no tenga ya una eliminación pendiente. La aplica el
     * comité al aprobarla; si la propone el comité, se aplica en el acto.
     * Tests: EliminacionRiesgoTest.
     */
    public function delete(User $user, Riesgo $riesgo): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($riesgo->area_id)
            && $riesgo->motivoBloqueoEliminacion() === null
            && Actualizacion::eliminacionPendienteDe($riesgo) === null;
    }

    /**
     * Un borrador interno no se valida: es gestión propia del área y primero hay
     * que quitarle el flag (D-044). Tests: un_borrador_interno_no_se_valida,
     * al_quitar_el_flag_el_borrador_se_valida.
     */
    public function validar(User $user, Riesgo $riesgo): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($riesgo->area_id)
            && $riesgo->estado?->nombre === 'borrador'
            && ! $riesgo->interno;
    }

    public function aprobar(User $user, Riesgo $riesgo): bool
    {
        return $user->can(self::RECURSO.'/Aprobar')
            && $user->puedeOperarEnArea($riesgo->area_id)
            && $riesgo->estado?->nombre === 'validado';
    }

    /**
     * Rechazo definitivo (pasa a borrado): el gerente sobre un borrador de su área,
     * o el comité sobre lo validado que le llega para aprobar (D-031). El motivo lo
     * exige el controlador. Tests: RechazoComiteTest.
     */
    public function rechazar(User $user, Riesgo $riesgo): bool
    {
        if ($user->can(self::RECURSO.'/Aprobar') && $riesgo->estado?->nombre === 'validado') {
            return $user->puedeOperarEnArea($riesgo->area_id);
        }

        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($riesgo->area_id)
            && $riesgo->estado?->nombre === 'borrador';
    }

    /**
     * Cancelar el envío a comité (D-083): quien lo envía (Validar, en su área), mientras espera al
     * comité. Vuelve a borrador sin dictamen.
     * Test: solo_quien_envia_cancela_el_envio_y_solo_mientras_espera_al_comite.
     */
    public function cancelarEnvio(User $user, Riesgo $riesgo): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($riesgo->area_id)
            && $riesgo->estado?->nombre === 'validado';
    }
}
