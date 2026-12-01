@php
    // Abreviatura de cada área para los chips; el nombre completo viene del modelo.
    $abreviaturas = ['rrhh' => 'RRHH', 'seh' => 'SeH', 'ma' => 'MA', 'tesoreria' => 'Tes', 'legales' => 'Leg'];
    $colorPendiente = ['rojo' => 'bg-red-100 text-red-800', 'amarillo' => 'bg-yellow-100 text-yellow-800'];
    $franja = ['rojo' => 'border-l-red-600','amarillo' => 'border-l-yellow-400'];
    $colorCuando = ['rojo' => 'text-red-600', 'amarillo' => 'text-yellow-600'];
    $nombreTipo = $esServicio ? 'servicios' : 'materiales';

    // Qué significa cada nivel de alerta, para los contadores del resumen.
    // En servicios la alerta es el inicio de obra contra los OK; en materiales, la fecha de entrega.
    $detalleAlerta = $esServicio
        ? [
            'rojo' => 'Empiezan en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ROJO_DIAS.' días o menos (o ya empezaron) y les falta algún OK',
            'amarillo' => 'Empiezan en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_AMARILLO_DIAS.' días o menos y les falta algún OK',
            'sin-alerta' => 'Tienen todos los OK, todavía falta para el inicio o no tienen fecha',
        ]
        : [
            'rojo' => 'La entrega vence en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS.' días o menos (o ya venció)',
            'amarillo' => 'La entrega vence en '.\App\Models\SeguimientoOC\OrdenCompra::ALERTA_ENTREGA_AMARILLO_DIAS.' días o menos',
            'sin-alerta' => 'Todavía falta para la entrega, no tienen fecha o se dieron de baja',
        ];
    $grupoAnterior = null;

    // Las columnas de la tarjeta (span en la grilla de 12). Los rótulos van una sola vez arriba de la lista.
    // La última de servicios no lleva rótulo: tiene las dos pólizas, cada una con el suyo.
    $columnas = $esServicio
        ? ['OC / Proveedor' => 3, 'Obra / servicio' => 3, 'OK de las áreas' => 4, '' => 2]
        : ['OC / Proveedor' => 3, 'Entrega' => 2, 'Estado' => 3, 'Logística' => 3, 'Anticipo' => 1];
    $span = [1 => 'lg:col-span-1', 2 => 'lg:col-span-2', 3 => 'lg:col-span-3', 4 => 'lg:col-span-4', 5 => 'lg:col-span-5'];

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
                ['en rojo', 'En rojo', $resumen['rojo'], 'bg-red-600', 'text-red-600', $detalleAlerta['rojo']],
                ['en amarillo', 'En amarillo', $resumen['amarillo'], 'bg-yellow-400', 'text-yellow-600', $detalleAlerta['amarillo']],
                ['sin alerta', 'Sin alerta', max(0, $total - $resumen['rojo'] - $resumen['amarillo']), 'bg-gray-300', 'text-gray-700', $detalleAlerta['sin-alerta']],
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
            {{-- Los rótulos van una sola vez arriba, alineados con la grilla de las tarjetas (en mobile cada dato lleva el suyo). --}}
            <div class="hidden lg:grid lg:grid-cols-12 gap-x-6 px-5 pb-1 border-l-4 border-transparent text-xs font-medium uppercase tracking-wide text-gray-500">
                @foreach ($columnas as $rotulo => $ancho)
                    <div class="{{ $span[$ancho] }}">{{ $rotulo }}</div>
                @endforeach
            </div>
            <div class="space-y-2">
                @foreach ($ordenes as $oc)
                    @php
                        $alerta = $oc->alerta();
                        $grupo = $alerta ?? 'sin-alerta';
                        $nombresSedes = $oc->ordenCompraSedes->map(fn ($p) => $sedes[$p->sede_id]->nombre ?? null)->filter();
                    @endphp

                    @if ($resumen && $porUrgencia && $grupo !== $grupoAnterior)
                        {{-- Los grupos de urgencia (el listado ya viene ordenado así) no llevan título: la franja de color los distingue, alcanza con separarlos. --}}
                        @if ($grupoAnterior !== null)
                            <div class="pt-4" aria-hidden="true"></div>
                        @endif
                        @php $grupoAnterior = $grupo; @endphp
                    @endif

                    <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}" wire:key="oc-{{ $oc->id }}"
                       class="block bg-white rounded-lg border border-gray-200 border-l-4 {{ $franja[$alerta] ?? 'border-l-gray-200' }} shadow-sm hover:shadow-md transition-shadow">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-x-6 gap-y-3 items-start px-5 py-3">
                            {{-- Quién es: número, legajo, proveedor y contacto. En servicios, también las sedes (en materiales van en Logística). --}}
                            <div class="{{ $span[$columnas['OC / Proveedor']] }} min-w-0">
                                <div class="flex items-baseline gap-2">
                                    <span class="text-base font-semibold text-gray-900">{{ $oc->numero_oc ?? 'Sin número' }}</span>
                                    @if ($oc->numero_oc && $duplicados->contains($oc->numero_oc))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800" title="Hay otra OC con este mismo número">Duplicado</span>
                                    @endif
                                    @if ($oc->legajo_electronico)
                                        <span class="text-xs text-gray-500">Legajo {{ $oc->legajo_electronico }}</span>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-700 truncate">{{ $proveedores[$oc->proveedor_id]->razonsocial ?? 'Sin proveedor' }}</div>
                                @if ($oc->proveedor_contacto_email)
                                    <div class="text-xs text-gray-500 truncate">{{ $oc->proveedor_contacto_email }}</div>
                                @endif
                                @if ($esServicio && $nombresSedes->isNotEmpty())
                                    <div class="mt-0.5 text-xs text-gray-500 truncate" title="Sede">{{ $nombresSedes->join(', ') }}</div>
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
