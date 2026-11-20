{{-- Lo propio de una OC de materiales en el panel. Lo incluye search.blade.php, de donde vienen $oc, $alerta, $nombresSedes y los colores.
     Los rótulos de escritorio están en el encabezado de columnas de search.blade.php; acá solo los de mobile (lg:hidden). --}}
@php
    $dias = $oc->fecha_entrega
        ? (int) now()->startOfDay()->diffInDays($oc->fecha_entrega->copy()->startOfDay(), false)
        : null;
    $cuando = match (true) {
        $dias === null => 'Sin fecha de entrega',
        $dias === 0 => 'Vence hoy',
        $dias === 1 => 'Vence mañana',
        $dias > 0 => "Vence en $dias días",
        $dias === -1 => 'Venció ayer',
        default => 'Venció hace '.abs($dias).' días',
    };
    $esBaesa = $oc->entrega_a_cargo_de === 'baesa';
    $quienEntrega = ['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? null;
    $traslado = $esBaesa && $oc->traslado_baesa
        ? (\App\Models\SeguimientoOC\OrdenCompra::TRASLADOS_BAESA[$oc->traslado_baesa] ?? $oc->traslado_baesa)
        : null;
    if ($traslado && $oc->traslado_baesa === 'transportista' && filled($oc->transportista_nombre)) {
        $traslado .= ' ('.$oc->transportista_nombre.')';
    }
    $retiro = filled($oc->lugar_retiro) ? $oc->lugar_retiro : null;
    $diasDeTraslado = $oc->diasDeTraslado();
@endphp

{{-- Entrega: la fecha es lo que dispara la alerta --}}
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500 lg:hidden">Fecha de entrega</div>
    <div class="text-sm font-semibold {{ $colorCuando[$alerta] ?? ($dias === null ? 'text-gray-400' : 'text-gray-900') }}">{{ $cuando }}</div>
    @if ($oc->fecha_entrega)
        <div class="text-xs text-gray-500">{{ $oc->fecha_entrega->format('d/m/Y') }}</div>
    @endif
</div>

<div class="lg:col-span-3">
    <div class="text-xs text-gray-500 lg:hidden">Estado</div>
    @if ($oc->estado_seguimiento)
        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ \App\Models\SeguimientoOC\OrdenCompra::COLORES_ESTADO_SEGUIMIENTO[$oc->estado_seguimiento] ?? 'bg-gray-100 text-gray-600' }}">{{ \App\Models\SeguimientoOC\OrdenCompra::ESTADOS_SEGUIMIENTO[$oc->estado_seguimiento] ?? $oc->estado_seguimiento }}</span>
    @else
        <div class="text-sm text-gray-300">—</div>
    @endif
</div>

{{-- Logística: quién lo trae, de dónde a dónde y, si es BAESA, cuándo se retira y cuándo llega a la Central --}}
<div class="lg:col-span-3 min-w-0">
    <div class="text-xs text-gray-500 lg:hidden">Logística</div>
    <div class="text-sm {{ $quienEntrega ? 'font-semibold text-gray-900' : 'text-gray-300' }}">
        {{ $quienEntrega ?? '—' }}@if ($traslado)<span class="font-normal text-gray-500"> · {{ $traslado }}</span>@endif
    </div>
    @if ($retiro || $nombresSedes->isNotEmpty())
        <div class="text-xs text-gray-600 truncate" title="{{ $retiro ? 'Retiro: '.$retiro.' · ' : '' }}Sede: {{ $nombresSedes->join(', ') ?: '—' }}">
            {{ $retiro }}@if ($nombresSedes->isNotEmpty())<span class="text-gray-400">{{ $retiro ? ' → ' : '→ ' }}</span>{{ $nombresSedes->join(', ') }}@endif
        </div>
    @endif
    @if ($esBaesa && ($oc->fecha_retiro || $oc->fecha_entrega_central))
        <div class="text-xs text-gray-500">
            Retiro {{ $oc->fecha_retiro?->format('d/m') ?? '—' }}
            <span class="text-gray-400">→</span>
            Central {{ $oc->fecha_entrega_central?->format('d/m') ?? '—' }}
            @if ($diasDeTraslado !== null)
                · {{ $diasDeTraslado }} {{ abs($diasDeTraslado) === 1 ? 'día' : 'días' }}
            @endif
        </div>
    @endif
</div>

{{-- Anticipo: solo se destaca si hay; sin anticipo, una raya tenue --}}
<div class="lg:col-span-1">
    <div class="text-xs text-gray-500 lg:hidden">Anticipo financiero</div>
    @if (! $oc->anticipo_financiero)
        <div class="text-sm text-gray-300" title="Sin anticipo financiero">—</div>
    @elseif ($oc->anticipo_fecha_pago)
        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 whitespace-nowrap">Pagado {{ $oc->anticipo_fecha_pago->format('d/m') }}</span>
    @else
        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800 whitespace-nowrap" title="Anticipo pendiente de pago">Pendiente</span>
    @endif
</div>
