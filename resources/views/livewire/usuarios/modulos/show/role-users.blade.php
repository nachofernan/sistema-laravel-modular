<div>
    <!-- Botón para mostrar usuarios -->
    <button wire:click="showUsers"
            class="inline-flex items-center px-2 py-1 bg-blue-500 hover:bg-blue-600 text-white text-xs rounded transition-colors">
        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
        </svg>
        Usuarios ({{ $usersCount }})
    </button>

    <!-- Modal: lista de usuarios del rol, con agregar/quitar para quien puede editar roles -->
    <x-dialog-modal wire:model="open">
        <x-slot name="title">
            <h3 class="text-lg font-medium text-gray-900">Usuarios con el rol</h3>
            <p class="text-sm text-gray-500">{{ $role->name }}</p>
        </x-slot>

        <x-slot name="content">
            @if ($open)
                @livewire('usuarios.roles.usuarios', ['role' => $role], key('rol-usuarios-'.$role->id))
            @endif
        </x-slot>

        <x-slot name="footer">
            <button wire:click="$set('open', false)"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-md transition-colors">
                Cerrar
            </button>
        </x-slot>
    </x-dialog-modal>
</div>
