{{-- Lo propio de una OC de materiales en el panel. Lo incluye search.blade.php, de donde vienen $oc, $alerta y los colores. --}}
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
@endphp

{{-- Cuándo: la fecha de entrega es lo que dispara la alerta --}}
<div class="lg:col-span-3">
    <div class="text-xs text-gray-500">Fecha de entrega</div>
    <div class="text-sm font-semibold {{ $colorCuando[$alerta] ?? ($dias === null ? 'text-gray-400' : 'text-gray-900') }}">{{ $cuando }}</div>
    <div class="text-xs text-gray-500">{{ $oc->fecha_entrega?->format('d/m/Y') ?? '—' }}</div>
</div>
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500">Estado</div>
    <div class="text-sm font-semibold {{ $oc->estado_evolutivo ? 'text-gray-900' : 'text-gray-400' }}">{{ \App\Models\SeguimientoOC\OrdenCompra::ESTADOS_EVOLUTIVOS[$oc->estado_evolutivo] ?? '—' }}</div>
</div>
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500">Entrega a cargo de</div>
    <div class="text-sm font-semibold {{ $oc->entrega_a_cargo_de ? 'text-gray-900' : 'text-gray-400' }}">{{ ['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? '—' }}</div>
    @if ($oc->entrega_a_cargo_de === 'baesa' && $oc->traslado_baesa)
        <div class="text-xs text-gray-500">{{ \App\Models\SeguimientoOC\OrdenCompra::TRASLADOS_BAESA[$oc->traslado_baesa] ?? $oc->traslado_baesa }}</div>
    @endif
</div>
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500">Anticipo financiero</div>
    @if (! $oc->anticipo_financiero)
        <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">No</span>
    @elseif ($oc->anticipo_fecha_pago)
        <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Pagado {{ $oc->anticipo_fecha_pago->format('d/m') }}</span>
    @else
        <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">Pendiente de pago</span>
    @endif
</div>
