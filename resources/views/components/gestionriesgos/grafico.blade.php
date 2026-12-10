{{--
    Tarjeta con un gráfico de Chart.js (componente Alpine `grafico`, resources/js/graficos.js).
    `spec` es la especificación que documenta ese archivo. Sin datos (todas las series en 0 o
    vacías) muestra un aviso en lugar del gráfico. El wire:key con el hash de la especificación
    hace que, al cambiar los datos, Livewire reemplace el elemento y el gráfico se rearme.
--}}
@props(['titulo', 'spec', 'alto' => 'h-64', 'ayuda' => null])
@php
    $hayDatos = collect($spec['series'] ?? [])->flatMap(fn ($s) => $s['datos'])->contains(fn ($v) => $v > 0);
@endphp
<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200 p-4 flex flex-col']) }}>
    <div class="flex items-baseline justify-between gap-2 mb-3">
        <h3 class="text-sm font-semibold text-gray-700">{{ $titulo }}</h3>
        @if($ayuda)
            <span class="text-[11px] text-gray-400">{{ $ayuda }}</span>
        @endif
    </div>
    @if($hayDatos)
        <div x-data="grafico(@js($spec))" wire:key="grafico-{{ md5($titulo.json_encode($spec)) }}" class="{{ $alto }}">
            <div wire:ignore class="relative h-full w-full">
                <canvas x-ref="lienzo"></canvas>
            </div>
        </div>
    @else
        <div class="{{ $alto }} flex items-center justify-center text-xs text-gray-400">Sin datos para este alcance.</div>
    @endif
</div>
