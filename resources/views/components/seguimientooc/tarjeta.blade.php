@props(['titulo', 'componente' => null, 'editable' => false])

{{-- Marco común de las tarjetas del detalle: título, insignia opcional, acciones, el "Guardado" y el botón Editar (abre el modal del componente). --}}
<div {{ $attributes->merge(['class' => 'bg-white rounded-lg shadow-sm border border-gray-200']) }}>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-5 py-3 border-b border-gray-100">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
            <h2 class="text-base font-semibold text-gray-900">{{ $titulo }}</h2>
            {{ $insignia ?? '' }}
        </div>
        <div class="flex items-center gap-3">
            @if ($componente)
                <x-seguimientooc.guardado :componente="$componente" />
            @endif
            {{ $acciones ?? '' }}
            @if ($editable)
                @can('SeguimientoOC/OC/Editar')
                    <button type="button" wire:click="editar"
                            class="px-2.5 py-1 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">Editar</button>
                @endcan
            @endif
        </div>
    </div>
    <div class="p-5">
        {{ $slot }}
    </div>
</div>
