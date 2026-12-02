<x-app-layout>
    <x-page-header title="Editar rol: {{ $role->name }}">
        <x-slot:actions>
            <a href="{{ route('usuarios.roles.permissions', $role) }}"
               class="px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm rounded-md transition-colors">
                Permisos
            </a>
            <a href="{{ route('usuarios.roles.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-3xl mx-auto space-y-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <form action="{{ route('usuarios.roles.update', $role) }}" method="POST">
                @method('PUT')
                @csrf

                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nombre del rol</label>
                <div class="flex gap-2">
                    <input type="text" name="name" id="name" value="{{ old('name', $role->name) }}"
                           placeholder="Sistema/Rol"
                           class="flex-1 px-3 py-1.5 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <button type="submit"
                            class="px-4 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors">
                        Guardar
                    </button>
                </div>
                <p class="mt-1 text-xs text-gray-500">
                    Formato <span class="font-medium">Sistema/Rol</span>, por ejemplo <span class="font-medium">Proveedores/Documentación</span>.
                    El rol Plataforma/Admin es único y contempla todos los sistemas y permisos.
                </p>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            @livewire('usuarios.roles.usuarios', ['role' => $role])
        </div>
    </div>
</x-app-layout>
