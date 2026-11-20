{{-- Línea de tiempo del traslado BAESA en chico, solo lectura (se edita en el detalle). La incluye _tarjeta-material.blade.php.
     Puntos: retiro, cada evento (el texto al pasar el mouse) y la entrega en Central; hueco = sin fecha. --}}
@php
    $diasDeTraslado = $oc->diasDeTraslado();
    $hito = fn ($f, $lleno, $hueco) => $f ? $lleno : 'bg-white border-2 '.$hueco;
@endphp
<div class="mt-1 max-w-[16rem]">
    <div class="flex items-center">
        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $hito($oc->fecha_retiro, 'bg-blue-600', 'border-blue-600') }}"
              title="Retiro: {{ $oc->fecha_retiro?->format('d/m/Y') ?? 'sin fecha' }}"></span>
        @foreach ($oc->lineaDeTiempo() as $evento)
            <span class="flex-1 h-px bg-gray-300 min-w-[0.5rem]"></span>
            <span class="w-2 h-2 rounded-full shrink-0 {{ $hito($evento->fecha, 'bg-gray-500', 'border-gray-400') }}"
                  title="{{ $evento->descripcion }} · {{ $evento->fecha?->format('d/m/Y') ?? 'sin fecha' }}"></span>
        @endforeach
        <span class="flex-1 h-px bg-gray-300 min-w-[0.5rem]"></span>
        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $hito($oc->fecha_entrega_central, 'bg-green-600', 'border-green-600') }}"
              title="Entrega en Central: {{ $oc->fecha_entrega_central?->format('d/m/Y') ?? 'sin fecha' }}"></span>
    </div>
    <div class="flex justify-between text-xs text-gray-500 mt-0.5">
        <span>Retiro {{ $oc->fecha_retiro?->format('d/m') ?? '—' }}</span>
        @if ($diasDeTraslado !== null)
            <span class="text-gray-400">{{ $diasDeTraslado }} {{ abs($diasDeTraslado) === 1 ? 'día' : 'días' }}</span>
        @endif
        <span>Central {{ $oc->fecha_entrega_central?->format('d/m') ?? '—' }}</span>
    </div>
</div>
