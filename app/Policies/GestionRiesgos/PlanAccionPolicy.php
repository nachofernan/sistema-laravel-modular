<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\User;

/**
 * Autorización de PlanAccion por jerarquía de área: gerente gestiona su área y
 * sub-áreas, comité opera en cualquier área (User::puedeOperarEnArea, D-052).
 */
class PlanAccionPolicy
{
    /** Prefijo de los permisos spatie de este recurso (GestionRiesgos/<Recurso>/<Accion>). */
    private const RECURSO = 'GestionRiesgos/Planes';

    /**
     * Visibilidad: aprobado y validado son públicos; comité no ve borrador/borrado
     * ajenos (su área es la raíz del árbol, así que puedeGestionarArea() la
     * trataría como ancestro de cualquier otra — hay que cortar antes de llegar
     * ahí); cualquier otro caso requiere que el área efectiva de la entidad caiga en
     * su columna (D-090, puedeVerBorradorDeArea())
     * (ver areaEfectiva()).
     */
    public function view(User $user, PlanAccion $planAccion): bool
    {
        if (! $user->can(self::RECURSO.'/Ver')) {
            return false;
        }
        $estado = $planAccion->estado?->nombre;
        if (in_array($estado, ['aprobado', 'validado'])) {
            return true;
        }
        if ($user->esAdminGestionRiesgos()) {
            return true;
        }
        if ($user->esSoloComite()) {
            return false;
        }

        return $user->puedeVerBorradorDeArea($this->areaEfectiva($planAccion));
    }

    public function create(User $user, mixed $areaId = null): bool
    {
        return $user->can(self::RECURSO.'/Editar') && $user->puedeGestionarArea($areaId);
    }

    public function update(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($planAccion));
    }

    /**
     * Originar una propuesta o nota; ver RiesgoPolicy::proponer(). También el Unidad de
     * Integridad sobre un plan de un riesgo de integridad (D-069).
     */
    public function proponer(User $user, PlanAccion $planAccion): bool
    {
        return $this->update($user, $planAccion)
            || $user->puedeProponerComoAuditor($planAccion->estado?->nombre)
            || $user->puedeAsesorarEnIntegridad($planAccion);
    }

    /**
     * Crear una tarea nueva desde el plan, para cualquier área (D-030): quien
     * gestiona el plan, salvo el auditor, que no crea elementos (D-020). La Unidad
     * de Integridad también en un plan ajeno de un riesgo de integridad, pero ahí
     * el vínculo con el plan queda como propuesta (GestionTareas::guardarNuevaTarea(), D-069).
     * Tests: quien_no_gestiona_el_plan_no_puede_crear_tareas_desde_el, el_auditor_no_crea_tareas_desde_un_plan,
     * la_unidad_crea_una_tarea_en_un_plan_ajeno_y_el_vinculo_queda_propuesto.
     */
    public function crearTarea(User $user, PlanAccion $planAccion): bool
    {
        return $user->can('GestionRiesgos/Tareas/Editar')
            && ($this->update($user, $planAccion) || $user->puedeAsesorarEnIntegridad($planAccion));
    }

    /**
     * Borrado directo (soft delete) de lo que todavía no está aprobado. Lo aprobado
     * no se borra directo: se propone (proponerEliminacion(), D-047, D-058).
     */
    public function delete(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($planAccion))
            && $planAccion->estado?->nombre !== 'aprobado';
    }

    /**
     * Proponer la eliminación de lo aprobado (D-047, D-058): quien gestiona el área,
     * salvo el auditor, si no tiene ya una eliminación pendiente. La aplica el
     * comité al aprobarla; si la propone el comité, se aplica en el acto.
     * Tests: EliminacionPorPropuestaTest.
     */
    public function proponerEliminacion(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($planAccion))
            && $planAccion->motivoBloqueoEliminacion() === null
            && Actualizacion::eliminacionPendienteDe($planAccion) === null;
    }

    /**
     * Un borrador interno no se valida: es gestión propia del área y primero hay
     * que quitarle el flag (D-044). Tests: un_borrador_interno_no_se_valida,
     * al_quitar_el_flag_el_borrador_se_valida.
     */
    public function validar(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($planAccion))
            && $planAccion->estado?->nombre === 'borrador'
            && ! $planAccion->interno;
    }

    public function aprobar(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Aprobar')
            && $user->puedeOperarEnArea($this->areaEfectiva($planAccion))
            && $planAccion->estado?->nombre === 'validado';
    }

    /**
     * Ver RiesgoPolicy::rechazar() (D-031). Si un riesgo lo necesita, el
     * controlador lo bloquea (PlanAccion::motivoBloqueoRechazo()). Tests: RechazoComiteTest.
     */
    public function rechazar(User $user, PlanAccion $planAccion): bool
    {
        if ($user->can(self::RECURSO.'/Aprobar') && $planAccion->estado?->nombre === 'validado') {
            return $user->puedeOperarEnArea($this->areaEfectiva($planAccion));
        }

        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($planAccion))
            && $planAccion->estado?->nombre === 'borrador';
    }

    /**
     * Área contra la que se evalúa el permiso: la propia si la tiene, o si no
     * tiene (area_id null) la de su responsable (user_id) — "sin área" no es
     * "gestionable por cualquiera", manda el responsable y su cadena de mando.
     */
    private function areaEfectiva(PlanAccion $planAccion): ?int
    {
        return $planAccion->area_id ?? $planAccion->user?->area_id;
    }

    /**
     * Cancelar el envío a comité (D-083): quien lo envía (Validar, en su área), mientras espera al
     * comité. Vuelve a borrador sin dictamen.
     * Test: solo_quien_envia_cancela_el_envio_y_solo_mientras_espera_al_comite.
     */
    public function cancelarEnvio(User $user, PlanAccion $planAccion): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($planAccion))
            && $planAccion->estado?->nombre === 'validado';
    }
}
