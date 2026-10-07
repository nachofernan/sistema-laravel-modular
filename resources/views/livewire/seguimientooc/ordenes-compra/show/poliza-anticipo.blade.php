@php
    $siNo = fn ($v) => $v === null ? '—' : ($v ? 'Sí' : 'No');
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Póliza de anticipo financiero</h2>
        <div class="flex items-center gap-3">
            <x-seguimientooc.guardado :componente="$this->getId()" />
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="editar" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</button>
            @endcan
        </div>
    </div>

    <p class="text-sm font-medium text-gray-900">{{ $siNo($oc->poliza_anticipo) }}</p>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="sm">
            <x-slot name="title">Póliza de anticipo financiero</x-slot>

            <x-slot name="content">
                <label for="poliza_anticipo" class="block text-sm font-medium text-gray-700 mb-1">Requerida</label>
                <select id="poliza_anticipo" wire:model="poliza_anticipo"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Sin definir</option>
                    <option value="1">Sí</option>
                    <option value="0">No</option>
                </select>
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
    @endcan
</div>
