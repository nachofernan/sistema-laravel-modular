<div>
    <!-- Filtros y búsqueda -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       id="search"
                       class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                       placeholder="Número de OC, legajo o proveedor...">
            </div>
            <div>
                <label for="tipo_filter" class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                <select wire:model.live="tipo_filter"
                        id="tipo_filter"
                        class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="servicio">Servicios</option>
                    <option value="material">Materiales</option>
                </select>
            </div>
            <div>
                <label for="estado" class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                <select wire:model.live="estado"
                        id="estado"
                        class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="activa">Activas</option>
                    <option value="archivada">Archivadas</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Resultados -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">Órdenes de compra</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                {{ $ordenes->total() }} OC
            </span>
        </div>

        @if($ordenes->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">OC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Proveedor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sedes</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Suscripta</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Inicio</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Fin</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">OK</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($ordenes as $oc)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}" class="text-sm font-medium text-gray-900 hover:text-blue-600 transition-colors">{{ $oc->numero_oc ?? 'Sin número' }}</a>
                                <div class="text-xs text-gray-500">{{ ucfirst($oc->tipo ?? '') }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $proveedores[$oc->proveedor_id]->razonsocial ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $oc->ordenCompraSedes->map(fn ($p) => $sedes[$p->sede_id]->nombre ?? null)->filter()->implode(', ') ?: '—' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->fecha_oc_suscripta?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->fecha_inicio_obra?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->fecha_fin_obra?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($oc->tipo === 'servicio')
                                    @foreach (['RRHH' => [$oc->fecha_ok_rrhh, $oc->requiere_ok_rrhh], 'SeH' => [$oc->fecha_ok_seh, $oc->requiere_ok_seh], 'MA' => [$oc->fecha_ok_ma, $oc->requiere_ok_ma], 'Tes' => [$oc->fecha_ok_tesoreria, $oc->requiere_ok_tesoreria], 'Leg' => [$oc->fecha_ok_legales, $oc->requiere_ok_legales]] as $area => [$fecha, $necesita])
                                        {{-- Un OK que no se necesita (y no se dio) no se muestra. --}}
                                        @continue(! $fecha && ! $necesita)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium {{ $fecha ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500' }}"
                                              title="{{ $fecha ? 'OK '.$area.': '.$fecha->format('d/m/Y') : 'Pendiente '.$area }}">{{ $area }}</span>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                {{ $ordenes->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-2">No se encontraron órdenes de compra</h3>
                <p class="text-gray-500">
                    @if($search || $tipo_filter)
                        No hay OC que coincidan con los filtros aplicados
                    @else
                        Todavía no hay OC cargadas para tu área
                    @endif
                </p>
            </div>
        @endif
    </div>
</div>
