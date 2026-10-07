<x-app-layout>
    <x-page-header title="Cargar Orden de Compra">
        <x-slot:actions>
            <a href="{{ route('seguimientooc.ordenes-compra.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto">
        <form action="{{ route('seguimientooc.ordenes-compra.store') }}" method="POST">
            @csrf

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-1">Datos básicos</h2>
                <p class="text-sm text-gray-500 mb-6">Ningún dato es obligatorio. El resto de la información se completa después, desde el detalle de la OC.</p>

                @include('seguimientooc.ordenes-compra._formulario', ['oc' => null])

                <div class="flex justify-end mt-8">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-md transition-colors">
                        Guardar OC
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
