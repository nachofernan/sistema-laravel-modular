@props(['valor'])

{{-- Insignia sí/no/sin definir de una póliza (true, false o null). --}}
@if ($valor === null)
    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border border-dashed border-gray-300 text-gray-400">Sin definir</span>
@elseif ($valor)
    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Requerida</span>
@else
    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">No requerida</span>
@endif
