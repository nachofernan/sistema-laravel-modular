@php
    $paleta = [
        'verde'    => ['txt' => 'text-green-700',  'bg' => 'bg-green-50',  'bar' => 'bg-green-500',  'chip' => 'bg-green-100 text-green-800'],
        'amarillo' => ['txt' => 'text-yellow-700', 'bg' => 'bg-yellow-50', 'bar' => 'bg-yellow-400', 'chip' => 'bg-yellow-100 text-yellow-800'],
        'rojo'     => ['txt' => 'text-red-700',    'bg' => 'bg-red-50',    'bar' => 'bg-red-500',    'chip' => 'bg-red-100 text-red-800'],
    ];
    $cTotal = $paleta[$riesgo->clasificacion_total['color']];
    $cResidual = $paleta[$riesgo->clasificacion_residual['color']];
    $cGestionado = $paleta[$riesgo->clasificacion_gestionado['color']];
    // Escala de la barra: el valor máximo posible de un riesgo (impacto 10 + probabilidad 10).
    $escala = 20;
    $pctTotal = min(100, $riesgo->valor_total / $escala * 100);
    $pctResidual = min(100, $riesgo->valor_residual / $escala * 100);
    $pctGestionado = min(100, $riesgo->valor_gestionado / $escala * 100);
    // La cuenta por eje (D-088): controles sobre el inherente, planes sobre lo que dejaron los controles.
    $desglose = $riesgo->desgloseEjes();
    $eje = fn (string $e, int $pasos) => (int) $riesgo->$e
        - ($pasos >= 1 ? $desglose['controles'][$e] : 0)
        - ($pasos >= 2 ? $desglose['planes'][$e] : 0);
    $hayAmbos = $riesgo->controles->contains(fn ($c) => $c->mitiga() && ! in_array($c->eje, ['impacto', 'probabilidad'], true));
    $hayPlanes = $riesgo->planesAccion->contains(fn ($p) => $p->mitiga());
    $escalones = [
        ['etiqueta' => 'Inherente', 'valor' => $riesgo->valor_total, 'clasif' => $riesgo->clasificacion_total, 'c' => $cTotal, 'ayuda' => 'Del wizard'],
        ['etiqueta' => 'Residual', 'valor' => $riesgo->valor_residual, 'clasif' => $riesgo->clasificacion_residual, 'c' => $cResidual, 'ayuda' => 'Con controles'],
        ['etiqueta' => 'Gestionado', 'valor' => $riesgo->valor_gestionado, 'clasif' => $riesgo->clasificacion_gestionado, 'c' => $cGestionado, 'ayuda' => $hayPlanes ? 'Con planes' : 'Sin planes aprobados'],
    ];
