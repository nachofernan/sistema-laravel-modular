{{--
    Tablero (D-087): visualizador del alcance elegido. Los datos salen de ReporteTablero;
    cada gráfico es un <x-gestionriesgos.grafico> (Chart.js). Las barras por gerencia se
    pueden cliquear para acotar el panel a esa gerencia.
--}}
@php
    $k = $tablero['kpis'];
    $tiles = [
        ['valor' => $k['total'], 'sufijo' => '', 'titulo' => 'Riesgos en la vista', 'clase' => 'text-indigo-600', 'detalle' => null],
        ['valor' => $k['pctCriticosGestionado'], 'sufijo' => '%', 'titulo' => 'Críticos (gestionado)', 'clase' => 'text-red-600',
         'detalle' => $k['pctCriticosInherente'].'% inh. · '.$k['pctCriticosResidual'].'% res. · '.$k['criticosInherente'].' → '.$k['criticosResidual'].' → '.$k['criticosGestionado']],
        ['valor' => $k['pctReduccion'], 'sufijo' => '%', 'titulo' => 'Reducción del valor', 'clase' => 'text-green-600',
         'detalle' => 'controles '.$k['pctReduccionControles'].'% · planes '.$k['pctReduccionPlanes'].'%'],
        ['valor' => $k['pctConControl'], 'sufijo' => '%', 'titulo' => 'Con control aprobado', 'clase' => 'text-indigo-600', 'detalle' => null],
        ['valor' => $k['pctConPlan'], 'sufijo' => '%', 'titulo' => 'Con plan de acción', 'clase' => 'text-indigo-600',
         'detalle' => $k['pctPlanVencido'].'% con plan vencido'],
        ['valor' => $k['tareasVencidas'], 'sufijo' => '', 'titulo' => 'Tareas vencidas', 'clase' => $k['tareasVencidas'] ? 'text-red-600' : 'text-gray-400', 'detalle' => null],
    ];
    $ayudaClic = 'Clic en una gerencia para verla sola';
@endphp

<div class="space-y-8">

    {{-- KPIs --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        @foreach($tiles as $t)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <div class="text-3xl font-extrabold {{ $t['clase'] }}">{{ $t['valor'] }}<span class="text-xl">{{ $t['sufijo'] }}</span></div>
                <div class="text-xs font-medium text-gray-600 mt-1">{{ $t['titulo'] }}</div>
                @if($t['detalle'])
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $t['detalle'] }}</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Riesgos y valor de riesgo --}}
    <section class="space-y-4">
        <h2 class="text-base font-bold text-gray-900">Riesgos y valor de riesgo</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-gestionriesgos.grafico titulo="Valor de riesgo inherente" :spec="$tablero['riesgos']['inherente']" ayuda="del wizard" />
            <x-gestionriesgos.grafico titulo="Valor de riesgo residual" :spec="$tablero['riesgos']['residual']" ayuda="con los controles" />
            <x-gestionriesgos.grafico titulo="Valor de riesgo gestionado" :spec="$tablero['riesgos']['gestionado']" ayuda="con controles y planes" />
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <x-gestionriesgos.grafico titulo="Evolución del valor de riesgo" :spec="$tablero['riesgos']['porEscalon']" ayuda="inherente → residual → gestionado" class="lg:col-span-2" />
            <x-gestionriesgos.grafico titulo="Respuesta al riesgo" :spec="$tablero['riesgos']['porRespuesta']" />
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-gestionriesgos.grafico titulo="Valor de riesgo por gerencia" :spec="$tablero['riesgos']['porGerencia']" :ayuda="'Por gerencia: inherente, residual y gestionado (del más tenue al pleno). '.$ayudaClic" alto="h-96" />
            <x-gestionriesgos.grafico titulo="Riesgos por tipo" :spec="$tablero['riesgos']['porTipo']" alto="h-80" />
        </div>
        <x-gestionriesgos.grafico titulo="Riesgos por dimensión" :spec="$tablero['riesgos']['porDimension']" ayuda="un riesgo cuenta en cada una de sus dimensiones" />
        @include('livewire.gestionriesgos.panel.matriz')
    </section>

    {{-- Controles --}}
    <section class="space-y-4">
        <h2 class="text-base font-bold text-gray-900">
            Controles <span class="text-sm font-medium text-gray-400">· {{ $tablero['controles']['total'] }} aprobados sobre estos riesgos</span>
        </h2>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <x-gestionriesgos.grafico titulo="Clasificación de los controles" :spec="$tablero['controles']['clasificacion']" />
            <x-gestionriesgos.grafico titulo="Efectividad promedio por gerencia" :spec="$tablero['controles']['efectividadPorGerencia']" :ayuda="$ayudaClic" class="lg:col-span-2" />
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Críticos en residual sin control aprobado</h3>
            @forelse($tablero['controles']['criticosSinControl'] as $r)
                <a href="{{ route('gestionriesgos.riesgos.show', $r['id']) }}"
                   class="flex items-center justify-between gap-3 py-2 border-t border-gray-100 first:border-t-0 text-sm hover:bg-gray-50 -mx-2 px-2 rounded">
                    <span class="text-gray-800 truncate">{{ $r['nombre'] }}</span>
                    <span class="flex items-center gap-3 shrink-0">
                        <span class="text-xs text-gray-400">{{ $r['gerencia'] }}</span>
                        <span class="text-xs font-bold text-white bg-red-500 rounded px-1.5 py-0.5">{{ $r['residual'] }}</span>
                    </span>
                </a>
            @empty
                <p class="text-xs text-gray-400">Ninguno: todos los críticos tienen al menos un control aprobado.</p>
            @endforelse
        </div>
    </section>

    {{-- Planes y tareas --}}
    <section class="space-y-4">
        <h2 class="text-base font-bold text-gray-900">Planes y tareas</h2>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <x-gestionriesgos.grafico titulo="Riesgos según su plan" :spec="$tablero['planes']['situacion']" />
            <x-gestionriesgos.grafico titulo="Avance promedio de los planes" :spec="$tablero['planes']['avancePorGerencia']" :ayuda="$ayudaClic" class="lg:col-span-2" />
        </div>
        <x-gestionriesgos.grafico titulo="Tareas pendientes por mes de vencimiento" :spec="$tablero['planes']['tareasPorMes']" ayuda="validadas o aprobadas, con avance menor a 100%" />
    </section>

    {{-- Evolución y comité --}}
    <section class="space-y-4">
        <h2 class="text-base font-bold text-gray-900">Evolución y comité</h2>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-gestionriesgos.grafico titulo="Riesgos mes a mes" :spec="$tablero['evolucion']" ayuda="en el rango desde / hasta" alto="h-72" />
            @if($tablero['comite'])
                <x-gestionriesgos.grafico titulo="Resuelto por el comité en cada reunión" :spec="$tablero['comite']" ayuda="toda la empresa" alto="h-72" />
            @endif
        </div>
    </section>
</div>
