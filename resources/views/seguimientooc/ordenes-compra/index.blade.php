<x-app-layout>
    <x-page-header title="Seguimiento de Órdenes de Compra" />

    <div class="w-full mb-12 xl:mb-0 mx-auto">
        <div class="relative flex flex-col min-w-0 break-words w-full mb-6">
            <div class="block w-full overflow-x-auto">
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search::class)
            </div>
        </div>
    </div>
</x-app-layout>
