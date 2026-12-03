<div class="space-y-5">

    <x-page-header title="Objetivos">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $objetivos->total() }} objetivo(s){{ $hayFiltros ? ' con los filtros aplicados' : '' }}</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\Objetivo::class)
                <a href="{{ route('gestionriesgos.objetivos.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nuevo Objetivo
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-gestionriesgos.filtros-listado :estados="$estados" :gerencias="$gerencias" :areas="$areas"
        :responsables="$responsables" :hayFiltros="$hayFiltros" placeholder="Nombre del objetivo…">
        <x-gestionriesgos.filtro-segmentado etiqueta="Clasificación" propiedad="filtroClasificacion" :actual="$filtroClasificacion"
            :opciones="['' => 'Todos', 'peis' => 'PEIS', 'contribuye' => 'Contribuyen a un PEIS', 'estrategico' => 'Estratégicos', 'otros' => 'Otros']" />
    </x-gestionriesgos.filtros-listado>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <x-gestionriesgos.th-orden columna="nombre" :ordenarPor="$ordenarPor" :direccion="$direccion">Objetivo</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-left">PEIS</th>
                        <x-gestionriesgos.th-orden columna="fecha_objetivo" :ordenarPor="$ordenarPor" :direccion="$direccion" align="center">Fecha objetivo</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Riesgos</th>
                        <th class="px-4 py-3 text-left">Responsable / Área</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($objetivos as $objetivo)
                        <tr class="hover:bg-indigo-50/30 transition-colors align-top" wire:key="objetivo-{{ $objetivo->id }}">
                            <td class="px-4 py-3 max-w-md">
                                <a href="{{ route('gestionriesgos.objetivos.show', $objetivo) }}"
                                   class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors">
                                    {{ $objetivo->nombre }}
                                </a>
                                @if($objetivo->descripcion)
                                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $objetivo->descripcion }}</p>
                                @endif
                                @if($objetivo->estrategico || $objetivo->es_peis)
                                    <div class="flex gap-1 mt-1">
                                        @if($objetivo->estrategico)
                                            <span class="text-[9px] font-bold bg-indigo-100 text-indigo-700 px-1.5 py-0.5 rounded uppercase">Estratégico</span>
                                        @endif
                                        @if($objetivo->es_peis)
                                            <span class="text-[9px] font-bold bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded uppercase">PEIS</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-gestionriesgos.estado-badge :estado="$objetivo->estado" size="sm" />
                                <x-gestionriesgos.interno-badge :activo="$objetivo->interno" size="sm" class="ml-1" />
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if($objetivo->es_peis)
                                    <span class="text-gray-600">
                                        {{ $objetivo->contribuyentes_count }} {{ $objetivo->contribuyentes_count === 1 ? 'objetivo contribuye' : 'objetivos contribuyen' }}
                                    </span>
                                @elseif($objetivo->peis->isNotEmpty())
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Contribuye a</span>
                                    @foreach($objetivo->peis as $peis)
                                        <a href="{{ route('gestionriesgos.objetivos.show', $peis) }}" class="block text-amber-800 hover:underline">{{ $peis->nombre }}</a>
                                    @endforeach
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-gray-600 text-xs whitespace-nowrap tabular-nums">
                                {{ $objetivo->fecha_objetivo?->format('d/m/Y') ?? '—' }}
                            </td>
                            <x-gestionriesgos.celda-vinculos :items="$objetivo->riesgos" ruta="gestionriesgos.riesgos.show" />
                            <x-gestionriesgos.celda-responsable :elemento="$objetivo" :gerencias="$gerenciasPorArea" />
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                {{ $hayFiltros ? 'Ningún objetivo coincide con los filtros.' : 'No hay objetivos registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($objetivos->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $objetivos->links() }}
            </div>
        @endif
    </div>

</div>
