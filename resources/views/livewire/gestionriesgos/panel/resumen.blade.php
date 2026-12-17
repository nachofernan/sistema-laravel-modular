@php
    $tiles = [
        ['etiqueta' => 'critico',  'titulo' => 'Críticos',  'clase' => 'text-red-600'],
        ['etiqueta' => 'moderado', 'titulo' => 'Moderados', 'clase' => 'text-amber-600'],
        ['etiqueta' => 'bajo',     'titulo' => 'Bajos',     'clase' => 'text-green-600'],
    ];
@endphp

<div class="space-y-6">

    {{-- KPIs: inherente → residual → gestionado (D-089) --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <div class="text-3xl font-extrabold text-indigo-600">{{ $total }}</div>
            <div class="text-xs font-medium text-gray-500 mt-1">{{ Str::plural('Riesgo', $total) }} en tu vista</div>
        </div>
        @foreach($tiles as $t)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <div class="flex items-baseline gap-1.5">
                    <span class="text-base font-bold text-gray-400" title="Inherente">{{ $kpis['inherente'][$t['etiqueta']] }}</span>
                    <span class="text-gray-300">→</span>
                    <span class="text-lg font-bold text-gray-500" title="Residual">{{ $kpis['residual'][$t['etiqueta']] }}</span>
                    <span class="text-gray-300">→</span>
                    <span class="text-3xl font-extrabold {{ $t['clase'] }}" title="Gestionado">{{ $kpis['gestionado'][$t['etiqueta']] }}</span>
                </div>
                <div class="text-xs font-medium text-gray-500 mt-1">{{ $t['titulo'] }} <span class="text-gray-400">(inh. → res. → gest.)</span></div>
            </div>
        @endforeach
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <div class="text-3xl font-extrabold {{ $kpis['plan']['vencido'] ? 'text-red-600' : 'text-gray-400' }}">{{ $kpis['plan']['vencido'] }}</div>
            <div class="text-xs font-medium text-gray-500 mt-1">Con plan vencido <span class="text-gray-400">· {{ $kpis['plan']['sin_plan'] }} sin plan</span></div>
        </div>
    </div>

    {{-- Accesos: Pendientes y Vencimientos --}}
    <div class="flex flex-wrap gap-3 text-sm">
        @if($pendientes['mostrar'])
            <a href="{{ route('gestionriesgos.pendientes.index') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 hover:border-indigo-300 transition">
                <span class="font-bold text-indigo-600">{{ $pendientes['total'] }}</span>
                <span class="text-gray-600">pendientes para {{ $pendientes['accion'] }}</span>
                <span class="text-indigo-600">→</span>
            </a>
        @endif
        <a href="{{ route('gestionriesgos.vencimientos.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 hover:border-indigo-300 transition">
            <span class="font-bold text-red-600">{{ $vencimientos['vencidas'] }}</span>
            <span class="text-gray-600">tareas vencidas ·</span>
            <span class="font-bold text-amber-600">{{ $vencimientos['porVencer'] }}</span>
            <span class="text-gray-600">por vencer en 30 días</span>
            <span class="text-indigo-600">→</span>
        </a>
    </div>

    <x-gestionriesgos.grafico titulo="Evolución del valor de riesgo" :spec="$porEscalon" ayuda="inherente → residual (controles) → gestionado (planes)" alto="h-48" />

    @include('livewire.gestionriesgos.panel.matriz')
</div>