@endphp
{{-- Este x-data es seguro porque no envuelve ningún wire:* (ver actualizaciones/conversacion.blade.php). --}}
<section id="valor" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
<div x-data="{ proyectado: null }" x-on:residual-actualizado.window="proyectado = $event.detail">

    <div class="px-4 pt-4 pb-3 flex items-center justify-between">
        <h2 class="text-[13px] font-extrabold text-gray-900 tracking-tight">Valor del riesgo</h2>
        @if($puedeRecalcular)
            <a href="{{ route('gestionriesgos.riesgos.recalcular', $riesgo) }}"
               class="text-[11px] font-bold text-gray-500 hover:text-indigo-700">Recalcular</a>
        @endif
    </div>

    {{-- Cobertura (D-081): crítico o moderado sin plan, o con un plan que termina demasiado lejos. --}}
    @if($advertenciaCobertura = $riesgo->advertenciaCobertura())
        <div class="mx-4 mb-3 flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs text-amber-900">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <p><span class="font-bold">Atención:</span> {{ $advertenciaCobertura }} <a href="#planes" class="font-semibold underline decoration-amber-400 hover:text-amber-700">Ver planes</a></p>
        </div>
    @endif

    {{-- Oculto: lo muestra la card de la revisión inicial (PendientesFicha) cuando falta la evaluación (D-048). --}}
    <div data-revision-recalcular class="hidden mx-4 mb-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5">
        <p class="text-xs text-red-800"><strong>Valor de la carga inicial.</strong> Falta recalcularlo con el wizard para la revisión.</p>
        @if($puedeRecalcular)
            <a href="{{ route('gestionriesgos.riesgos.recalcular', $riesgo) }}"
               class="mt-2 block text-center text-xs font-bold text-white bg-red-600 hover:bg-red-700 rounded-lg px-3 py-1.5">Recalcular ahora</a>
        @endif
    </div>

    {{-- Los tres escalones (D-088): inherente → residual → gestionado --}}
    <div class="mx-4 grid grid-cols-3 gap-2">
        @foreach($escalones as $esc)
            <div class="rounded-xl {{ $esc['c']['bg'] }} px-3 py-2.5">
                <p class="text-[10px] font-bold uppercase tracking-widest {{ $esc['c']['txt'] }} opacity-80">{{ $esc['etiqueta'] }}</p>
                <p class="text-3xl font-black tabular-nums leading-none {{ $esc['c']['txt'] }}">{{ $esc['valor'] }}</p>
                <span class="mt-1.5 inline-block text-[9px] font-extrabold uppercase tracking-wider rounded-full px-1.5 py-0.5 {{ $esc['c']['chip'] }}">{{ $esc['clasif']['etiqueta'] }}</span>
                <p class="mt-1 text-[10px] text-gray-500">{{ $esc['ayuda'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Proyección del borrador interno (D-044): no son los valores oficiales. --}}
    @if($riesgo->interno && $riesgo->estado?->nombre === 'borrador')
        <div class="mx-4 mt-2 rounded-lg border border-dashed border-violet-300 bg-violet-50/60 px-3 py-2 text-xs text-violet-800">
            <div class="flex items-center justify-between">
                <span class="font-semibold">Proyectado</span>
                <span class="tabular-nums">residual <strong class="text-sm">{{ $riesgo->valor_residual_proyectado }}</strong> · gestionado <strong class="text-sm">{{ $riesgo->valor_gestionado_proyectado }}</strong></span>
            </div>
            <p class="mt-0.5 text-[11px] text-violet-600">
                Con los controles (−{{ $riesgo->mitigacion_controles_proyectada }}) y planes (−{{ $riesgo->mitigacion_planes_proyectada }}) aprobados o internos. No son los valores oficiales.
            </p>
        </div>
    @endif

    {{-- Proyección mientras se editan controles o planes --}}
    <div x-show="proyectado !== null && (proyectado.residual !== {{ $riesgo->valor_residual }} || proyectado.gestionado !== {{ $riesgo->valor_gestionado }})" x-cloak
         class="mx-4 mt-2 flex items-center justify-between rounded-lg border border-dashed border-indigo-300 bg-indigo-50/60 px-3 py-1.5 text-xs text-indigo-800">
        <span>Con lo que estás editando</span>
        <span class="tabular-nums">residual <strong x-text="proyectado?.residual"></strong> · gestionado <strong x-text="proyectado?.gestionado"></strong></span>
    </div>

    {{-- Barra: inherente (tenue), residual (medio) y gestionado (lleno) --}}
    <div data-detalle-valor class="mx-4 mt-3">
        <div class="relative h-2 rounded-full bg-gray-100 overflow-hidden">
            <div class="absolute inset-y-0 left-0 {{ $cTotal['bar'] }} opacity-20" style="width: {{ $pctTotal }}%"></div>
            <div class="absolute inset-y-0 left-0 {{ $cResidual['bar'] }} opacity-50" style="width: {{ $pctResidual }}%"></div>
            <div class="absolute inset-y-0 left-0 {{ $cGestionado['bar'] }}" style="width: {{ $pctGestionado }}%"></div>
        </div>
        <div class="mt-1 flex justify-between text-[10px] text-gray-400 tabular-nums"><span>0</span><span>{{ $escala }}</span></div>
    </div>

    {{-- La cuenta, por eje --}}
    <div data-detalle-valor class="mx-4 mt-3 mb-4">
        <table class="w-full text-sm tabular-nums">
            <thead>
                <tr class="text-[10px] uppercase tracking-wider text-gray-400">
                    <th class="py-1 text-left font-bold"></th>
                    <th class="py-1 text-right font-bold">Impacto</th>
                    <th class="py-1 text-right font-bold">Probab.</th>
                    <th class="py-1 text-right font-bold">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <tr>
                    <td class="py-1.5 font-semibold text-gray-700">Inherente</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $riesgo->impacto }}</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $riesgo->probabilidad }}</td>
                    <td class="py-1.5 text-right font-extrabold {{ $cTotal['txt'] }}">{{ $riesgo->valor_total }}</td>
                </tr>
                <tr>
                    <td class="py-1.5"><a href="#controles" class="text-gray-500 hover:text-indigo-700">− Controles aprobados</a></td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $desglose['controles']['impacto'] }}</td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $desglose['controles']['probabilidad'] }}</td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $riesgo->mitigacion_controles }}</td>
                </tr>
                <tr>
                    <td class="py-1.5 font-semibold text-gray-700">= Residual</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $eje('impacto', 1) }}</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $eje('probabilidad', 1) }}</td>
                    <td class="py-1.5 text-right font-extrabold {{ $cResidual['txt'] }}">{{ $riesgo->valor_residual }}</td>
                </tr>
                <tr>
                    <td class="py-1.5"><a href="#planes" class="text-gray-500 hover:text-indigo-700">− Planes aprobados</a></td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $desglose['planes']['impacto'] }}</td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $desglose['planes']['probabilidad'] }}</td>
                    <td class="py-1.5 text-right font-bold text-indigo-700">−{{ $riesgo->mitigacion_planes }}</td>
                </tr>
                <tr>
                    <td class="py-1.5 font-semibold text-gray-700">= Gestionado</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $eje('impacto', 2) }}</td>
                    <td class="py-1.5 text-right text-gray-800">{{ $eje('probabilidad', 2) }}</td>
                    <td class="py-1.5 text-right font-extrabold {{ $cGestionado['txt'] }}">{{ $riesgo->valor_gestionado }}</td>
                </tr>
            </tbody>
        </table>
        <div class="mt-1.5 space-y-0.5 text-[11px] text-gray-400">
            @if($hayAmbos)
                <p>Un control de ambos ejes mitiga la mitad de su valor en cada eje, redondeada hacia abajo.</p>
            @endif
            @if($hayPlanes)
                <p>Los planes descuentan en proporción al avance de sus tareas.</p>
            @endif
            @if($riesgo->gestionado_en_piso)
                <p>El valor no baja de {{ \App\Models\GestionRiesgos\Riesgo::RESIDUAL_MINIMO }}, por más que se mitigue.</p>
            @endif
        </div>
    </div>

    @if($propuestasValor->isNotEmpty())
        <a href="#ficha" class="block mx-4 mb-4 rounded-lg border border-dashed border-amber-300 bg-amber-50/70 px-3 py-2 text-xs text-amber-900 hover:bg-amber-50">
            @foreach($propuestasValor as $p)
                @foreach(['impacto' => 'Impacto', 'probabilidad' => 'Probabilidad'] as $campo => $etq)
                    @isset($p->data['diff']['campos'][$campo])
                        <span class="block">Propuesto: {{ $etq }} {{ $p->data['diff']['campos'][$campo]['antes'] }} → <strong>{{ $p->data['diff']['campos'][$campo]['despues'] }}</strong></span>
                    @endisset
                @endforeach
            @endforeach
            <span class="text-[10px] text-amber-700">Todavía no cuenta en el valor · ver en la ficha</span>
        </a>
    @endif
</div>
</section>
