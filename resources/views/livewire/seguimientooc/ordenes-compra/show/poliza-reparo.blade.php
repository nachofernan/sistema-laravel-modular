@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $siNo = fn ($v) => $v === null ? '—' : ($v ? 'Sí' : 'No');
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Póliza de garantía de fondo de reparo</h2>
        <div class="flex items-center gap-3">
            <x-seguimientooc.guardado :componente="$this->getId()" />
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="editar" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</button>
            @endcan
        </div>
    </div>

    <dl class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-4 text-sm">
        <div><dt class="text-gray-500">Requerida</dt><dd class="font-medium text-gray-900">{{ $siNo($oc->poliza_reparo) }}</dd></div>
        <div><dt class="text-gray-500">Número</dt><dd class="font-medium text-gray-900">{{ $oc->poliza_reparo_numero ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Fecha</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_fecha) }}</dd></div>
        <div><dt class="text-gray-500">Fecha en que se debe devolver</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_fecha_devolucion) }}</dd></div>
        <div><dt class="text-gray-500">Devolución confirmada por el proveedor</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_devolucion_ok_proveedor) }}</dd></div>
        <div class="md:col-span-3"><dt class="text-gray-500">Observaciones</dt><dd class="text-gray-900">{{ $oc->poliza_reparo_observaciones ?? '—' }}</dd></div>
    </dl>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar póliza de garantía de fondo de reparo</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <div>
                        <label for="poliza_reparo" class="block text-sm font-medium text-gray-700 mb-1">Requerida</label>
                        <select id="poliza_reparo" wire:model="poliza_reparo"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Sin definir</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div>
                        <label for="poliza_reparo_numero" class="block text-sm font-medium text-gray-700 mb-1">Número de póliza</label>
                        <input type="text" id="poliza_reparo_numero" wire:model="poliza_reparo_numero" maxlength="50"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('poliza_reparo_numero') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-seguimientooc.campo-fecha modelo="poliza_reparo_fecha" label="Fecha" />
                        <x-seguimientooc.campo-fecha modelo="poliza_reparo_fecha_devolucion" label="Fecha en que se debe devolver" />
                    </div>
                    <x-seguimientooc.campo-fecha modelo="poliza_reparo_devolucion_ok_proveedor" label="Devolución confirmada por el proveedor" />
                    <div>
                        <label for="poliza_reparo_observaciones" class="block text-sm font-medium text-gray-700 mb-1">Observaciones</label>
                        <textarea id="poliza_reparo_observaciones" wire:model="poliza_reparo_observaciones" rows="3" maxlength="1000"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                        @error('poliza_reparo_observaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
    @endcan
</div>
