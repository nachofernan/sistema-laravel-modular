@php
    $fecha = fn ($f) => $f?->format('d/m/Y');
    // Si no se requiere (o no se definió) y no hay nada cargado, alcanza con una línea.
    $conDatos = $oc->poliza_reparo
        || filled($oc->poliza_reparo_numero) || $oc->poliza_reparo_fecha || $oc->poliza_reparo_fecha_devolucion
        || $oc->poliza_reparo_devolucion_ok_proveedor || filled($oc->poliza_reparo_observaciones);
@endphp
<x-seguimientooc.tarjeta titulo="Póliza de garantía de fondo de reparo" :componente="$this->getId()" editable>
    <x-slot:insignia>
        <x-seguimientooc.insignia-requerida :valor="$oc->poliza_reparo" />
    </x-slot:insignia>

    @if ($conDatos)
        <dl class="grid grid-cols-2 gap-x-6 gap-y-3">
            <x-seguimientooc.dato etiqueta="Número" :valor="$oc->poliza_reparo_numero" />
            <x-seguimientooc.dato etiqueta="Fecha" :valor="$fecha($oc->poliza_reparo_fecha)" />
            <x-seguimientooc.dato etiqueta="Fecha en que se debe devolver" :valor="$fecha($oc->poliza_reparo_fecha_devolucion)" />
            <x-seguimientooc.dato etiqueta="Devolución confirmada por el proveedor" :valor="$fecha($oc->poliza_reparo_devolucion_ok_proveedor)" />
            <x-seguimientooc.dato etiqueta="Observaciones" class="col-span-2">@if (filled($oc->poliza_reparo_observaciones))<span class="font-normal whitespace-pre-line">{{ $oc->poliza_reparo_observaciones }}</span>@endif</x-seguimientooc.dato>
        </dl>
    @else
        <p class="text-sm text-gray-400">
            {{ $oc->poliza_reparo === null ? 'Todavía no se definió si hace falta esta póliza.' : 'Esta OC no lleva esta póliza.' }}
        </p>
    @endif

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
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
