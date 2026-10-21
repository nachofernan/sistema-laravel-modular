{{-- Los PDF de una colección de la OC: la versión actual (la última subida) y, debajo, el historial con las anteriores, más chico
     y en gris. Cada una con su fecha y quién la subió. Sin archivos no dibuja nada. --}}
@props(['oc', 'coleccion'])
@php
    $actual = $oc->archivoActual($coleccion);
    $anteriores = $actual ? $oc->versionesAnteriores($coleccion) : collect();
    $detalle = fn ($archivo) => collect([$archivo->created_at->format('d/m/Y'), $oc->quienSubio($archivo)])->filter()->join(' · ');
    $link = fn ($archivo) => route('seguimientooc.ordenes-compra.version', [$oc->id, $archivo->id]);
    $iconoPdf = 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z';
@endphp
@if ($actual)
    <div {{ $attributes->merge(['class' => 'min-w-0 text-xs']) }}>
        <a href="{{ $link($actual) }}" target="_blank" class="flex items-center gap-1 text-blue-600 hover:text-blue-800" title="{{ $actual->file_name }}">
            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconoPdf }}" />
            </svg>
            <span class="truncate">{{ $actual->file_name }}</span>
        </a>
        <div class="pl-[1.125rem] text-gray-500">{{ $detalle($actual) }}</div>

        @if ($anteriores->isNotEmpty())
            <div class="mt-2 text-[11px] font-medium uppercase tracking-wide text-gray-400">Versiones anteriores</div>
            <ul class="mt-0.5 space-y-1">
                @foreach ($anteriores as $anterior)
                    <li class="min-w-0 text-[11px] leading-tight">
                        <a href="{{ $link($anterior) }}" target="_blank" class="flex items-center gap-1 text-gray-500 hover:text-gray-700" title="{{ $anterior->file_name }}">
                            <svg class="h-3 w-3 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconoPdf }}" />
                            </svg>
                            <span class="truncate">{{ $anterior->file_name }}</span>
                        </a>
                        <div class="pl-4 text-gray-400">{{ $detalle($anterior) }}</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
