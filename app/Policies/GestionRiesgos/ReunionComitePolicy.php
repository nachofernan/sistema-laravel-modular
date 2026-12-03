<?php

namespace App\Policies\GestionRiesgos;

use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;

/**
 * Reuniones del comité. Verlas (listado, ficha, orden del día) es de todo el módulo, con el
 * piso del rol Acceso (D-070): lo que muestran ya es público dentro del módulo (validado o
 * aprobado). El ABM es de coordinación del comité y admin, vía GestionRiesgos/Comites/Gestionar
 * (D-061). Una reunión con aprobaciones asociadas no se borra (la FK lo impide igual; acá se
 * evita el error).
 * Tests: un_usuario_del_modulo_ve_las_reuniones_pero_no_las_gestiona,
 * el_comite_y_el_admin_gestionan_reuniones, una_reunion_con_registros_no_se_puede_eliminar.
 */
class ReunionComitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('GestionRiesgos/Riesgos/Ver');
    }

    public function view(User $user, ReunionComite $reunion): bool
    {
        return $user->can('GestionRiesgos/Riesgos/Ver');
    }

    public function create(User $user): bool
    {
        return $user->can('GestionRiesgos/Comites/Gestionar');
    }

    public function update(User $user, ReunionComite $reunion): bool
    {
        return $user->can('GestionRiesgos/Comites/Gestionar');
    }

    public function delete(User $user, ReunionComite $reunion): bool
    {
        return $user->can('GestionRiesgos/Comites/Gestionar') && ! $reunion->actualizaciones()->exists();
    }
}
