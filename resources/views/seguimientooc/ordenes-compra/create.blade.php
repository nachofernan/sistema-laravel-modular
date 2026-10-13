@php
    // Se vuelve al listado desde el que se entró (el de servicios si no se sabe).
    $listado = route($tipoInicial === 'material' ? 'seguimientooc.materiales.index' : 'seguimientooc.servicios.index');
@endphp
<x-app-layout>
    <x-page-header title="Cargar Orden de Compra">
        <x-slot:actions>
            <a href="{{ $listado }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-3xl mx-auto mt-4 mb-12">
        <form action="{{ route('seguimientooc.ordenes-compra.store') }}" method="POST">
            @csrf

            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900">Datos básicos</h2>
                    <p class="text-sm text-gray-500">Solo el tipo es obligatorio. Las fechas, los OK de las áreas y las pólizas se completan después, desde el detalle de la OC.</p>
                </div>

                <div class="p-6">
                    @include('seguimientooc.ordenes-compra._formulario', ['oc' => null])
                </div>

                <div class="flex items-center justify-end gap-3 px-6 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg">
                    <a href="{{ $listado }}"
                       class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                        Cancelar
                    </a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors">
                        Guardar OC
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
