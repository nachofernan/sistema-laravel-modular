{{-- Campos de la ficha principal. Lo usan create y edit; $oc es null en el alta. --}}
@php
    $sedesElegidas = old('sedes', $oc ? $oc->ordenCompraSedes->pluck('sede_id')->all() : []);
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <label for="numero_oc" class="block text-sm font-medium text-gray-700 mb-2">Número de OC</label>
        <input type="text" name="numero_oc" id="numero_oc" value="{{ old('numero_oc', $oc?->numero_oc) }}" maxlength="50"
               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('numero_oc') border-red-500 @enderror">
        @error('numero_oc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tipo" class="block text-sm font-medium text-gray-700 mb-2">Tipo *</label>
        <select name="tipo" id="tipo" required
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('tipo') border-red-500 @enderror">
            <option value="">Elegí un tipo</option>
            <option value="servicio" @selected(old('tipo', $oc?->tipo) === 'servicio')>Servicio</option>
            <option value="material" @selected(old('tipo', $oc?->tipo) === 'material')>Material</option>
        </select>
        @error('tipo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="proveedor_id" class="block text-sm font-medium text-gray-700 mb-2">Proveedor</label>
        <select name="proveedor_id" id="proveedor_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('proveedor_id') border-red-500 @enderror">
            <option value="">Sin definir</option>
            @foreach ($proveedores as $proveedor)
                <option value="{{ $proveedor->id }}" @selected((string) old('proveedor_id', $oc?->proveedor_id) === (string) $proveedor->id)>{{ $proveedor->razonsocial }}</option>
            @endforeach
        </select>
        @error('proveedor_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="proveedor_contacto_email" class="block text-sm font-medium text-gray-700 mb-2">Mail de contacto del proveedor</label>
        <input type="email" name="proveedor_contacto_email" id="proveedor_contacto_email" value="{{ old('proveedor_contacto_email', $oc?->proveedor_contacto_email) }}" maxlength="255"
               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('proveedor_contacto_email') border-red-500 @enderror">
        <p class="mt-1 text-xs text-gray-500">Puede ser un contacto distinto del registrado en Proveedores.</p>
        @error('proveedor_contacto_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="legajo_electronico" class="block text-sm font-medium text-gray-700 mb-2">Número de legajo electrónico</label>
        <input type="text" name="legajo_electronico" id="legajo_electronico" value="{{ old('legajo_electronico', $oc?->legajo_electronico) }}" maxlength="50"
               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('legajo_electronico') border-red-500 @enderror">
        @error('legajo_electronico') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="entrega_a_cargo_de" class="block text-sm font-medium text-gray-700 mb-2">Entrega a cargo de</label>
        <select name="entrega_a_cargo_de" id="entrega_a_cargo_de"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('entrega_a_cargo_de') border-red-500 @enderror">
            <option value="">Sin definir</option>
            <option value="proveedor" @selected(old('entrega_a_cargo_de', $oc?->entrega_a_cargo_de) === 'proveedor')>Proveedor</option>
            <option value="baesa" @selected(old('entrega_a_cargo_de', $oc?->entrega_a_cargo_de) === 'baesa')>BAESA</option>
        </select>
        @error('entrega_a_cargo_de') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="fecha_oc_suscripta" class="block text-sm font-medium text-gray-700 mb-2">Fecha en que envían la OC suscripta</label>
        <input type="date" name="fecha_oc_suscripta" id="fecha_oc_suscripta" value="{{ old('fecha_oc_suscripta', $oc?->fecha_oc_suscripta?->format('Y-m-d')) }}"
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
                           @checked(in_array($sede->id, $sedesElegidas))>
                    {{ $sede->nombre }}
                </label>
            @endforeach
        </div>
        @error('sedes.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="observaciones" class="block text-sm font-medium text-gray-700 mb-2">Observaciones</label>
        <textarea name="observaciones" id="observaciones" rows="3" maxlength="2000"
                  placeholder="Una descripción de qué se trata esta OC"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('observaciones') border-red-500 @enderror">{{ old('observaciones', $oc?->observaciones) }}</textarea>
        @error('observaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
