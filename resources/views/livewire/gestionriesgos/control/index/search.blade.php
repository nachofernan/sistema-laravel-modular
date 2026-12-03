<div class="space-y-5">

    <x-page-header title="Controles">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $controles->total() }} control(es){{ $hayFiltros ? ' con los filtros aplicados' : '' }}</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\Control::class)
                <a href="{{ route('gestionriesgos.controles.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nuevo Control
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-gestionriesgos.filtros-listado :estados="$estados" :gerencias="$gerencias" :areas="$areas"
        :responsables="$responsables" :hayFiltros="$hayFiltros" placeholder="Nombre del control…">
        <x-gestionriesgos.filtro-segmentado etiqueta="Mitiga" propiedad="filtroEje" :actual="$filtroEje"
            :opciones="['' => 'Todos'] + \App\Models\GestionRiesgos\Control::EJES + ['sin_eje' => 'Sin definir']" />
    </x-gestionriesgos.filtros-listado>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <x-gestionriesgos.th-orden columna="nombre" :ordenarPor="$ordenarPor" :direccion="$direccion">Control</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <x-gestionriesgos.th-orden columna="mitigacion_default" :ordenarPor="$ordenarPor" :direccion="$direccion" align="center">Mitigación</x-gestionriesgos.th-orden>
                        <th class="px-4 py-3 text-left">Mitiga</th>
                        <th class="px-4 py-3 text-left">Riesgos</th>
                        <th class="px-4 py-3 text-left">Responsable / Área</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($controles as $control)
                        <tr class="hover:bg-indigo-50/30 transition-colors align-top" wire:key="control-{{ $control->id }}">
                            <td class="px-4 py-3 max-w-md">
                                <a href="{{ route('gestionriesgos.controles.show', $control) }}"
                                   class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors">
                                    {{ $control->nombre }}
                                </a>
                                @if($control->descripcion)
                                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $control->descripcion }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-gestionriesgos.estado-badge :estado="$control->estado" size="sm" />
                                <x-gestionriesgos.interno-badge :activo="$control->interno ?? false" size="sm" class="ml-1" />
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 tabular-nums">
                                    {{ $control->mitigacion_default }}
                                </span>
                                <x-gestionriesgos.clasificacion-control :control="$control" size="xs" class="mt-1" />
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                @if($control->eje)
                                    <span class="text-gray-700">{{ \App\Models\GestionRiesgos\Control::EJES[$control->eje] }}</span>
                                @else
                                    <span class="text-amber-700">Sin definir</span>
                                @endif
                            </td>
                            <x-gestionriesgos.celda-vinculos :items="$control->riesgos" ruta="gestionriesgos.riesgos.show" />
                            <x-gestionriesgos.celda-responsable :elemento="$control" :gerencias="$gerenciasPorArea" />
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                {{ $hayFiltros ? 'Ningún control coincide con los filtros.' : 'No hay controles registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($controles->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $controles->links() }}
            </div>
        @endif
    </div>

</div>
