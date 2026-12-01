@php
    // Mismo dibujo que la línea de «Fechas de obra» de servicios: punto lleno si la fecha está cargada.
    $hitos = [
        ['Retiro', $oc->fecha_retiro, null],
        ...$eventos->map(fn ($evento) => [$evento->descripcion, $evento->fecha, $evento])->all(),
        ['Entrega en Central', $oc->fecha_entrega_central, null],
    ];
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

    {{-- La cantidad de hitos varía: en vez de una grilla fija, cada uno ocupa lo mismo y con muchos eventos se desplaza en horizontal. --}}
    <div class="overflow-x-auto">
        <ol class="flex flex-col sm:flex-row gap-y-4 sm:min-w-max">
            @foreach ($hitos as [$etiqueta, $valor, $evento])
                <li class="sm:flex-1 sm:min-w-[9rem]" @if ($evento) wire:key="evento-traslado-{{ $evento->id }}" @endif>
                    <div class="flex items-center">
                        <span class="h-3 w-3 shrink-0 rounded-full {{ $valor ? 'bg-blue-600' : 'bg-white border-2 border-gray-300' }}"></span>
                        @unless ($loop->last)
                            <span class="hidden sm:block flex-1 h-0.5 mx-2 bg-gray-200"></span>
                        @endunless
                    </div>
                    <div class="mt-2 pr-3 text-xs text-gray-500 break-words">{{ $etiqueta }}</div>
                    <div class="text-sm {{ $valor ? 'font-semibold text-gray-900' : 'text-gray-300' }}">{{ $valor?->format('d/m/Y') ?? ($evento ? 'Sin fecha' : 'Sin cargar') }}</div>
                    @if ($evento)
                        @can('SeguimientoOC/OC/Editar')
                            <div class="mt-1 flex items-center gap-2 text-xs">
                                <button type="button" wire:click="editar({{ $evento->id }})" class="text-blue-600 hover:text-blue-800">Editar</button>
                                <button type="button" wire:click="borrar({{ $evento->id }})" wire:confirm="¿Borrar el evento «{{ $evento->descripcion }}»?" class="text-red-600 hover:text-red-800">Borrar</button>
                            </div>
                        @endcan
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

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
