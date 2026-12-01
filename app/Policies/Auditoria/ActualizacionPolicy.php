<?php

namespace App\Policies\Auditoria;

use App\Models\Auditoria\Actualizacion;
use App\Models\Auditoria\Control;
use App\Models\Auditoria\Objetivo;
use App\Models\Auditoria\PlanAccion;
use App\Models\Auditoria\Riesgo;
use App\Models\Auditoria\Tarea;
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
        Riesgo::class => 'Auditoria/Riesgos',
        Control::class => 'Auditoria/Controles',
        Objetivo::class => 'Auditoria/Objetivos',
        PlanAccion::class => 'Auditoria/Planes',
        Tarea::class => 'Auditoria/Tareas',
    ];

    /** Quien valida la entidad relacionada, que gestione su área, y sólo si sigue en borrador. */
    public function validar(User $user, Actualizacion $actualizacion): bool
    {
        return $this->puede($user, $actualizacion->actualizable, 'Validar')
            && $user->puedeGestionarArea($actualizacion->actualizable?->area_id)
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
     * aprobar(): sobre lo que le llega, aprueba o rechaza.
     * Test: comite_puede_rechazar_una_actualizacion_validada_que_espera_su_aprobacion.
     */
    public function rechazar(User $user, Actualizacion $actualizacion): bool
    {
        if ($this->puede($user, $actualizacion->actualizable, 'Aprobar') && $actualizacion->estado?->nombre === 'validado') {
            return true;
        }

        return $this->validar($user, $actualizacion);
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

    /** Permiso Auditoria/<Recurso>/<$accion> del recurso de la entidad. */
    private function puede(User $user, ?Model $entidad, string $accion): bool
    {
        $recurso = $entidad ? (self::RECURSOS[$entidad::class] ?? null) : null;

        return $recurso !== null && $user->can("{$recurso}/{$accion}");
    }
}
