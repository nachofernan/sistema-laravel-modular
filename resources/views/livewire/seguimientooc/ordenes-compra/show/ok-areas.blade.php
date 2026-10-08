@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $areas = [
        'rrhh' => 'RRHH',
        'seh' => 'Seguridad e Higiene',
        'ma' => 'Medio Ambiente',
        'tesoreria' => 'Tesorería',
        'legales' => 'Legales',
    ];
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
        @foreach ($areas as $clave => $nombre)
            @php
                $f = $oc->{"fecha_ok_$clave"};
                $necesita = $oc->{"requiere_ok_$clave"};
            @endphp
            @php $pdf = $oc->okArchivo($clave); @endphp
            @if ($f)
                <div class="rounded-md border p-3 border-green-200 bg-green-50">
                    <div class="text-xs text-gray-500">{{ $nombre }}</div>
                    <div class="text-sm font-medium text-green-800">OK {{ $fecha($f) }}</div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                </div>
            @elseif (! $necesita)
                <div class="rounded-md border border-dashed p-3 border-gray-200 bg-white">
                    <div class="text-xs text-gray-400">{{ $nombre }}</div>
                    <div class="text-sm text-gray-400">No aplica</div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                </div>
            @else
                <div class="rounded-md border p-3 border-gray-200 bg-gray-50">
                    <div class="text-xs text-gray-500">{{ $nombre }}</div>
                    <div class="text-sm font-medium text-gray-500">Pendiente</div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                    @can('SeguimientoOC/OC/Editar')
                        <button type="button" wire:click="abrirSolicitud('{{ $clave }}')"
                                class="mt-1 text-xs text-blue-600 hover:text-blue-800 transition-colors">Solicitar OK</button>
                    @endcan
                </div>
            @endif
        @endforeach
    </div>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar documentación y OK de las áreas</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <x-seguimientooc.campo-fecha modelo="fecha_pedido_documentacion" label="Pedido de documentación al proveedor" />

                    <div class="space-y-3">
                        @foreach ($areas as $clave => $nombre)
                            @php $pdf = $oc->okArchivo($clave); @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                <x-seguimientooc.campo-fecha :modelo="'fecha_ok_'.$clave" :label="'OK de '.$nombre" />
                                <label class="inline-flex items-center text-sm text-gray-700 pb-2">
                                    <input type="checkbox" wire:model="requiere_ok_{{ $clave }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                                    Se necesita este OK
                                </label>
                                <div class="md:col-span-2 text-sm">
                                    @if ($pdf)
                                        <span class="text-gray-700">📄 {{ $pdf->file_name }}</span>
                                        <button type="button" wire:click="quitarPdf('{{ $clave }}')" wire:confirm="¿Quitar el PDF del OK de {{ $nombre }}?"
                                                class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar</button>
                                    @endif
                                    <input type="file" wire:model="pdfs.{{ $clave }}" accept="application/pdf"
                                           class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                                    @error("pdfs.$clave") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">Dejá la fecha vacía si el OK todavía está pendiente. Desmarcá «Se necesita» si este OK no hace falta para esta OC. Podés adjuntar un PDF por área (opcional, hasta 10 MB).</p>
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

        <x-dialog-modal wire:model="solicitudAbierta" maxWidth="md">
            <x-slot name="title">Solicitar el OK de {{ $areas[$solicitudArea] ?? '' }}</x-slot>

            <x-slot name="content">
                <div class="space-y-3">
                    <label for="solicitudEmail" class="block text-sm font-medium text-gray-700">Mail de destino</label>
                    <input type="email" id="solicitudEmail" wire:model="solicitudEmail" wire:keydown.enter="enviarSolicitud"
                           class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                    @error('solicitudEmail') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-500">Se envía un aviso «se solicita el OK» con los datos de la OC y un link para verla.</p>
                </div>
            </x-slot>

            <x-slot name="footer">
                <div class="flex justify-between items-center w-full">
                    <button wire:click="$set('solicitudAbierta', false)"
                            class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 transition-colors">
                        Cancelar
                    </button>
                    <button wire:click="enviarSolicitud"
                            class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 transition-colors">
                        Enviar
                    </button>
                </div>
            </x-slot>
        </x-dialog-modal>
    @endcan
</div>
