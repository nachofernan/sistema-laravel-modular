@props(['etiqueta', 'valor' => null])

{{-- Un par etiqueta/valor del detalle. Sin valor queda una raya tenue, para que resalte lo que sí está cargado. --}}
<div {{ $attributes }}>
    <dt class="text-xs text-gray-500">{{ $etiqueta }}</dt>
    @if ($slot->isNotEmpty())
        <dd class="text-sm font-medium text-gray-900">{{ $slot }}</dd>
    @elseif (filled($valor))
        <dd class="text-sm font-medium text-gray-900">{{ $valor }}</dd>
    @else
        <dd class="text-sm text-gray-300">—</dd>
    @endif
</div>
