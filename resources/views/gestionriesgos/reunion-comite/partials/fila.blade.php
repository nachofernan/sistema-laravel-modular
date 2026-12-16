{{--
    Una fila de la ficha de reunión (D-070), con el mismo look que las de Pendientes.
    - $origen 'orden': $fila es el payload de PendientesService (orden del día). El nombre abre
      la vista rápida de Pendientes (sin botones: puede_accion/puede_rechazar en false).
    - $origen 'resuelto': $fila sale de ReunionComiteController::filaResuelta(); el nombre
      enlaza a la ficha del elemento si quien mira puede verla.
    Con $conAcciones (orden del día de la reunión en curso, D-084) suma los botones de
    Pendientes, con $reunionId preseleccionada. En lo resuelto, un rechazo (D-083) muestra quién,
    el motivo y si volvió a borrador o se borró.
    Con una gerencia vigente (D-096), las filas suyas (`de_mi_gerencia`) llevan su nombre y el
    toggle `soloMia` deja solo esas.
    Vive dentro del x-data de la ficha: usa `tipo`, `soloMia` y `procesados`.
--}}
@php
    $conAcciones = $conAcciones ?? false;
    $deMiGerencia = $fila['de_mi_gerencia'] ?? false;
    $rechazo = $origen === 'resuelto' ? ($fila['rechazo'] ?? null) : null;
    $esBaja = $naturaleza === 'baja';
    $lineas = collect($fila['lineas'] ?? []);
    $datos = $origen === 'orden' && $fila['modo'] === 'entidad'
        ? collect($fila['datos'])->when($fila['tipo'] === 'riesgo', fn ($c) => $c->whereIn('etiqueta', ['Valor total', 'Valor residual', 'Respuesta']))
            ->reject(fn ($d) => $d['etiqueta'] === 'PEIS')
        : collect();
    $transicion = $origen === 'orden' && $esBaja ? collect($fila['diff']['campos'])->firstWhere('campo', 'estado') : null;
