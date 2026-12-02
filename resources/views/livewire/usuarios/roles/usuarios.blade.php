<div>
    @can('Usuarios/Roles/Editar')
        <div class="relative mb-3">
            <label for="buscar-usuario-rol-{{ $role->id }}" class="block text-xs font-medium text-gray-600 mb-1">Agregar usuario</label>
            <input type="text" id="buscar-usuario-rol-{{ $role->id }}"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Buscar por nombre, usuario o legajo..."
                   autocomplete="off"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">

            @if (trim($search) !== '')
                <div class="mt-1 border border-gray-200 rounded-md divide-y divide-gray-100 max-h-60 overflow-y-auto bg-white shadow-sm">
                    @forelse ($this->disponibles as $u)
                        <div class="flex items-center justify-between gap-3 px-3 py-2" wire:key="rol-{{ $role->id }}-disponible-{{ $u->id }}">
                            <div class="min-w-0">
                                <div class="text-sm text-gray-900 truncate">{{ $u->nombreCompleto }}</div>
                                <div class="text-xs text-gray-500 truncate">{{ $u->name }} · {{ $u->area?->nombre ?? 'Sin área' }}</div>
                            </div>
                            <button type="button" wire:click="agregar({{ $u->id }})"
                                    class="shrink-0 px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs rounded-md transition-colors">
                                Agregar
                            </button>
                        </div>
                    @empty
                        <div class="px-3 py-2 text-sm text-gray-500">Nadie sin este rol coincide con la búsqueda.</div>
                    @endforelse
                </div>
            @endif
        </div>
    @endcan

    <div class="flex items-center justify-between mb-1">
        <span class="text-xs font-medium text-gray-600">Usuarios con este rol</span>
        <span class="text-xs text-gray-500">{{ $this->usuarios->count() }}</span>
    </div>

    <div class="border border-gray-200 rounded-md divide-y divide-gray-100 max-h-80 overflow-y-auto">
        @forelse ($this->usuarios as $usuario)
            <div class="flex items-center justify-between gap-3 px-3 py-2" wire:key="rol-{{ $role->id }}-usuario-{{ $usuario->id }}">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-7 w-7 shrink-0 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-medium">
                        {{ mb_strtoupper(mb_substr($usuario->realname ?: $usuario->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm text-gray-900 truncate">{{ $usuario->nombreCompleto }}</div>
                        <div class="text-xs text-gray-500 truncate">{{ $usuario->name }} · {{ $usuario->area?->nombre ?? 'Sin área' }}</div>
                    </div>
                </div>
                @can('Usuarios/Roles/Editar')
                    <button type="button"
                            wire:click="quitar({{ $usuario->id }})"
                            wire:confirm="¿Quitar el rol {{ $role->name }} a {{ $usuario->nombreCompleto }}?"
                            class="shrink-0 text-xs text-red-600 hover:text-red-800">
                        Quitar
                    </button>
                @endcan
            </div>
        @empty
            <div class="px-3 py-3 text-sm text-gray-500">Ningún usuario tiene este rol todavía.</div>
        @endforelse
    </div>
</div>
