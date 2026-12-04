{{-- Celda «Responsable / Área» de los listados (D-065): la gerencia sólo si no es la misma área.
     Con $responsables (area_id => User|null) el responsable sale de ahí y no de user_id: el del
     riesgo es el gerente de su gerencia y user_id es quien lo registró (D-077). --}}
@props(['elemento', 'gerencias' => [], 'etiquetaVacia' => 'Sin responsable', 'responsables' => null])
@php
    $gerencia = $gerencias[$elemento->area_id] ?? null;
    $responsable = $responsables !== null ? ($responsables[$elemento->area_id] ?? null) : $elemento->user;
@endphp
<td {{ $attributes->class(['px-4 py-3 text-xs']) }}>
    <div class="text-gray-800">{{ $responsable->realname ?? $etiquetaVacia }}</div>
    <div class="text-gray-500">{{ $elemento->area->nombre ?? '—' }}</div>
    @if($gerencia && $gerencia !== $elemento->area?->nombre)
        <div class="text-gray-400">{{ $gerencia }}</div>
    @endif
    @if($responsables !== null && $elemento->user)
        <div class="text-gray-400">Registró: {{ $elemento->user->realname }}</div>
    @endif
</td>
