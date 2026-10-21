{{-- Lo propio de una OC de servicios en el panel. Lo incluye search.blade.php, de donde vienen $oc, $alerta, $nombresSedes, $abreviaturas y los colores.
     Los rótulos de escritorio están en el encabezado de columnas de search.blade.php; acá solo los de mobile (lg:hidden). --}}
@php
    $dias = $oc->fecha_inicio_obra
        ? (int) now()->startOfDay()->diffInDays($oc->fecha_inicio_obra->copy()->startOfDay(), false)
        : null;
    $cuando = match (true) {
        $dias === null => 'Sin fecha de inicio',
        $oc->fecha_fin_real_obra !== null => 'Obra finalizada',
        $dias === 0 => 'Empieza hoy',
        $dias === 1 => 'Empieza mañana',
        $dias > 0 => "Empieza en $dias días",
        $dias === -1 => 'Empezó ayer',
        default => 'Empezó hace '.abs($dias).' días',
    };
    // Días que faltan (o hace cuánto venció) el límite de ingreso a planta y la devolución de la póliza de reparo.
    $enDias = fn (int $d) => match (true) {
        $d === 0 => 'Vence hoy',
        $d === 1 => 'Falta 1 día',
        $d > 0 => "Faltan $d días",
        $d === -1 => 'Venció ayer',
        default => 'Venció hace '.abs($d).' días',
    };
    $diasIngreso = $oc->diasParaLimiteDeIngreso();
    $diasReparo = $oc->diasParaDevolucionReparo();
@endphp

{{-- La obra: el inicio (es lo que dispara la alerta) y, debajo, hasta cuándo puede entrar a planta el personal (lo avisa RRHH) --}}
<div class="lg:col-span-3">
    <div class="text-xs text-gray-500 lg:hidden">Obra / servicio</div>
    <div class="text-sm font-semibold {{ $colorCuando[$alerta] ?? ($dias === null ? 'text-gray-400' : 'text-gray-900') }}">{{ $cuando }}</div>
    <div class="text-xs text-gray-500">
        {{ $oc->fecha_inicio_obra?->format('d/m/Y') ?? '—' }}
        @if ($oc->fecha_fin_obra)
            <span class="text-gray-300">→</span> {{ $oc->fecha_fin_obra->format('d/m/Y') }}
        @endif
    </div>
    @if ($diasIngreso !== null)
        <div class="mt-1.5 text-xs">
            <span class="text-gray-500">Ingreso a planta:</span>
            <span class="font-semibold {{ $diasIngreso <= \App\Models\SeguimientoOC\OrdenCompra::ALERTA_INGRESO_ROJO_DIAS ? 'text-red-600' : 'text-gray-900' }}">{{ $enDias($diasIngreso) }}</span>
            <span class="text-gray-500">({{ $oc->fecha_limite_ingreso_planta->format('d/m/Y') }})</span>
        </div>
    @endif
</div>

{{-- Los cinco OK, siempre en la misma posición para poder leerlos en columna --}}
<div class="lg:col-span-4">
    <div class="text-xs text-gray-500 mb-1 lg:hidden">OK de las áreas</div>
    <div class="flex flex-wrap items-center gap-1">
        @foreach ($abreviaturas as $clave => $abreviatura)
            @php
                $fecha = $oc->{"fecha_ok_$clave"};
                $necesita = $oc->{"requiere_ok_$clave"};
            @endphp
            @if (! $fecha && ! $necesita)
                {{-- Un OK que no se necesita (y no se dio) deja el hueco, sin color. --}}
                <span class="inline-flex items-center justify-center w-14 py-0.5 rounded text-xs border border-dashed border-gray-200 text-gray-300"
                      title="{{ $abreviatura }}: no aplica">{{ $abreviatura }}</span>
            @else
                <span class="inline-flex items-center justify-center w-14 py-0.5 rounded text-xs font-medium {{ $fecha ? 'bg-green-100 text-green-800' : ($colorPendiente[$alerta] ?? 'bg-gray-100 text-gray-500') }}"
                      title="{{ $fecha ? 'OK '.$abreviatura.': '.$fecha->format('d/m/Y') : 'Pendiente '.$abreviatura }}">{{ $fecha ? '✓ ' : '' }}{{ $abreviatura }}</span>
            @endif
        @endforeach
    </div>
</div>

{{-- Devolución de la póliza de fondo de reparo: un año después del fin real de obra --}}
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500 lg:hidden">Devolución reparo</div>
    @if ($oc->poliza_reparo && $oc->poliza_reparo_devolucion_ok_proveedor)
        <div class="text-sm font-semibold text-green-700">Devuelta</div>
        <div class="text-xs text-gray-500">{{ $oc->poliza_reparo_devolucion_ok_proveedor->format('d/m/Y') }}</div>
    @elseif ($diasReparo !== null)
        <div class="text-sm font-semibold {{ $diasReparo <= \App\Models\SeguimientoOC\OrdenCompra::ALERTA_REPARO_PANEL_ROJO_DIAS ? 'text-red-600' : 'text-gray-900' }}">{{ $enDias($diasReparo) }}</div>
        <div class="text-xs text-gray-500">{{ $oc->fechaDevolucionReparo()->format('d/m/Y') }}</div>
    @else
        <div class="text-sm text-gray-300" title="{{ $oc->poliza_reparo ? 'Falta el fin real de la obra' : 'Sin póliza de reparo' }}">—</div>
    @endif
</div>
