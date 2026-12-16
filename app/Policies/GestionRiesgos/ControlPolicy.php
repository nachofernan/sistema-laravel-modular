<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;

/**
 * Autorización de Control por jerarquía de área: gerente gestiona su área y
 * sub-áreas, comité opera en cualquier área (User::puedeOperarEnArea, D-052).
 */
class ControlPolicy
{
    /** Prefijo de los permisos spatie de este recurso (GestionRiesgos/<Recurso>/<Accion>). */
    private const RECURSO = 'GestionRiesgos/Controles';

    /**
     * Visibilidad: aprobado y validado son públicos; comité no ve borrador/borrado
     * ajenos (su área es la raíz del árbol, así que puedeGestionarArea() la
     * trataría como ancestro de cualquier otra — hay que cortar antes de llegar
     * ahí); cualquier otro caso requiere que el área efectiva de la entidad caiga en
     * su columna (D-090, puedeVerBorradorDeArea())
     * (ver areaEfectiva()).
     */
    public function view(User $user, Control $control): bool
    {
        if (! $user->can(self::RECURSO.'/Ver')) {
            return false;
        }
        $estado = $control->estado?->nombre;
        if (in_array($estado, ['aprobado', 'validado'])) {
            return true;
        }
        if ($user->esAdminGestionRiesgos()) {
            return true;
        }
        if ($user->esSoloComite()) {
            return false;
        }

        return $user->puedeVerBorradorDeArea($this->areaEfectiva($control));
    }

    public function create(User $user, mixed $areaId = null): bool
    {
        return $user->can(self::RECURSO.'/Editar') && $user->puedeGestionarArea($areaId);
    }

    public function update(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($control));
    }

    /** Originar una propuesta o nota; ver RiesgoPolicy::proponer(). */
    public function proponer(User $user, Control $control): bool
    {
        return $this->update($user, $control)
            || $user->puedeProponerComoAuditor($control->estado?->nombre);
    }

    /**
     * Registrar un testeo de la evidencia de cumplimiento de la relación con
     * $riesgo (D-040): sólo el auditor, de cualquier área, con el control aprobado
     * y el riesgo validado o aprobado. Es lo único que se aplica sin pasar por el
     * ciclo, por eso nadie más lo tiene, ni el comité.
     * Tests: un_auditor_registra_un_testeo_y_se_aplica_en_el_acto,
     * nadie_mas_que_el_auditor_registra_un_testeo,
     * el_auditor_no_testea_si_el_control_no_esta_aprobado.
     */
    public function testear(User $user, Control $control, Riesgo $riesgo): bool
    {
        return $user->can('GestionRiesgos/Controles/Testear')
            && $control->estado?->nombre === 'aprobado'
            && in_array($riesgo->estado?->nombre, ['validado', 'aprobado'], true);
    }

    /**
     * Cambiar en el acto el cuestionario de un control aprobado (D-051): sólo el
     * auditor, de cualquier área, como el testeo. No pasa por el gerente ni por
     * el comité; el área sigue pudiendo proponer por el circuito de siempre.
     * Tests: el_auditor_reevalua_un_control_aprobado_de_otra_area_en_el_acto,
     * el_auditor_no_reevalua_un_control_en_borrador_o_validado,
     * quien_no_es_auditor_no_reevalua.
     */
    public function reevaluar(User $user, Control $control): bool
    {
        return $user->can('GestionRiesgos/Controles/Testear') && $control->estado?->nombre === 'aprobado';
    }

    /**
     * Borrado directo (soft delete) de lo que todavía no está aprobado. Lo aprobado
     * no se borra directo: se propone (proponerEliminacion(), D-047, D-058).
     */
    public function delete(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($control))
            && $control->estado?->nombre !== 'aprobado';
    }

    /**
     * Proponer la eliminación de lo aprobado (D-047, D-058): quien gestiona el área,
     * salvo el auditor, si no tiene ya una eliminación pendiente. La aplica el
     * comité al aprobarla; si la propone el comité, se aplica en el acto.
     * Tests: EliminacionPorPropuestaTest.
     */
    public function proponerEliminacion(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Editar')
            && $user->puedeOperarEnArea($this->areaEfectiva($control))
            && $control->motivoBloqueoEliminacion() === null
            && Actualizacion::eliminacionPendienteDe($control) === null;
    }

    /**
     * Un borrador interno no se valida: es gestión propia del área y primero hay
     * que quitarle el flag (D-044). Tests: un_borrador_interno_no_se_valida,
     * al_quitar_el_flag_el_borrador_se_valida.
     */
    public function validar(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($control))
            && $control->estado?->nombre === 'borrador'
            && ! $control->interno;
    }

    public function aprobar(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Aprobar')
            && $user->puedeOperarEnArea($this->areaEfectiva($control))
            && $control->estado?->nombre === 'validado';
    }

    /** Ver RiesgoPolicy::rechazar() (D-031). Tests: RechazoComiteTest. */
    public function rechazar(User $user, Control $control): bool
    {
        if ($user->can(self::RECURSO.'/Aprobar') && $control->estado?->nombre === 'validado') {
            return $user->puedeOperarEnArea($this->areaEfectiva($control));
        }

        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($control))
            && $control->estado?->nombre === 'borrador';
    }

    /**
     * Área contra la que se evalúa el permiso: la propia si la tiene, o si no
     * tiene (area_id null) la de su responsable (user_id) — "sin área" no es
     * "gestionable por cualquiera", manda el responsable y su cadena de mando.
     */
    private function areaEfectiva(Control $control): ?int
    {
        return $control->area_id ?? $control->user?->area_id;
    }

    /**
     * Cancelar el envío a comité (D-083): quien lo envía (Validar, en su área), mientras espera al
     * comité. Vuelve a borrador sin dictamen.
     * Test: solo_quien_envia_cancela_el_envio_y_solo_mientras_espera_al_comite.
     */
    public function cancelarEnvio(User $user, Control $control): bool
    {
        return $user->can(self::RECURSO.'/Validar')
            && $user->puedeGestionarArea($this->areaEfectiva($control))
            && $control->estado?->nombre === 'validado';
    }
}
