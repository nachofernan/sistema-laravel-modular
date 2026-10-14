@php
    $fecha = fn ($f) => $f?->format('d/m/Y');
    $esMaterial = $oc->tipo === 'material';
    $boton = 'px-3 py-1.5 text-sm rounded-md transition-colors';
@endphp
<x-app-layout>
    <x-page-header title="OC {{ $oc->numero_oc ?? 'sin número' }}">
        <x-slot:actions>
            @can('SeguimientoOC/OC/Editar')
                @if ($oc->estaArchivada())
                    <form method="POST" action="{{ route('seguimientooc.ordenes-compra.reactivar', $oc->id) }}"
                          onsubmit="return confirm('¿Reactivar esta OC? Vuelve al panel de activas y a generar alertas.')">
                        @csrf
                        <button type="submit" class="{{ $boton }} bg-white border border-green-300 text-green-700 hover:bg-green-50">Reactivar</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('seguimientooc.ordenes-compra.archivar', $oc->id) }}"
                          onsubmit="return confirm('¿Archivar esta OC? Sale del panel de activas y deja de generar alertas.')">
                        @csrf
                        <button type="submit" class="{{ $boton }} bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Archivar</button>
                    </form>
                @endif
            @endcan
            <a href="{{ $oc->rutaDelListado() }}" class="{{ $boton }} bg-gray-500 hover:bg-gray-600 text-white">
                Volver al Listado
            </a>
        </x-slot:actions>
    </x-page-header>

    {{--
        Dos columnas en pantalla ancha: a la izquierda la ficha, el PDF y el historial; a la derecha, al doble de ancho,
        lo operativo (cada tarjeta es un componente con su modal) y la charla.
    --}}
    <div class="w-full max-w-7xl mx-auto mt-4 mb-12 grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <div class="space-y-6">
        <!-- Datos generales (se editan en /edit) -->
        <x-seguimientooc.tarjeta titulo="Datos generales">
            <x-slot:insignia>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $esMaterial ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">{{ $oc->tipo ? ucfirst($oc->tipo) : 'Sin tipo' }}</span>
                @if ($oc->estaArchivada())
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-200 text-gray-700">Archivada</span>
                @endif
            </x-slot:insignia>
            <x-slot:acciones>
                @can('SeguimientoOC/OC/Editar')
                    <a href="{{ route('seguimientooc.ordenes-compra.edit', $oc->id) }}"
                       class="px-2.5 py-1 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">Editar</a>
                @endcan
            </x-slot:acciones>

            <dl class="grid grid-cols-2 gap-x-6 gap-y-3">
                {{-- Sin número, el slot tiene que quedar vacío para que el par muestre la raya. --}}
                @if ($oc->numero_oc)
                    <x-seguimientooc.dato etiqueta="Número de OC">{{ $oc->numero_oc }}@if (\App\Models\SeguimientoOC\OrdenCompra::numerosDuplicados(auth()->user(), [$oc->numero_oc])->isNotEmpty()) <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800" title="Hay otra OC con este mismo número">Duplicado</span>@endif</x-seguimientooc.dato>
                @else
                    <x-seguimientooc.dato etiqueta="Número de OC" />
                @endif
                <x-seguimientooc.dato etiqueta="Legajo electrónico" :valor="$oc->legajo_electronico" />
                <x-seguimientooc.dato etiqueta="Importe (USD)" :valor="$oc->importe !== null ? number_format($oc->importe, 0, ',', '.') : null" />
                {{-- El nombre lleva a la ficha del proveedor solo si el usuario puede entrar a ese módulo (y está activo). --}}
                @if ($oc->proveedor && Route::has('proveedores.proveedors.show') && auth()->user()->hasRole('Proveedores/Acceso') && auth()->user()->can('Proveedores/Proveedores/Ver'))
                    <x-seguimientooc.dato etiqueta="Proveedor" class="col-span-2"><a href="{{ route('proveedores.proveedors.show', $oc->proveedor) }}" target="_blank" class="text-blue-600 hover:text-blue-800">{{ $oc->proveedor->razonsocial }}</a></x-seguimientooc.dato>
                @else
                    <x-seguimientooc.dato etiqueta="Proveedor" :valor="$oc->proveedor?->razonsocial" class="col-span-2" />
                @endif
                <x-seguimientooc.dato etiqueta="Contacto del proveedor" class="col-span-2">@if ($oc->proveedor_contacto_email)<a href="mailto:{{ $oc->proveedor_contacto_email }}" class="text-blue-600 hover:text-blue-800 break-all">{{ $oc->proveedor_contacto_email }}</a>@endif</x-seguimientooc.dato>
                <x-seguimientooc.dato etiqueta="OC suscripta" :valor="$fecha($oc->fecha_oc_suscripta)" />
                {{-- En materiales quién entrega se ve (y se cambia) en la tarjeta Entrega, que se actualiza sola. --}}
                @unless ($esMaterial)
                    <x-seguimientooc.dato etiqueta="Entrega a cargo de" :valor="['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? null" />
                @endunless
                <x-seguimientooc.dato etiqueta="Sedes" class="col-span-2">@if ($sedes->isNotEmpty())<span class="flex flex-wrap gap-1 mt-0.5">@foreach ($sedes as $sede)<span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-normal bg-gray-100 text-gray-600">{{ $sede->nombre }}</span>@endforeach</span>@endif</x-seguimientooc.dato>
                <x-seguimientooc.dato etiqueta="Observaciones" class="col-span-2">@if (filled($oc->observaciones))<span class="font-normal whitespace-pre-line">{{ $oc->observaciones }}</span>@endif</x-seguimientooc.dato>
            </dl>

            <p class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-500">
                {{ $oc->area?->nombre ?? 'Sin área' }} · cargada por {{ $oc->creador?->name ?? '—' }} el {{ $fecha($oc->created_at) }}
            </p>
        </x-seguimientooc.tarjeta>

        <!-- Archivo: el PDF de la OC -->
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Archivo::class, ['oc' => $oc])

        <!-- Historial de cambios -->
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Historial::class, ['oc' => $oc])
        </div>

        <!-- Lo operativo y, abajo, la charla (los mensajes son fijos, no se editan) -->
        <div class="space-y-6 lg:col-span-2">
            @unless ($esMaterial)
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas::class, ['oc' => $oc])
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Fechas::class, ['oc' => $oc])
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                    @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaAdjudicacion::class, ['oc' => $oc])
                    @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaReparo::class, ['oc' => $oc])
                </div>
            @endunless

            @if ($esMaterial)
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Entrega::class, ['oc' => $oc])
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\AnticipoFinanciero::class, ['oc' => $oc])
            @endif

            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Mensajes::class, ['oc' => $oc])
        </div>
    </div>
</x-app-layout>
