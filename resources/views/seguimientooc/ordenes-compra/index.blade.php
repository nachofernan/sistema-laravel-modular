<x-app-layout>
    <x-page-header title="Seguimiento de Órdenes de Compra">
        <x-slot:actions>
            @can('SeguimientoOC/OC/Crear')
                <a href="{{ route('seguimientooc.ordenes-compra.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva OC
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="w-full mb-12 xl:mb-0 mx-auto">
        <div class="relative flex flex-col min-w-0 break-words w-full mb-6">
            <div class="block w-full overflow-x-auto">
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search::class)
            </div>
        </div>
    </div>
</x-app-layout>
