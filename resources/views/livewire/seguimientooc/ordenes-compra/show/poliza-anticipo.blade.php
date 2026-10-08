<x-seguimientooc.tarjeta titulo="Póliza de anticipo financiero" :componente="$this->getId()" editable>
    <x-slot:insignia>
        <x-seguimientooc.insignia-requerida :valor="$oc->poliza_anticipo" />
    </x-slot:insignia>

    <p class="text-sm {{ $oc->poliza_anticipo ? 'text-gray-700' : 'text-gray-400' }}">
        {{ match ($oc->poliza_anticipo) {
            null => 'Todavía no se definió si hace falta esta póliza.',
            true => 'Esta OC lleva póliza de anticipo.',
            false => 'Esta OC no lleva esta póliza.',
        } }}
    </p>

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
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
