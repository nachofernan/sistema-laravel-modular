@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-1">
        <h2 class="text-lg font-semibold text-gray-900">Documentación y OK de las áreas</h2>
        <div class="flex items-center gap-3">
            <x-seguimientooc.guardado :componente="$this->getId()" />
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="editar" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</button>
            @endcan
        </div>
    </div>
    <p class="text-sm text-gray-500 mb-4">Pedido de documentación al proveedor: <span class="font-medium text-gray-900">{{ $fecha($oc->fecha_pedido_documentacion) }}</span></p>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        @foreach (['RRHH' => $oc->fecha_ok_rrhh, 'Seguridad e Higiene' => $oc->fecha_ok_seh, 'Medio Ambiente' => $oc->fecha_ok_ma, 'Tesorería' => $oc->fecha_ok_tesoreria, 'Legales' => $oc->fecha_ok_legales] as $area => $f)
            <div class="rounded-md border p-3 {{ $f ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50' }}">
                <div class="text-xs text-gray-500">{{ $area }}</div>
                <div class="text-sm font-medium {{ $f ? 'text-green-800' : 'text-gray-500' }}">{{ $f ? 'OK '.$fecha($f) : 'Pendiente' }}</div>
            </div>
        @endforeach
    </div>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar documentación y OK de las áreas</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <x-seguimientooc.campo-fecha modelo="fecha_pedido_documentacion" label="Pedido de documentación al proveedor" />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-seguimientooc.campo-fecha modelo="fecha_ok_rrhh" label="OK de RRHH" />
                        <x-seguimientooc.campo-fecha modelo="fecha_ok_seh" label="OK de Seguridad e Higiene" />
                        <x-seguimientooc.campo-fecha modelo="fecha_ok_ma" label="OK de Medio Ambiente" />
                        <x-seguimientooc.campo-fecha modelo="fecha_ok_tesoreria" label="OK de Tesorería" />
                        <x-seguimientooc.campo-fecha modelo="fecha_ok_legales" label="OK de Legales" />
                    </div>
                    <p class="text-xs text-gray-500">Dejá una fecha vacía si el OK todavía está pendiente.</p>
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
