<?php

namespace App\Livewire\Usuarios\Roles;

use App\Models\User;
use App\Models\Usuarios\Role;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Usuarios que tienen un rol, con buscador para agregar y botón para quitar.
 * Se usa en Editar Rol y dentro del modal "Usuarios" de cada rol en el detalle del módulo.
 * Ver la lista queda librado a la pantalla que lo incluye (cada una tiene su permiso);
 * agregar y quitar exigen Usuarios/Roles/Editar. Pasan por User::sincronizarRoles()
 * para que quede en el historial del usuario y no se toquen sus otros roles.
 *
 * Cubierto por: RolUsuariosTest.
 */
class Usuarios extends Component
{
    public Role $role;

    public string $search = '';

    public function mount(Role $role)
    {
        $this->role = $role;
    }

    #[Computed]
    public function usuarios()
    {
        return User::role($this->role->name)
            ->with('area')
            ->orderBy('realname')
            ->get();
    }

    #[Computed]
    public function disponibles()
    {
        if (trim($this->search) === '') {
            return collect();
        }

        $term = '%'.trim($this->search).'%';

        return User::with('area')
            ->whereDoesntHave('roles', fn ($q) => $q->whereKey($this->role->id))
            ->where(function ($sub) use ($term) {
                $sub->where('realname', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('nombre', 'like', $term)
                    ->orWhere('apellido', 'like', $term)
                    ->orWhere('legajo', 'like', $term);
            })
            ->orderBy('realname')
            ->limit(10)
            ->get();
    }

    public function agregar(int $userId)
    {
        $this->authorizeEdit();

        $user = User::find($userId);
        if ($user) {
            $user->sincronizarRoles($user->getRoleNames()->push($this->role->name)->unique()->values()->all());
        }

        $this->search = '';
        $this->actualizado();
    }

    public function quitar(int $userId)
    {
        $this->authorizeEdit();

        $user = User::find($userId);
        if ($user) {
            $user->sincronizarRoles($user->getRoleNames()->reject(fn ($nombre) => $nombre === $this->role->name)->values()->all());
        }

        $this->actualizado();
    }

    /** Refresca las listas y avisa al botón "Usuarios (N)" del módulo para que actualice el conteo. */
    protected function actualizado(): void
    {
        unset($this->usuarios, $this->disponibles);
        $this->dispatch('usuarios-del-rol-actualizados', roleId: $this->role->id);
    }

    protected function authorizeEdit(): void
    {
        abort_unless(auth()->check() && auth()->user()->can('Usuarios/Roles/Editar'), 403);
    }

    public function render()
    {
        return view('livewire.usuarios.roles.usuarios');
    }
}
