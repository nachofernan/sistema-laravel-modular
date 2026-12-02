<?php

namespace App\Livewire\Usuarios\Modulos\Show;

use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Botón "Usuarios (N)" de cada rol en el detalle del módulo. El modal muestra el
 * componente Usuarios\Roles\Usuarios (lista + agregar/quitar), montado solo al abrirlo.
 */
class RoleUsers extends Component
{
    public $open = false;

    public $modulo;

    public $role;

    public function mount($modulo, $role)
    {
        $this->modulo = $modulo;
        $this->role = $role;
    }

    public function showUsers()
    {
        $this->open = true;
    }

    /** Al agregar/quitar desde el modal se vuelve a renderizar para actualizar el conteo del botón. */
    #[On('usuarios-del-rol-actualizados')]
    public function refrescarConteo(int $roleId)
    {
        if ($roleId !== $this->role->id) {
            $this->skipRender();
        }
    }

    public function render()
    {
        return view('livewire.usuarios.modulos.show.role-users', [
            'usersCount' => $this->role->users()->count(),
        ]);
    }
}
