<?php

namespace App\Policies\Auditoria;

use App\Models\Auditoria\ReunionComite;
use App\Models\User;

/**
 * ABM de reuniones del comité (D-061): sólo coordinación del comité y admin del módulo, vía el
 * permiso Auditoria/Comites/Gestionar. Una reunión con aprobaciones asociadas no se borra (la FK
 * lo impide igual; acá se evita el error).
 * Tests: ReunionComiteTest.
 */
class ReunionComitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('Auditoria/Comites/Gestionar');
    }

    public function view(User $user, ReunionComite $reunion): bool
    {
        return $user->can('Auditoria/Comites/Gestionar');
    }

    public function create(User $user): bool
    {
        return $user->can('Auditoria/Comites/Gestionar');
    }

    public function update(User $user, ReunionComite $reunion): bool
    {
        return $user->can('Auditoria/Comites/Gestionar');
    }

    public function delete(User $user, ReunionComite $reunion): bool
    {
        return $user->can('Auditoria/Comites/Gestionar') && ! $reunion->actualizaciones()->exists();
    }
}
