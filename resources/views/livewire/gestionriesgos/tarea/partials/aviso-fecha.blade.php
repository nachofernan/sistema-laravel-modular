{{-- Qué le falta a la tarea en fecha o avance, con qué hacer (D-091). Lo usa FichaTarea, en su
     página y embebida en el modal de la tarea. $editar: true abre la edición en el lugar
     (wire:click activarEdicion); una URL lleva a editarla (la tarea en borrador). Con
     $arreglando (hay una propuesta pendiente de fecha o avance) no se muestra. --}}
@php
    $sinFecha = ! $tarea->fecha;
    $vencida = $tarea->fecha && $tarea->fecha->lt(now()->startOfDay()) && $tarea->porcentaje_avance < 100;
@endphp
@if(($sinFecha || $vencida) && ! ($arreglando ?? false))
    <div class="mb-3 flex items-start justify-between gap-3 rounded-xl border px-3 py-2.5 text-[13px] {{ $sinFecha ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-red-200 bg-red-50 text-red-800' }}">
        <p>
            @if($sinFecha)
                <strong class="font-bold">No tiene fecha límite.</strong>
                Sin fecha no se sabe si la tarea está al día, y su plan queda marcado en la revisión.
            @else
                <strong class="font-bold">Venció el {{ $tarea->fecha->format('d/m/Y') }} con {{ $tarea->porcentaje_avance }}% de avance.</strong>
                Si ya se terminó, cargá el avance; si se reprogramó, actualizá la fecha.
            @endif
        </p>
        @php $claseBoton = 'shrink-0 text-[11px] font-bold text-white rounded-full px-3 py-1 '.($sinFecha ? 'bg-amber-600 hover:bg-amber-700' : 'bg-red-600 hover:bg-red-700'); @endphp
        @if(($editar ?? null) === true)
            <button type="button" wire:click="activarEdicion" class="{{ $claseBoton }}">{{ $sinFecha ? 'Cargar fecha' : 'Actualizar' }}</button>
        @elseif(is_string($editar ?? null))
            <a href="{{ $editar }}" class="{{ $claseBoton }}">{{ $sinFecha ? 'Cargar fecha' : 'Actualizar' }} →</a>
        @endif
    </div>
@endif
