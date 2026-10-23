@php
    $hitos = [
        ['Inicio de obra (según OC)', $oc->fecha_inicio_obra],
        ['Inicio real de obra', $oc->fecha_inicio_real_obra],
        ['Fin de obra (según OC)', $oc->fecha_fin_obra],
        ['Fin real de obra (act prov)', $oc->fecha_fin_real_obra],
    ];
@endphp
<x-seguimientooc.tarjeta titulo="Fechas de obra" :componente="$this->getId()" editable>
    {{-- Línea de tiempo: el punto se llena cuando la fecha está cargada --}}
    <ol class="grid grid-cols-1 sm:grid-cols-4 gap-y-4">
        @foreach ($hitos as [$etiqueta, $valor])
            <li>
                <div class="flex items-center">
                    <span class="h-3 w-3 shrink-0 rounded-full {{ $valor ? 'bg-blue-600' : 'bg-white border-2 border-gray-300' }}"></span>
                    @unless ($loop->last)
                        <span class="hidden sm:block flex-1 h-0.5 mx-2 bg-gray-200"></span>
                    @endunless
                </div>
                <div class="mt-2 text-xs text-gray-500">{{ $etiqueta }}</div>
                <div class="text-sm {{ $valor ? 'font-semibold text-gray-900' : 'text-gray-300' }}">{{ $valor?->format('d/m/Y') ?? 'Sin cargar' }}</div>
            </li>
        @endforeach
    </ol>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="md">
            <x-slot name="title">Editar fechas de obra</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <x-seguimientooc.campo-fecha modelo="fecha_inicio_obra" label="Inicio de obra (según OC)" />
                    <x-seguimientooc.campo-fecha modelo="fecha_inicio_real_obra" label="Inicio real de obra" />
                    <x-seguimientooc.campo-fecha modelo="fecha_fin_obra" label="Fin de obra (según OC)" />
                    <x-seguimientooc.campo-fecha modelo="fecha_fin_real_obra" label="Fin real de obra (act prov)" />
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
