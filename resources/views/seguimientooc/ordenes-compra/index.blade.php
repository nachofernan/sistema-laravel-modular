<x-app-layout>
    <x-page-header title="Seguimiento de Órdenes de Compra — {{ $tipo === 'material' ? 'Materiales' : 'Servicios' }}">
        <x-slot:actions>
            @can('SeguimientoOC/OC/Ver')
                @include('seguimientooc.ordenes-compra._modal-exportar', [
                    'ruta' => $tipo === 'material' ? 'seguimientooc.materiales.exportar' : 'seguimientooc.servicios.exportar',
                    'titulo' => $tipo === 'material' ? 'Exportar reporte de materiales' : 'Exportar reporte de servicios',
                    'boton' => 'Exportar reporte',
                    'fecha' => 'suscripción',
                ])
                @if ($tipo === 'material')
                    @include('seguimientooc.ordenes-compra._modal-exportar', [
                        'ruta' => 'seguimientooc.materiales.exportar-traslados',
                        'titulo' => 'Exportar reporte de traslados',
                        'boton' => 'Exportar traslados',
                        'fecha' => 'retiro (solo OC con entrega a cargo de BAESA)',
                        'anios' => $aniosTraslados,
                    ])
                @endif
            @endcan

            @can('SeguimientoOC/OC/Crear')
                <a href="{{ route('seguimientooc.ordenes-compra.create', ['tipo' => $tipo]) }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva OC
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="w-full mx-auto mt-4 mb-12">
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search::class, ['tipo' => $tipo])
    </div>
</x-app-layout>
