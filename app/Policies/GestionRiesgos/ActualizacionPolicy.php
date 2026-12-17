<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Autorización sobre transiciones de una Actualizacion individual. La Actualizacion
 * no tiene área ni permisos propios: el área y el permiso (Validar/Aprobar) son los
 * de la entidad `actualizable`.
 */
class ActualizacionPolicy
{
    /** Recurso de permisos de cada entidad que puede tener actualizaciones. */
    private const RECURSOS = [
        Riesgo::class => 'GestionRiesgos/Riesgos',
        Control::class => 'GestionRiesgos/Controles',
        Objetivo::class => 'GestionRiesgos/Objetivos',
        PlanAccion::class => 'GestionRiesgos/Planes',
        Tarea::class => 'GestionRiesgos/Tareas',
    ];

    /**
     * Quien valida la entidad relacionada, que gestione su área —o la de destino si la
     * propuesta la lleva a otra gerencia (Actualizacion::areaQueValida(), D-068)—, y sólo
     * si sigue en borrador.
     * Test: el_cambio_a_otra_gerencia_lo_valida_el_destino_y_no_el_origen.
     */
    public function validar(User $user, Actualizacion $actualizacion): bool
    {
        return $this->puede($user, $actualizacion->actualizable, 'Validar')
            && $user->puedeGestionarArea($actualizacion->areaQueValida())
            && $actualizacion->estado?->nombre === 'borrador';
    }

    /** Quien aprueba la entidad relacionada, sin restricción de área (potestad global del comité). */
    public function aprobar(User $user, Actualizacion $actualizacion): bool
    {
        return $this->puede($user, $actualizacion->actualizable, 'Aprobar')
            && $actualizacion->estado?->nombre === 'validado';
    }

    /**
     * Igual que validar(): quien valida y gestiona la entidad, sólo en borrador. Además quien
     * aprueba puede rechazar la propuesta ya validada que espera su aprobación, simétrico con
     * aprobar(): sobre lo que le llega, aprueba o rechaza. En borrador el autor no rechaza su
     * propia propuesta: la retira (cancelar(), D-099).
     * Tests: comite_puede_rechazar_una_actualizacion_validada_que_espera_su_aprobacion,
     * el_autor_de_una_propuesta_en_borrador_no_puede_rechazarla_pero_si_retirarla.
     */
    public function rechazar(User $user, Actualizacion $actualizacion): bool
    {
        if ($this->puede($user, $actualizacion->actualizable, 'Aprobar') && $actualizacion->estado?->nombre === 'validado') {
            return true;
        }

        return $user->id !== $actualizacion->user_id && $this->validar($user, $actualizacion);
    }

    /**
     * Cancelar el envío a comité de una propuesta (D-083): quien la envía (Validar sobre la
     * entidad, en el área que valida), mientras espera al comité sin haberse aplicado.
     * Test: cancelar_el_envio_de_una_propuesta_la_devuelve_a_borrador.
     */
    public function cancelarEnvio(User $user, Actualizacion $actualizacion): bool
    {
        return $this->puede($user, $actualizacion->actualizable, 'Validar')
            && $user->puedeGestionarArea($actualizacion->areaQueValida())
            && $actualizacion->estado?->nombre === 'validado'
            && empty($actualizacion->data['activated_by']);
    }

    /**
     * Cargar o corregir el comité de una aprobación (D-039): quien aprueba la entidad y sobre
     * un elemento aprobado. Con $aprobacion, tiene que ser una aprobación de ese mismo elemento;
     * sin ella, es la aprobación vigente desde la ficha. Se invoca como
     * can('registrarComite', [Actualizacion::class, $entidad, $aprobacion]).
     * Test: solo_el_comite_carga_el_comite_y_solo_sobre_una_aprobacion.
     */
    public function registrarComite(User $user, Model $entidad, ?Actualizacion $aprobacion = null): bool
    {
        if (! $this->puede($user, $entidad, 'Aprobar') || $entidad->estado?->nombre !== 'aprobado') {
            return false;
        }

        return $aprobacion === null || (
            $aprobacion->esAprobacion()
            && $aprobacion->actualizable_type === $entidad->getMorphClass()
            && (int) $aprobacion->actualizable_id === $entidad->id
        );
    }

    /** Sólo quien la creó, y sólo mientras sigue en borrador. */
    public function cancelar(User $user, Actualizacion $actualizacion): bool
    {
        return $user->id === $actualizacion->user_id
            && $actualizacion->estado?->nombre === 'borrador';
    }

    /** Permiso GestionRiesgos/<Recurso>/<$accion> del recurso de la entidad. */
    private function puede(User $user, ?Model $entidad, string $accion): bool
    {
        $recurso = $entidad ? (self::RECURSOS[$entidad::class] ?? null) : null;

        return $recurso !== null && $user->can("{$recurso}/{$accion}");
    }
}
