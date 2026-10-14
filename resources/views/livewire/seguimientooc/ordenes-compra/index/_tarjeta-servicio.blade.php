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
    $requeridos = collect(array_keys($abreviaturas))->filter(fn ($clave) => $oc->{"requiere_ok_$clave"})->count();
    $dados = $requeridos - count($oc->okPendientes());
@endphp

{{-- Cuándo: el inicio de obra es lo que dispara la alerta --}}
<div class="lg:col-span-2">
    <div class="text-xs text-gray-500 lg:hidden">Inicio de obra</div>
    <div class="text-sm font-semibold {{ $colorCuando[$alerta] ?? ($dias === null ? 'text-gray-400' : 'text-gray-900') }}">{{ $cuando }}</div>
    <div class="text-xs text-gray-500">
        {{ $oc->fecha_inicio_obra?->format('d/m/Y') ?? '—' }}
        @if ($oc->fecha_fin_obra)
            <span class="text-gray-300">→</span> {{ $oc->fecha_fin_obra->format('d/m/Y') }}
        @endif
    </div>
</div>

<div class="lg:col-span-3 min-w-0">
    <div class="text-xs text-gray-500 lg:hidden">Sede</div>
    @forelse ($nombresSedes as $nombreSede)
        <div class="text-sm text-gray-700 truncate">{{ $nombreSede }}</div>
    @empty
        <div class="text-sm text-gray-300">—</div>
    @endforelse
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
        <span class="ml-1 text-xs text-gray-500" title="OK dados sobre los que se necesitan">{{ $dados }}/{{ $requeridos }}</span>
    </div>
</div>
