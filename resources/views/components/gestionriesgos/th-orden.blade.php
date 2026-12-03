{{-- Encabezado de columna ordenable de los listados (trait FiltraListado::ordenar()). --}}
@props(['columna', 'ordenarPor', 'direccion', 'align' => 'left'])
@php $activa = $ordenarPor === $columna; @endphp
<th {{ $attributes->class(['px-4 py-3 cursor-pointer select-none hover:bg-gray-100 transition-colors', 'text-left' => $align === 'left', 'text-center' => $align === 'center', 'text-right' => $align === 'right']) }}
    wire:click="ordenar('{{ $columna }}')">
    <span @class(['inline-flex items-center gap-1', 'text-indigo-700' => $activa])>
        {{ $slot }}
        <span class="text-[10px] {{ $activa ? '' : 'text-gray-300' }}">{{ $activa ? ($direccion === 'asc' ? '▲' : '▼') : '▲▼' }}</span>
    </span>
</th>
