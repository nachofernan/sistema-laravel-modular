<x-app-layout>
    <x-page-header title="Editar OC {{ $oc->numero_oc ?? 'sin número' }}">
        <x-slot:actions>
            <a href="{{ route('seguimientooc.ordenes-compra.show', $oc->id) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Detalle
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto">
        <form action="{{ route('seguimientooc.ordenes-compra.update', $oc->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-1">Datos principales</h2>
                <p class="text-sm text-gray-500 mb-6">Las fechas, los OK de las áreas y las pólizas se editan desde cada tarjeta del detalle.</p>

                @include('seguimientooc.ordenes-compra._formulario', ['oc' => $oc])

                <div class="flex justify-end mt-8">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-md transition-colors">
                        Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
