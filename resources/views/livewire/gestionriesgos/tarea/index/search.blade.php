<div class="space-y-5">

    <x-page-header title="Tareas">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $tareas->total() }} tarea(s){{ $hayFiltros ? ' con los filtros aplicados' : '' }}</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\Tarea::class)
                <a href="{{ route('gestionriesgos.tareas.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva Tarea
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-gestionriesgos.filtros-listado :estados="$estados" :gerencias="$gerencias" :areas="$areas"
        :responsables="$responsables" :hayFiltros="$hayFiltros" placeholder="Nombre de la tarea…">
        <x-gestionriesgos.filtro-segmentado etiqueta="Vencimiento" propiedad="filtroVencimiento" :actual="$filtroVencimiento"
            :opciones="['' => 'Todas', 'vencidas' => 'Vencidas', 'por_vencer' => 'Por vencer ('.\App\Livewire\GestionRiesgos\Tarea\Index\Search::DIAS_POR_VENCER.' días)', 'en_plazo' => 'En plazo o completas', 'sin_fecha' => 'Sin fecha']" />
    </x-gestionriesgos.filtros-listado>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <x-gestionriesgos.th-orden columna="nombre" :ordenarPor="$ordenarPor" :direccion="$direccion">Tarea</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <x-gestionriesgos.th-orden columna="porcentaje_avance" :ordenarPor="$ordenarPor" :direccion="$direccion" align="center">Avance</x-gestionriesgos.th-orden>
                        <x-gestionriesgos.th-orden columna="fecha" :ordenarPor="$ordenarPor" :direccion="$direccion" align="center">Fecha límite</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Planes</th>
                        <th class="px-4 py-3 text-left">Responsable / Área</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($tareas as $tarea)
                        @php $vencida = $tarea->fecha && $tarea->fecha->lt($hoy) && $tarea->porcentaje_avance < 100; @endphp
                        <tr class="hover:bg-indigo-50/30 transition-colors align-top {{ $vencida ? 'border-l-4 border-l-red-400' : '' }}" wire:key="tarea-{{ $tarea->id }}">
                            <td class="px-4 py-3 max-w-md">
                                <a href="{{ route('gestionriesgos.tareas.show', $tarea) }}"
                                   class="font-semibold hover:text-indigo-600 transition-colors {{ $vencida ? 'text-red-700' : 'text-gray-900' }}">
                                    {{ $tarea->nombre }}
                                </a>
                                @if($tarea->descripcion)
                                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $tarea->descripcion }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-gestionriesgos.estado-badge :estado="$tarea->estado" size="sm" />
                                <x-gestionriesgos.interno-badge :activo="$tarea->interno" size="sm" class="ml-1" />
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <div class="w-16 bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="{{ $tarea->porcentaje_avance === 100 ? 'bg-green-500' : ($vencida ? 'bg-red-400' : 'bg-amber-500') }} h-1.5 rounded-full"
                                             style="width: {{ $tarea->porcentaje_avance }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold w-9 tabular-nums {{ $tarea->porcentaje_avance === 100 ? 'text-green-600' : ($vencida ? 'text-red-600' : 'text-gray-600') }}">
                                        {{ $tarea->porcentaje_avance }}%
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center text-xs whitespace-nowrap tabular-nums">
                                @if($tarea->fecha)
                                    <span class="{{ $vencida ? 'text-red-600 font-semibold' : 'text-gray-600' }}">{{ $tarea->fecha->format('d/m/Y') }}</span>
                                    @if($vencida)
                                        <span class="block mt-0.5 text-[9px] font-bold text-red-700 uppercase">Vencida</span>
                                    @endif
                                @else
                                    <span class="text-amber-700">Sin fecha</span>
                                @endif
                            </td>
                            <x-gestionriesgos.celda-vinculos :items="$tarea->planesAccion" ruta="gestionriesgos.planes.show" />
                            <x-gestionriesgos.celda-responsable :elemento="$tarea" :gerencias="$gerenciasPorArea" />
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                {{ $hayFiltros ? 'Ninguna tarea coincide con los filtros.' : 'No hay tareas registradas.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tareas->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $tareas->links() }}
            </div>
        @endif
    </div>

</div>
