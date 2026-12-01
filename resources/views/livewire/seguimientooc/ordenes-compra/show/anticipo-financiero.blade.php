<x-seguimientooc.tarjeta titulo="Anticipo financiero" :componente="$this->getId()" editable>
    <x-slot:insignia>
        @if (! $oc->anticipo_financiero)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">No lleva</span>
        @elseif ($oc->anticipo_fecha_pago)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Pagado</span>
        @else
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Pendiente de pago</span>
        @endif
    </x-slot:insignia>

    <p class="text-sm {{ $oc->anticipo_financiero ? 'text-gray-700' : 'text-gray-400' }}">
        @if (! $oc->anticipo_financiero)
            Esta OC no lleva anticipo financiero.
        @elseif ($oc->anticipo_fecha_pago)
            El anticipo se pagó el {{ $oc->anticipo_fecha_pago->format('d/m/Y') }}.
        @else
            Esta OC lleva anticipo y todavía no se pagó.
        @endif
    </p>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="sm">
            <x-slot name="title">Anticipo financiero</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <div>
                        <label for="anticipo_financiero" class="block text-sm font-medium text-gray-700 mb-1">Lleva anticipo</label>
                        <select id="anticipo_financiero" wire:model.live="anticipo_financiero"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="0">No</option>
                            <option value="1">Sí</option>
                        </select>
                        @error('anticipo_financiero') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($anticipo_financiero === '1')
                        <div>
                            <x-seguimientooc.campo-fecha modelo="anticipo_fecha_pago" label="Fecha de pago" />
                            <p class="mt-1 text-xs text-gray-500">Dejala vacía si todavía no se pagó.</p>
                        </div>
                    @endif
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
