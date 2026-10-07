@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $esMaterial = $oc->tipo === 'material';
@endphp
<x-app-layout>
    <x-page-header title="OC {{ $oc->numero_oc ?? 'sin número' }}">
        <x-slot:actions>
            <a href="{{ route('seguimientooc.ordenes-compra.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-5xl mx-auto space-y-6">

        <!-- Datos generales (se editan en /edit) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900">
                    Datos generales
                    @if ($oc->estaArchivada())
                        <span class="ml-2 align-middle inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-700">Archivada</span>
                    @endif
                </h2>
                @can('SeguimientoOC/OC/Editar')
                    <div class="flex items-center gap-4">
                        <a href="{{ route('seguimientooc.ordenes-compra.edit', $oc->id) }}" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</a>
                        @if ($oc->estaArchivada())
                            <form method="POST" action="{{ route('seguimientooc.ordenes-compra.reactivar', $oc->id) }}">
                                @csrf
                                <button type="submit" class="text-sm text-green-700 hover:text-green-900 transition-colors">Reactivar</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('seguimientooc.ordenes-compra.archivar', $oc->id) }}">
                                @csrf
                                <button type="submit" class="text-sm text-gray-600 hover:text-gray-900 transition-colors">Archivar</button>
                            </form>
                        @endif
                    </div>
                @endcan
            </div>
            <dl class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-4 text-sm">
                <div><dt class="text-gray-500">Número de OC</dt><dd class="font-medium text-gray-900">{{ $oc->numero_oc ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Tipo</dt><dd class="font-medium text-gray-900">{{ $oc->tipo ? ucfirst($oc->tipo) : '—' }}</dd></div>
                <div><dt class="text-gray-500">Entrega a cargo de</dt><dd class="font-medium text-gray-900">{{ ['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? '—' }}</dd></div>
                <div class="md:col-span-2"><dt class="text-gray-500">Proveedor</dt><dd class="font-medium text-gray-900">{{ $oc->proveedor?->razonsocial ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Contacto del proveedor</dt><dd class="font-medium text-gray-900">
                    @if ($oc->proveedor_contacto_email)
                        <a href="mailto:{{ $oc->proveedor_contacto_email }}" class="text-blue-600 hover:text-blue-800">{{ $oc->proveedor_contacto_email }}</a>
                    @else
                        —
                    @endif
                </dd></div>
                <div><dt class="text-gray-500">Legajo electrónico</dt><dd class="font-medium text-gray-900">{{ $oc->legajo_electronico ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">OC suscripta</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_oc_suscripta) }}</dd></div>
                <div><dt class="text-gray-500">Sedes</dt><dd class="font-medium text-gray-900">{{ $sedes->pluck('nombre')->implode(', ') ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Área</dt><dd class="font-medium text-gray-900">{{ $oc->area?->nombre ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Cargada por</dt><dd class="font-medium text-gray-900">{{ $oc->creador?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Fecha de carga</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->created_at) }}</dd></div>
                <div class="md:col-span-3"><dt class="text-gray-500">Observaciones</dt><dd class="text-gray-900 whitespace-pre-line">{{ $oc->observaciones ?? '—' }}</dd></div>
            </dl>
        </div>

        <!-- Archivo: el PDF de la OC -->
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Archivo::class, ['oc' => $oc])

        {{-- Cada tarjeta es un componente con su propio modal de edición. --}}
        @unless ($esMaterial)
            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Fechas::class, ['oc' => $oc])
            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas::class, ['oc' => $oc])
            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaAdjudicacion::class, ['oc' => $oc])
            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaReparo::class, ['oc' => $oc])
        @endunless

        @if ($esMaterial || $oc->poliza_anticipo !== null)
            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaAnticipo::class, ['oc' => $oc])
        @endif

        <!-- Mensajes: la charla sobre la OC (fijos, no se editan) -->
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Mensajes::class, ['oc' => $oc])

        <!-- Historial de cambios -->
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\Historial::class, ['oc' => $oc])
    </div>
</x-app-layout>
