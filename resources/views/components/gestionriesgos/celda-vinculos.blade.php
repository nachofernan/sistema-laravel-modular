{{-- Celda con los elementos asociados (riesgos, planes) de una fila de listado: los 3 primeros y «y N más». --}}
@props(['items', 'ruta', 'maximo' => 3])
<td {{ $attributes->class(['px-4 py-3 text-xs text-gray-600']) }}>
    @forelse($items->take($maximo) as $item)
        <a href="{{ route($ruta, $item) }}" class="block truncate max-w-[16rem] hover:text-indigo-600" title="{{ $item->nombre }}">{{ $item->nombre }}</a>
    @empty
        <span class="text-gray-300">—</span>
    @endforelse
    @if($items->count() > $maximo)
        <span class="text-gray-400">y {{ $items->count() - $maximo }} más</span>
    @endif
</td>
