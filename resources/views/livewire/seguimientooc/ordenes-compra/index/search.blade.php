@php
    // Abreviatura de cada área para los chips; el nombre completo viene del modelo.
    $abreviaturas = ['rrhh' => 'RRHH', 'seh' => 'SeH', 'ma' => 'MA', 'tesoreria' => 'Tes', 'legales' => 'Leg'];
    $colorPendiente = ['rojo' => 'bg-red-100 text-red-800', 'amarillo' => 'bg-yellow-100 text-yellow-800'];
    $colorFila = ['rojo' => 'bg-red-50', 'amarillo' => 'bg-yellow-50'];
    $nombreTipo = $esServicio ? 'servicios' : 'materiales';
@endphp
<div>
    <!-- Toggle de tipo: se ve uno u otro, nunca los dos juntos -->
    <div class="mb-4 inline-flex rounded-md shadow-sm" role="group">
        <button type="button" wire:click="cambiarTipo('servicio')"
                class="px-4 py-2 text-sm font-medium border border-gray-300 rounded-l-md transition-colors {{ $esServicio ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
            Servicios
        </button>
        <button type="button" wire:click="cambiarTipo('material')"
                class="px-4 py-2 text-sm font-medium border border-l-0 border-gray-300 rounded-r-md transition-colors {{ ! $esServicio ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
            Materiales
        </button>
    </div>

    <!-- Búsqueda y estado -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       id="search"
                       class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                       placeholder="Número de OC, legajo o proveedor...">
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

    @if ($resumen)
        <!-- Resumen de alertas (solo servicios activos) -->
        <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
            <span class="inline-flex items-center px-3 py-1 rounded-full font-medium {{ $resumen['rojo'] ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-500' }}">
                🔴 {{ $resumen['rojo'] }} en rojo
            </span>
            <span class="inline-flex items-center px-3 py-1 rounded-full font-medium {{ $resumen['amarillo'] ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-500' }}">
                🟡 {{ $resumen['amarillo'] }} en amarillo
            </span>
            <span class="text-xs text-gray-500">
                Rojo: faltan {{ \App\Models\SeguimientoOC\OrdenCompra::ALERTA_ROJO_DIAS }} días o menos para el inicio de obra (o ya empezó) y falta algún OK.
                Amarillo: faltan {{ \App\Models\SeguimientoOC\OrdenCompra::ALERTA_AMARILLO_DIAS }} días o menos.
            </span>
        </div>
    @endif

    <!-- Resultados -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">Órdenes de compra: {{ $nombreTipo }}{{ $estado === 'archivada' ? ' archivados' : '' }}</h3>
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
                            @if ($esServicio)
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Inicio de obra</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Fin de obra</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">OK de las áreas</th>
                            @else
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">OC suscripta</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Entrega a cargo de</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Póliza de anticipo</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($ordenes as $oc)
                        @php $alerta = $esServicio ? $oc->alerta() : null; @endphp
                        <tr class="hover:bg-gray-50 transition-colors {{ $colorFila[$alerta] ?? '' }}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}" class="text-sm font-medium text-gray-900 hover:text-blue-600 transition-colors">{{ $oc->numero_oc ?? 'Sin número' }}</a>
                                @if ($oc->legajo_electronico)
                                    <div class="text-xs text-gray-500">Legajo {{ $oc->legajo_electronico }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $proveedores[$oc->proveedor_id]->razonsocial ?? '—' }}
                                @if ($oc->proveedor_contacto_email)
                                    <div class="text-xs text-gray-500">{{ $oc->proveedor_contacto_email }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $oc->ordenCompraSedes->map(fn ($p) => $sedes[$p->sede_id]->nombre ?? null)->filter()->implode(', ') ?: '—' }}
                            </td>
                            @if ($esServicio)
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-700">{{ $oc->fecha_inicio_obra?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->fecha_fin_obra?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-6 py-4">
                                    @foreach ($abreviaturas as $clave => $abreviatura)
                                        @php
                                            $fecha = $oc->{"fecha_ok_$clave"};
                                            $necesita = $oc->{"requiere_ok_$clave"};
                                        @endphp
                                        {{-- Un OK que no se necesita (y no se dio) no se muestra. --}}
                                        @continue(! $fecha && ! $necesita)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium {{ $fecha ? 'bg-green-100 text-green-800' : ($colorPendiente[$alerta] ?? 'bg-gray-100 text-gray-500') }}"
                                              title="{{ $fecha ? 'OK '.$abreviatura.': '.$fecha->format('d/m/Y') : 'Pendiente '.$abreviatura }}">{{ $abreviatura }}</span>
                                    @endforeach
                                    @if ($alerta)
                                        <div class="mt-1 text-xs {{ $alerta === 'rojo' ? 'text-red-700' : 'text-yellow-700' }}">
                                            Falta el OK de: {{ implode(', ', $oc->okPendientes()) }}
                                        </div>
                                    @endif
                                </td>
                            @else
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->fecha_oc_suscripta?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ ['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">{{ $oc->poliza_anticipo === null ? '—' : ($oc->poliza_anticipo ? 'Sí' : 'No') }}</td>
                            @endif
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
                    @if($search || $estado === 'archivada')
                        No hay OC que coincidan con los filtros aplicados
                    @else
                        Todavía no hay {{ $nombreTipo }} activos cargados para tu área
                    @endif
                </p>
            </div>
        @endif
    </div>
</div>
