<div class="space-y-5">

    <x-page-header title="Planes de Acción">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $planes->total() }} plan(es){{ $hayFiltros ? ' con los filtros aplicados' : '' }}</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\PlanAccion::class)
                <a href="{{ route('gestionriesgos.planes.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nuevo Plan
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-gestionriesgos.filtros-listado :estados="$estados" :gerencias="$gerencias" :areas="$areas"
        :responsables="$responsables" :hayFiltros="$hayFiltros" placeholder="Nombre del plan…">
        <label class="flex items-center gap-2 h-9 px-3 rounded-lg border border-gray-200 cursor-pointer text-xs font-semibold text-gray-600 hover:bg-gray-50">
            <input type="checkbox" wire:model.live="soloSinTareas" class="w-3.5 h-3.5 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500">
            Sólo planes sin tareas
        </label>
        <label class="flex items-center gap-2 h-9 px-3 rounded-lg border border-gray-200 cursor-pointer text-xs font-semibold text-gray-600 hover:bg-gray-50">
            <input type="checkbox" wire:model.live="soloConVencidas" class="w-3.5 h-3.5 border-gray-300 rounded text-red-600 focus:ring-red-500">
            Con tareas vencidas
        </label>
    </x-gestionriesgos.filtros-listado>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <x-gestionriesgos.th-orden columna="nombre" :ordenarPor="$ordenarPor" :direccion="$direccion">Plan</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-center">Avance</th>
                        <th class="px-4 py-3 text-center">Vencimiento</th>
                        <th class="px-4 py-3 text-left">Riesgos</th>
                        <th class="px-4 py-3 text-left">Responsable / Área</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($planes as $plan)
                        @php
                            // Avance = accessor del modelo (sólo promedia tareas aprobadas, ver PlanAccion::getAvanceAttribute).
                            $avancePlan = $plan->avance;
                            $vencPlan = $plan->vencimiento;
                            $planVencido = $plan->esta_vencido;
                        @endphp
                        <tr class="hover:bg-indigo-50/30 transition-colors align-top" wire:key="plan-{{ $plan->id }}">
                            <td class="px-4 py-3 max-w-md">
                                <a href="{{ route('gestionriesgos.planes.show', $plan) }}"
                                   class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors">
                                    {{ $plan->nombre }}
                                </a>
                                @if($plan->descripcion)
                                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $plan->descripcion }}</p>
                                @endif
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $plan->tareas->count() }} {{ $plan->tareas->count() === 1 ? 'tarea' : 'tareas' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-gestionriesgos.estado-badge :estado="$plan->estado" size="sm" />
                                <x-gestionriesgos.interno-badge :activo="$plan->interno" size="sm" class="ml-1" />
                                @if($planVencido)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700" title="Tiene tareas pendientes con la fecha vencida">Tareas vencidas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($avancePlan !== null)
                                    <div class="flex flex-col items-center gap-1">
                                        <div class="w-16 bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                            <div class="h-1.5 rounded-full {{ $avancePlan === 100 ? 'bg-green-500' : ($planVencido ? 'bg-red-400' : 'bg-amber-500') }}"
                                                 style="width: {{ $avancePlan }}%"></div>
                                        </div>
                                        <span class="text-[10px] font-bold {{ $avancePlan === 100 ? 'text-green-600' : ($planVencido ? 'text-red-600' : 'text-amber-600') }}">
                                            {{ $avancePlan }}%
                                        </span>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if($vencPlan)
                                    <span class="text-xs tabular-nums {{ $planVencido ? 'text-red-700 font-bold' : 'text-gray-600' }}">{{ $vencPlan->format('d/m/Y') }}</span>
                                    @if($planVencido)
                                        <span class="block mt-0.5 text-[9px] font-bold text-red-700 uppercase">Vencido</span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-300">—</span>
                                @endif
                            </td>
                            <x-gestionriesgos.celda-vinculos :items="$plan->riesgos" ruta="gestionriesgos.riesgos.show" />
                            <x-gestionriesgos.celda-responsable :elemento="$plan" :gerencias="$gerenciasPorArea" />
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                {{ $hayFiltros ? 'Ningún plan coincide con los filtros.' : 'No hay planes de acción registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($planes->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $planes->links() }}
            </div>
        @endif
    </div>

</div>
