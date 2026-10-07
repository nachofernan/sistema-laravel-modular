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
                <p class="text-sm text-gray-500 mb-6">Ningún dato es obligatorio. El resto de la información se completa después, al editar la OC.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="numero_oc" class="block text-sm font-medium text-gray-700 mb-2">Número de OC</label>
                        <input type="text" name="numero_oc" id="numero_oc" value="{{ old('numero_oc') }}" maxlength="50"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('numero_oc') border-red-500 @enderror">
                        @error('numero_oc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tipo" class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                        <select name="tipo" id="tipo"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('tipo') border-red-500 @enderror">
                            <option value="">Sin definir</option>
                            <option value="servicio" @selected(old('tipo') === 'servicio')>Servicio</option>
                            <option value="material" @selected(old('tipo') === 'material')>Material</option>
                        </select>
                        @error('tipo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="proveedor_id" class="block text-sm font-medium text-gray-700 mb-2">Proveedor</label>
                        <select name="proveedor_id" id="proveedor_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('proveedor_id') border-red-500 @enderror">
                            <option value="">Sin definir</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" @selected((string) old('proveedor_id') === (string) $proveedor->id)>{{ $proveedor->razonsocial }}</option>
                            @endforeach
                        </select>
                        @error('proveedor_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="entrega_a_cargo_de" class="block text-sm font-medium text-gray-700 mb-2">Entrega a cargo de</label>
                        <select name="entrega_a_cargo_de" id="entrega_a_cargo_de"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('entrega_a_cargo_de') border-red-500 @enderror">
                            <option value="">Sin definir</option>
                            <option value="proveedor" @selected(old('entrega_a_cargo_de') === 'proveedor')>Proveedor</option>
                            <option value="baesa" @selected(old('entrega_a_cargo_de') === 'baesa')>BAESA</option>
                        </select>
                        @error('entrega_a_cargo_de') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fecha_oc_suscripta" class="block text-sm font-medium text-gray-700 mb-2">Fecha en que envían la OC suscripta</label>
                        <input type="date" name="fecha_oc_suscripta" id="fecha_oc_suscripta" value="{{ old('fecha_oc_suscripta') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('fecha_oc_suscripta') border-red-500 @enderror">
                        @error('fecha_oc_suscripta') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <span class="block text-sm font-medium text-gray-700 mb-2">Sedes</span>
                        <div class="flex flex-wrap gap-x-6 gap-y-2">
                            @foreach ($sedes as $sede)
                                <label class="inline-flex items-center text-sm text-gray-700">
                                    <input type="checkbox" name="sedes[]" value="{{ $sede->id }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2"
                                           @checked(in_array($sede->id, old('sedes', [])))>
                                    {{ $sede->nombre }}
                                </label>
                            @endforeach
                        </div>
                        @error('sedes.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end mt-8">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-md transition-colors">
                        Guardar OC
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
