{{-- Matrices de calor inherente, residual y gestionada (D-089), con la posición real por eje. Espera $matrices (PanelRiesgos::matrices()). La usan Resumen y Tablero. --}}
@php
    $paleta = [
        'verde'    => ['tint' => 'bg-green-50', 'full' => 'bg-green-500'],
        'amarillo' => ['tint' => 'bg-amber-50', 'full' => 'bg-amber-400'],
        'rojo'     => ['tint' => 'bg-red-50',   'full' => 'bg-red-500'],
    ];
@endphp
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <div class="mb-4">
        <h2 class="text-lg font-bold text-gray-900">Matriz de calor</h2>
        <p class="text-xs text-gray-500 mt-0.5">
            Impacto × probabilidad en cada estado: inherente, residual (con los controles) y gestionado (con los
            planes). Cada riesgo está en el impacto y la probabilidad que le quedan en ese estado.
        </p>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        @foreach(\App\Services\GestionRiesgos\Reportes\Reporte::ESCALONES as $escalon => $titulo)
            @php $matriz = ['titulo' => $titulo, 'celdas' => $matrices[$escalon]]; @endphp
            <div>
                <div class="text-xs font-semibold text-gray-600 text-center mb-2">{{ $matriz['titulo'] }}</div>
                <div class="overflow-x-auto">
                    <div class="flex">
                        <div class="flex flex-col items-center justify-center pr-2">
                            <span class="text-[11px] font-semibold text-gray-500 -rotate-90 whitespace-nowrap">Impacto →</span>
                        </div>
                        <table class="border-separate" style="border-spacing: 3px;">
                            <tbody>
                                @for($imp = 10; $imp >= 0; $imp--)
                                    <tr>
                                        <td class="text-[10px] text-gray-400 font-mono pr-1 text-right align-middle">{{ $imp }}</td>
                                        @for($prob = 0; $prob <= 10; $prob++)
                                            @php
                                                $cls = \App\Models\GestionRiesgos\Riesgo::clasificacion($imp + $prob);
                                                $count = $matriz['celdas'][$imp.'-'.$prob] ?? 0;
                                                $bg = $count ? $paleta[$cls['color']]['full'].' text-white' : $paleta[$cls['color']]['tint'].' text-transparent';
                                            @endphp
                                            <td>
                                                <div class="w-7 h-7 rounded text-[11px] font-bold flex items-center justify-center {{ $bg }}"
                                                     title="Impacto {{ $imp }} · Prob. {{ $prob }}{{ $count ? ' · '.$count.' riesgo(s)' : '' }}">
                                                    {{ $count ?: '·' }}
                                                </div>
                                            </td>
                                        @endfor
                                    </tr>
                                @endfor
                                <tr>
                                    <td></td>
                                    @for($prob = 0; $prob <= 10; $prob++)
                                        <td class="text-[10px] text-gray-400 font-mono text-center pt-1">{{ $prob }}</td>
                                    @endfor
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-[11px] font-semibold text-gray-500 text-center mt-1 pl-8">Probabilidad →</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex items-center gap-4 text-xs mt-4">
        @foreach(['rojo' => 'Crítico (14-20)', 'amarillo' => 'Moderado (10-13)', 'verde' => 'Bajo (0-9)'] as $color => $label)
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3 h-3 rounded {{ $paleta[$color]['full'] }}"></span>
                <span class="text-gray-500">{{ $label }}</span>
            </span>
        @endforeach
    </div>
</div>
