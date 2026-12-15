<div class="space-y-5">

    <x-page-header title="Evaluación de Riesgos">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $riesgos->total() }} riesgo(s){{ $hayFiltros ? ' con los filtros aplicados' : '' }}</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\Riesgo::class)
                <a href="{{ route('gestionriesgos.riesgos.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nuevo Riesgo
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-gestionriesgos.filtros-listado :estados="$estados" :gerencias="$gerencias" :areas="$areas"
        :responsables="$responsables" :hayFiltros="$hayFiltros" placeholder="Nombre del riesgo…"
        :conEstado="false" etiquetaResponsable="Responsable">
        <div class="lg:col-span-2">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tipo</span>
            <select wire:model.live="filtroTipo" class="h-9 px-3 border border-gray-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Todos</option>
                @foreach($tiposRiesgo as $tipo)
                    <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Estado</span>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 h-9">
                @foreach($estados as $estado)
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="filtroEstados" value="{{ $estado->id }}"
                               class="w-3.5 h-3.5 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500">
                        <span class="text-xs text-gray-600">{{ $estado->etiqueta }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <label class="flex items-center gap-2 h-9 px-3 rounded-lg border border-gray-200 cursor-pointer text-xs font-semibold text-gray-600 hover:bg-gray-50">
            <input type="checkbox" wire:model.live="soloAlta" class="w-3.5 h-3.5 border-gray-300 rounded text-red-600 focus:ring-red-500">
            Sólo mayor criticidad
        </label>
    </x-gestionriesgos.filtros-listado>

    @php $pillColorMap = ['verde' => 'bg-green-500', 'amarillo' => 'bg-yellow-500', 'rojo' => 'bg-red-500']; @endphp

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <x-gestionriesgos.th-orden columna="nombre" :ordenarPor="$ordenarPor" :direccion="$direccion">Riesgo / Tipo</x-gestionriesgos.th-orden>
                        <x-gestionriesgos.th-orden columna="estado" :ordenarPor="$ordenarPor" :direccion="$direccion">Estado</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-center">
                            <div class="inline-flex items-center gap-2">
                                @foreach(['valor_total' => 'Inherente', 'valor_gestionado' => 'Gestionado'] as $col => $texto)
                                    @if(!$loop->first)<span class="text-gray-300">/</span>@endif
                                    <button type="button" wire:click="ordenar('{{ $col }}')" @class(['inline-flex items-center gap-1 uppercase hover:text-indigo-600', 'text-indigo-700' => $ordenarPor === $col])>
                                        {{ $texto }}
                                        @if($ordenarPor === $col)<span class="text-[10px]">{{ $direccion === 'asc' ? '▲' : '▼' }}</span>@endif
                                    </button>
                                @endforeach
                            </div>
                        </th>
                        <th class="px-4 py-3 text-left">Plan de acción</th>
                        <th class="px-4 py-3 text-left">Responsable / Área</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($riesgos as $riesgo)
                        <tr class="hover:bg-indigo-50/30 transition-colors align-top {{ $riesgo->mayor_criticidad ? 'border-l-4 border-l-red-400' : '' }}" wire:key="riesgo-{{ $riesgo->id }}">
                            <td class="px-4 py-3 max-w-md">
                                <a href="{{ route('gestionriesgos.riesgos.show', $riesgo) }}"
                                   class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors">
                                    {{ $riesgo->nombre }}
                                </a>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="text-xs text-gray-500">{{ $riesgo->tipoRiesgo->nombre ?? '—' }}</span>
                                    @if($riesgo->mayor_criticidad)
                                        <span class="inline-flex items-center px-1.5 rounded text-[9px] font-extrabold uppercase bg-red-100 text-red-700 tracking-wider">Mayor criticidad</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-gestionriesgos.estado-badge :estado="$riesgo->estado" size="sm" />
                                <x-gestionriesgos.interno-badge :activo="$riesgo->interno" size="sm" class="ml-1" />
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex items-stretch rounded-full overflow-hidden divide-x divide-white/40 shadow-sm"
                                     title="Inherente: {{ $riesgo->valor_total }} · Gestionado: {{ $riesgo->valor_gestionado }}">
                                    <span class="{{ $pillColorMap[$riesgo->clasificacion_total['color']] }} text-white text-xs font-extrabold px-3 py-1 flex items-center justify-center">
                                        {{ $riesgo->valor_total }}
                                    </span>
                                    <span class="{{ $pillColorMap[$riesgo->clasificacion_gestionado['color']] }} text-white text-xs font-extrabold px-3 py-1 flex items-center justify-center">
                                        {{ $riesgo->valor_gestionado }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @forelse($riesgo->planesAccion as $plan)
                                    <div class="flex items-center gap-2 {{ !$loop->last ? 'mb-1' : '' }}">
                                        <button type="button"
                                                onclick="Livewire.dispatch('ver-plan', {id: {{ $plan->id }}})"
                                                title="{{ $plan->nombre }}"
                                                class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $plan->avance === 100 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }} hover:opacity-75 transition-opacity">
                                            {{ $plan->avance !== null ? $plan->avance.'%' : '—' }}
                                        </button>
                                        <span class="text-gray-600 truncate max-w-[14rem]">{{ $plan->nombre }}</span>
                                        @if($plan->vencimiento)
                                            <span class="{{ $plan->esta_vencido ? 'text-red-500 font-semibold' : 'text-gray-400' }} shrink-0 tabular-nums">{{ $plan->vencimiento->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-gray-400">Sin plan</span>
                                @endforelse
                            </td>
                            <x-gestionriesgos.celda-responsable :elemento="$riesgo" :gerencias="$gerenciasPorArea" :responsables="$responsablesPorArea" etiquetaVacia="Sin gerente definido" />
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-400 italic">
                                {{ $hayFiltros ? 'Ningún riesgo coincide con los filtros.' : 'No hay riesgos registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($riesgos->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $riesgos->links() }}
            </div>
        @endif
    </div>

</div>
