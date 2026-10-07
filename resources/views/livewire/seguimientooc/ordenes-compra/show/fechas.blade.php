@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $esMaterial = $oc->tipo === 'material';
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Fechas</h2>
        <div class="flex items-center gap-3">
            <span x-data="{ visible: false }"
                  x-show="visible"
                  x-cloak
                  x-on:fechas-guardadas.window="visible = true; setTimeout(() => visible = false, 2500)"
                  class="text-sm text-green-600">Guardado</span>
            @can('SeguimientoOC/OC/Editar')
                @unless ($esMaterial)
                    <button wire:click="editar" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</button>
                @endunless
            @endcan
        </div>
    </div>

    <dl class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-4 text-sm">
        <div><dt class="text-gray-500">OC suscripta</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_oc_suscripta) }}</dd></div>
        @unless ($esMaterial)
            <div><dt class="text-gray-500">Inicio de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_inicio_obra) }}</dd></div>
            <div><dt class="text-gray-500">Fin de obra (según OC)</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_obra) }}</dd></div>
            <div><dt class="text-gray-500">Fin real de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_real_obra) }}</dd></div>
        @endunless
    </dl>

    @can('SeguimientoOC/OC/Editar')
    @unless ($esMaterial)
    <x-dialog-modal wire:model="open" maxWidth="md">
        <x-slot name="title">Editar fechas de obra</x-slot>

        <x-slot name="content">
            <div class="space-y-4">
                <div>
                    <label for="fecha_inicio_obra" class="block text-sm font-medium text-gray-700 mb-1">Inicio de obra</label>
                    <input type="date" id="fecha_inicio_obra" wire:model="fecha_inicio_obra"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('fecha_inicio_obra') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="fecha_fin_obra" class="block text-sm font-medium text-gray-700 mb-1">Fin de obra (según OC)</label>
                    <input type="date" id="fecha_fin_obra" wire:model="fecha_fin_obra"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('fecha_fin_obra') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="fecha_fin_real_obra" class="block text-sm font-medium text-gray-700 mb-1">Fin real de obra</label>
                    <input type="date" id="fecha_fin_real_obra" wire:model="fecha_fin_real_obra"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('fecha_fin_real_obra') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <div class="flex justify-between items-center w-full">
                <button wire:click="$set('open', false)"
                        class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 transition-colors">
                    Cancelar
                </button>
                <button wire:click="guardar"
                        class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 transition-colors">
                    Guardar
                </button>
            </div>
        </x-slot>
    </x-dialog-modal>
    @endunless
    @endcan
</div>
