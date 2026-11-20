@php
    $fecha = fn ($f) => $f?->format('d/m/Y');
@endphp
{{-- Del retiro a la entrega en Central, con los eventos del medio. Va dentro de la tarjeta Entrega. --}}
<div class="mt-4">
    <div class="flex items-center justify-between mb-3">
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Línea de tiempo</div>
        @can('SeguimientoOC/OC/Editar')
            <button type="button" wire:click="agregar"
                    class="px-2.5 py-1 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">Agregar evento</button>
        @endcan
    </div>

    <ol class="relative border-l-2 border-gray-200 ml-1.5 space-y-4">
        <li class="ml-5">
            <span class="absolute -left-[7px] mt-1 w-3 h-3 rounded-full {{ $oc->fecha_retiro ? 'bg-blue-600' : 'bg-white border-2 border-blue-600' }}"></span>
            <div class="text-sm font-medium text-gray-900">Retiro</div>
            <div class="text-xs {{ $oc->fecha_retiro ? 'text-gray-500' : 'text-gray-400' }}">{{ $fecha($oc->fecha_retiro) ?? 'Sin fecha' }}</div>
        </li>

        @foreach ($eventos as $evento)
            <li class="ml-5 group" wire:key="evento-traslado-{{ $evento->id }}">
                <span class="absolute -left-[6px] mt-1.5 w-2.5 h-2.5 rounded-full {{ $evento->fecha ? 'bg-gray-500' : 'bg-white border-2 border-gray-400' }}"></span>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm text-gray-800 break-words">{{ $evento->descripcion }}</div>
                        <div class="text-xs {{ $evento->fecha ? 'text-gray-500' : 'text-gray-400' }}">{{ $fecha($evento->fecha) ?? 'Sin fecha' }}</div>
                    </div>
                    @can('SeguimientoOC/OC/Editar')
                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <button type="button" wire:click="editar({{ $evento->id }})" class="text-blue-600 hover:text-blue-800">Editar</button>
                            <button type="button" wire:click="borrar({{ $evento->id }})" wire:confirm="¿Borrar el evento «{{ $evento->descripcion }}»?" class="text-red-600 hover:text-red-800">Borrar</button>
                        </div>
                    @endcan
                </div>
            </li>
        @endforeach

        <li class="ml-5">
            <span class="absolute -left-[7px] mt-1 w-3 h-3 rounded-full {{ $oc->fecha_entrega_central ? 'bg-green-600' : 'bg-white border-2 border-green-600' }}"></span>
            <div class="text-sm font-medium text-gray-900">Entrega en Central</div>
            <div class="text-xs {{ $oc->fecha_entrega_central ? 'text-gray-500' : 'text-gray-400' }}">{{ $fecha($oc->fecha_entrega_central) ?? 'Sin fecha' }}</div>
        </li>
    </ol>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="md">
            <x-slot name="title">{{ $eventoId ? 'Editar evento' : 'Agregar evento' }}</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <div>
                        <label for="descripcion_evento" class="block text-sm font-medium text-gray-700 mb-1">Qué pasó</label>
                        <input type="text" id="descripcion_evento" wire:model="descripcion" maxlength="255" placeholder="Ej: Retirado de la planta, en distribución..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('descripcion') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <x-seguimientooc.campo-fecha modelo="fecha" label="Fecha (opcional)" />
                    <p class="-mt-2 text-xs text-gray-500">Entre el retiro y la entrega en Central, si están cargados.</p>
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</div>
