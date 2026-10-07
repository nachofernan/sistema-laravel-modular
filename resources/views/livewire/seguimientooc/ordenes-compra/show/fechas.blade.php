@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Fechas</h2>
        <div class="flex items-center gap-3">
            <x-seguimientooc.guardado :componente="$this->getId()" />
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="editar" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</button>
            @endcan
        </div>
    </div>

    <dl class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-4 text-sm">
        <div><dt class="text-gray-500">Inicio de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_inicio_obra) }}</dd></div>
        <div><dt class="text-gray-500">Fin de obra (según OC)</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_obra) }}</dd></div>
        <div><dt class="text-gray-500">Fin real de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_real_obra) }}</dd></div>
    </dl>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="md">
            <x-slot name="title">Editar fechas de obra</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <x-seguimientooc.campo-fecha modelo="fecha_inicio_obra" label="Inicio de obra" />
                    <x-seguimientooc.campo-fecha modelo="fecha_fin_obra" label="Fin de obra (según OC)" />
                    <x-seguimientooc.campo-fecha modelo="fecha_fin_real_obra" label="Fin real de obra" />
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
    @endcan
</div>