@endphp
<li x-show="(tipo === '' || tipo === '{{ $fila['tipo'] }}') && (! soloMia || @js($deMiGerencia))"
    class="group px-5 py-3.5 flex items-start gap-3 hover:bg-gray-50/70 transition-colors {{ $fila['junto_con'] ? 'pl-12 bg-rose-50/30' : '' }}">

    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ match ($naturaleza) { 'alta' => 'bg-emerald-400', 'cambio' => 'bg-indigo-400', 'rechazo' => 'bg-orange-400', default => 'bg-rose-500' } }}"></span>

    <div class="min-w-0 flex-1" @if($conAcciones) :class="procesados.includes('{{ $fila['clave'] }}') ? 'opacity-40' : ''" @endif>
        <div class="flex flex-wrap items-center gap-1.5">
            @if($esBaja)
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 tracking-wide">BAJA</span>
            @endif
            <span class="text-[10px] font-bold text-gray-400 uppercase">{{ $fila['tipo_label'] }}</span>

            @if($origen === 'orden')
                <button type="button" x-on:click="$dispatch('abrir-detalle-pendiente', @js($fila))"
                        class="text-sm font-semibold text-left text-gray-800 hover:text-indigo-600">
                    {{ $fila['nombre'] }}
                </button>
            @elseif($fila['url'])
                <a href="{{ $fila['url'] }}" class="text-sm font-semibold text-gray-800 hover:text-indigo-600">{{ $fila['nombre'] }}</a>
            @else
                <span class="text-sm font-semibold {{ $esBaja ? 'text-gray-500 line-through decoration-rose-300' : 'text-gray-700' }}">{{ $fila['nombre'] }}</span>
            @endif

            @if($deMiGerencia && ($gerenciaVigente ?? null))
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-violet-100 text-violet-700">{{ $gerenciaVigente->nombre }}</span>
            @endif
            @if($fila['peis'] ?? false)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700">PEIS</span>
            @endif
            @if($fila['revision_inicial'] ?? false)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-violet-50 text-violet-700">Revisión inicial</span>
            @endif
            @if($fila['carga_posterior'] ?? false)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-500"
                      title="La reunión se asoció después de aprobar, por {{ $fila['carga_posterior'] }}">Comité cargado después</span>
            @endif
        </div>

        <p class="text-xs text-gray-400 mt-0.5">
            {{ $fila['area'] }}
            @if($origen === 'orden')
                @if($fila['propietario']) &middot; {{ $fila['propietario'] }} @endif
                @if($fila['fecha'] ?? null) &middot; <span title="{{ $fila['fecha_completa'] }}">{{ $fila['fecha'] }}</span> @endif
            @elseif($rechazo)
                @if($rechazo['por']) &middot; rechazó {{ $rechazo['por'] }} @endif
                @if($fila['fecha']) &middot; {{ $fila['fecha'] }} @endif
            @else
                @if($fila['propuso']) &middot; propuso {{ $fila['propuso'] }} @endif
                @if($fila['aprobo']) &middot; {{ $fila['propuso'] ? 'aprobó' : 'por' }} {{ $fila['aprobo'] }} @endif
                @if($fila['fecha']) &middot; {{ $fila['fecha'] }} @endif
            @endif
        </p>

        @if($rechazo)
            <p class="mt-1.5 text-xs">
                <span class="font-bold px-1.5 py-0.5 rounded {{ str_starts_with($rechazo['destino'], 'Vuelve') ? 'bg-orange-50 text-orange-700' : 'bg-red-50 text-red-700' }}">
                    {{ $rechazo['de_propuesta'] ? 'Propuesta: ' : '' }}{{ $rechazo['destino'] }}
                </span>
            </p>
            @if($rechazo['motivo'])
                <p class="mt-1 text-sm text-gray-700 whitespace-pre-line border-l-2 border-orange-200 pl-2">{{ $rechazo['motivo'] }}</p>
            @endif
        @endif

        @if($fila['junto_con'])
            <p class="text-xs text-rose-700 mt-1">↳ Junto con la baja de un riesgo{{ is_string($fila['junto_con']) ? ' «'.$fila['junto_con'].'»' : '' }}</p>
        @endif

        @if($datos->isNotEmpty())
            <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-0.5 text-xs">
                @foreach($datos as $d)
                    <span>
                        <span class="text-gray-400">{{ $d['etiqueta'] }}</span>
                        <span class="font-semibold {{ match ($d['color'] ?? null) { 'green' => 'text-green-700', 'amber' => 'text-amber-700', 'red' => 'text-red-700', default => 'text-gray-700' } }}">{{ $d['valor'] }}</span>
                    </span>
                @endforeach
            </div>
        @endif

        @if($naturaleza === 'cambio' || ($rechazo && $lineas->isNotEmpty()))
            @if($lineas->isNotEmpty())
                <ul class="mt-1.5 space-y-0.5 text-xs text-gray-700">
                    @foreach($lineas->take(3) as $linea)
                        <li class="truncate">{{ $linea }}</li>
                    @endforeach
                    @if($lineas->count() > 3)
                        <li class="text-gray-400">y {{ $lineas->count() - 3 }} más…</li>
                    @endif
                </ul>
            @endif
            @if($fila['mensaje'])
                <p class="text-xs text-gray-500 italic mt-1 truncate">“{{ $fila['mensaje'] }}”</p>
            @endif
        @elseif($esBaja)
            @if($transicion)
                <p class="mt-1.5 text-xs">
                    <span class="text-gray-500">{{ $transicion['antes'] }}</span>
                    <span class="mx-1 text-rose-400">→</span>
                    <span class="font-bold text-rose-700">Eliminado</span>
                </p>
            @endif
            @if($fila['mensaje'])
                <p class="mt-1 text-sm text-gray-700 whitespace-pre-line border-l-2 border-rose-200 pl-2">{{ $fila['mensaje'] }}</p>
            @endif
        @endif
    </div>

    @if($conAcciones)
        @include('gestionriesgos.pendiente.partials.acciones-fila', ['detalle' => $fila, 'reunionId' => $reunionId])
    @endif
</li>
