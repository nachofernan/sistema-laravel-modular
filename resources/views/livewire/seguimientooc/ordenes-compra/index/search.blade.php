@php
    // Abreviatura de cada área para los chips; el nombre completo viene del modelo.
    $abreviaturas = ['rrhh' => 'RRHH', 'seh' => 'SeH', 'ma' => 'MA', 'tesoreria' => 'Tes', 'legales' => 'Leg'];
    $colorPendiente = ['rojo' => 'bg-red-100 text-red-800', 'amarillo' => 'bg-yellow-100 text-yellow-800'];
    $franja = ['rojo' => 'border-l-red-600','amarillo' => 'border-l-yellow-400'];
    $colorCuando = ['rojo' => 'text-red-600', 'amarillo' => 'text-yellow-600'];
    $nombreTipo = $esServicio ? 'servicios' : 'materiales';

    // Los grupos del panel: el listado ya viene ordenado así, acá solo se le pone el título a cada tramo.
    // En servicios la alerta es el inicio de obra contra los OK; en materiales, la fecha de entrega.
    $grupos = $esServicio
        ? [
            'rojo' => ['Urgentes', 'Empiezan en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ROJO_DIAS.' días o menos (o ya empezaron) y les falta algún OK', 'bg-red-600'],
            'amarillo' => ['Próximas', 'Empiezan en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_AMARILLO_DIAS.' días o menos y les falta algún OK', 'bg-yellow-400'],
            'sin-alerta' => ['Sin alerta', null, 'bg-gray-300'],
        ]
        : [
            'rojo' => ['Urgentes', 'La entrega vence en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS.' días o menos (o ya venció)', 'bg-red-600'],
            'amarillo' => ['Próximas', 'La entrega vence en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ENTREGA_AMARILLO_DIAS.' días o menos', 'bg-yellow-400'],
            'sin-alerta' => ['Sin alerta', null, 'bg-gray-300'],
        ];
    $detalleSinAlerta = $esServicio
        ? 'Tienen todos los OK, todavía falta para el inicio o no tienen fecha'
        : 'Todavía falta para la entrega, no tienen fecha o se dieron de baja';
    $grupoAnterior = null;

    $pestana = fn (bool $activa) => 'px-4 py-1.5 text-sm font-medium rounded-md transition-colors '
        .($activa ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900');
@endphp
<div>
    {{-- Barra del panel: búsqueda y estado. El tipo no se elige acá: servicios y materiales son dos pantallas del sidebar. --}}
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-3">
        <div class="relative flex-1">
            <label for="search" class="sr-only">Buscar</label>
            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
            </svg>
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   id="search"
                   class="block w-full pl-9 pr-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                   placeholder="Buscar por número de OC, legajo o proveedor...">
        </div>

        <div class="inline-flex self-start rounded-lg bg-gray-100 p-1" role="group">
            <button type="button" wire:click="$set('estado', 'activa')" class="{{ $pestana($estado !== 'archivada') }}">Activas</button>
            <button type="button" wire:click="$set('estado', 'archivada')" class="{{ $pestana($estado === 'archivada') }}">Archivadas</button>
        </div>
    </div>

    @include('livewire.seguimientooc.ordenes-compra.index._filtros')

    @if ($resumen)
        {{-- Resumen de alertas (solo activas, del tipo que se está viendo): cuenta todas las del usuario, no solo la página --}}
        @php
            $tarjetas = [
                ['en rojo', 'En rojo', $resumen['rojo'], 'bg-red-600', 'text-red-600', $grupos['rojo'][1]],
                ['en amarillo', 'En amarillo', $resumen['amarillo'], 'bg-yellow-400', 'text-yellow-600', $grupos['amarillo'][1]],
                ['sin alerta', 'Sin alerta', max(0, $total - $resumen['rojo'] - $resumen['amarillo']), 'bg-gray-300', 'text-gray-700', $detalleSinAlerta],
            ];
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            @foreach ($tarjetas as [$nivel, $titulo, $cantidad, $barra, $colorNumero, $detalle])
                <div class="flex items-stretch gap-4 bg-white rounded-lg border border-gray-200 shadow-sm px-5 py-4"
                     title="{{ $cantidad }} {{ $nivel }}: {{ $detalle }}">
                    <span class="w-1.5 rounded-full {{ $barra }}"></span>
                    <div class="min-w-0">
                        <div class="text-3xl font-bold leading-none {{ $cantidad ? $colorNumero : 'text-gray-300' }}">{{ $cantidad }}</div>
                        <div class="mt-1 text-sm font-medium text-gray-700">{{ $titulo }}</div>
                        <div class="text-xs text-gray-500">{{ $detalle }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Resultados: una tarjeta por OC --}}
    <div wire:loading.class="opacity-50" class="transition-opacity">
        @if ($ordenes->count() > 0)
            <div class="space-y-2">
                @foreach ($ordenes as $oc)
                    @php
                        $alerta = $oc->alerta();
                        $grupo = $alerta ?? 'sin-alerta';
                        $nombresSedes = $oc->ordenCompraSedes->map(fn ($p) => $sedes[$p->sede_id]->nombre ?? null)->filter();
                    @endphp

                    @if ($resumen && $grupo !== $grupoAnterior)
                        @php $grupoAnterior = $grupo; @endphp
                        <div class="flex items-center gap-2 pt-4 first:pt-0 pb-1">
                            <span class="h-2.5 w-2.5 rounded-full {{ $grupos[$grupo][2] }}"></span>
                            <h3 class="text-sm font-semibold text-gray-900">{{ $grupos[$grupo][0] }}</h3>
                            @if ($grupos[$grupo][1])
                                <span class="text-xs text-gray-500">{{ $grupos[$grupo][1] }}</span>
                            @endif
                        </div>
                    @endif

                    <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}" wire:key="oc-{{ $oc->id }}"
                       class="block bg-white rounded-lg border border-gray-200 border-l-4 {{ $franja[$alerta] ?? 'border-l-gray-200' }} shadow-sm hover:shadow-md transition-shadow">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-x-6 gap-y-3 items-center px-5 py-4">
                            {{-- Quién es: número, legajo, proveedor y sedes --}}
                            <div class="{{ $esServicio ? 'lg:col-span-4' : 'lg:col-span-3' }} min-w-0">
                                <div class="flex items-baseline gap-2">
                                    <span class="text-base font-semibold text-gray-900">{{ $oc->numero_oc ?? 'Sin número' }}</span>
                                    @if ($oc->legajo_electronico)
                                        <span class="text-xs text-gray-500">Legajo {{ $oc->legajo_electronico }}</span>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-700 truncate">{{ $proveedores[$oc->proveedor_id]->razonsocial ?? 'Sin proveedor' }}</div>
                                @if ($oc->proveedor_contacto_email)
                                    <div class="text-xs text-gray-500 truncate">{{ $oc->proveedor_contacto_email }}</div>
                                @endif
                                {{-- En materiales, si hay lugar de retiro se muestra el recorrido: de dónde sale → a qué sede va. --}}
                                @php $retiro = $esServicio ? null : $oc->lugar_retiro; @endphp
                                @if ($nombresSedes->isNotEmpty() || filled($retiro))
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        @if (filled($retiro))
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs border border-gray-200 text-gray-600" title="Lugar de retiro">{{ $retiro }}</span>
                                            @if ($nombresSedes->isNotEmpty())
                                                <span class="text-xs text-gray-400">→</span>
                                            @endif
                                        @endif
                                        @foreach ($nombresSedes as $nombreSede)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs bg-gray-100 text-gray-600">{{ $nombreSede }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @include('livewire.seguimientooc.ordenes-compra.index._tarjeta-'.($esServicio ? 'servicio' : 'material'))
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $ordenes->links() }}
            </div>
        @else
            <div class="bg-white rounded-lg border border-dashed border-gray-300 px-6 py-12 text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-2">No se encontraron órdenes de compra</h3>
                <p class="text-gray-500">
                    @if ($search || $hayFiltros || $estado === 'archivada')
                        No hay OC que coincidan con los filtros aplicados
                    @else
                        Todavía no hay {{ $nombreTipo }} activos cargados para tu área
                    @endif
                </p>
            </div>
        @endif
    </div>
</div>
