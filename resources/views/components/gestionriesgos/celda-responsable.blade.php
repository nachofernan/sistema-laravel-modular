{{-- Celda «Responsable / Área» de los listados (D-065): la gerencia sólo si no es la misma área. --}}
@props(['elemento', 'gerencias' => [], 'etiquetaVacia' => 'Sin responsable'])
@php $gerencia = $gerencias[$elemento->area_id] ?? null; @endphp
<td {{ $attributes->class(['px-4 py-3 text-xs']) }}>
    <div class="text-gray-800">{{ $elemento->user->realname ?? $etiquetaVacia }}</div>
    <div class="text-gray-500">{{ $elemento->area->nombre ?? '—' }}</div>
    @if($gerencia && $gerencia !== $elemento->area?->nombre)
        <div class="text-gray-400">{{ $gerencia }}</div>
    @endif
</td>
