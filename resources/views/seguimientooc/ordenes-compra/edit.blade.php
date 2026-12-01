<x-app-layout>
    <x-page-header title="Editar OC {{ $oc->numero_oc ?? 'sin número' }}">
        <x-slot:actions>
            <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Detalle
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-3xl mx-auto mt-4 mb-12">
        <form action="{{ route('seguimientooc.ordenes-compra.update', $oc->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900">Datos principales</h2>
                    <p class="text-sm text-gray-500">Las fechas, los OK de las áreas y las pólizas se editan desde cada tarjeta del detalle.</p>
                </div>

                <div class="p-6">
                    @include('seguimientooc.ordenes-compra._formulario', ['oc' => $oc])
                </div>

                <div class="flex items-center justify-end gap-3 px-6 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg">
                    <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}"
                       class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                        Cancelar
                    </a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors">
                        Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
