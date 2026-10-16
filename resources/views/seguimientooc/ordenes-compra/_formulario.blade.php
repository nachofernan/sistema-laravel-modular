{{-- Campos de la ficha principal. Lo usan create y edit; $oc es null en el alta (ahí $tipoInicial trae el tipo del listado de origen). --}}
@php
    $sedesElegidas = old('sedes', $oc ? $oc->ordenCompraSedes->pluck('sede_id')->all() : []);
    $tipoElegido = old('tipo', $oc?->tipo ?? ($tipoInicial ?? null));
    $proveedorElegido = old('proveedor_id', $oc?->proveedor_id);
    $importeCrudo = old('importe', $oc?->importe);
    $importeFormateado = $importeCrudo !== null && $importeCrudo !== '' ? number_format((float) $importeCrudo, 2, ',', '.') : '';

    $etiqueta = 'block text-sm font-medium text-gray-700 mb-1';
    $campo = 'w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500';
    $seccion = 'text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3';
    $tipos = [
        'servicio' => ['Servicio', 'Trabajo en planta: lleva fechas de obra, OK de las áreas y pólizas.'],
        'material' => ['Material', 'Compra de materiales: lleva la entrega, su estado y el anticipo financiero.'],
    ];
@endphp
<div class="space-y-8">
    {{-- Qué OC es --}}
    <section>
        <h3 class="{{ $seccion }}">Identificación</h3>

        <span class="{{ $etiqueta }}">Tipo *</span>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($tipos as $valor => [$nombre, $detalle])
                <label class="cursor-pointer">
                    <input type="radio" name="tipo" value="{{ $valor }}" required class="peer sr-only" @checked($tipoElegido === $valor)>
                    <div class="h-full rounded-md border border-gray-300 px-4 py-3 transition-colors hover:bg-gray-50 peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:ring-1 peer-checked:ring-blue-600 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500">
                        <div class="text-sm font-semibold text-gray-900">{{ $nombre }}</div>
                        <div class="text-xs text-gray-500">{{ $detalle }}</div>
                    </div>
                </label>
            @endforeach
        </div>
        @error('tipo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 mt-4">
            <div>
                <label for="numero_oc" class="{{ $etiqueta }}">Número de OC</label>
                <input type="text" name="numero_oc" id="numero_oc" value="{{ old('numero_oc', $oc?->numero_oc) }}" maxlength="50"
                       class="{{ $campo }} @error('numero_oc') border-red-500 @enderror">
                @error('numero_oc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="legajo_electronico" class="{{ $etiqueta }}">Número de legajo electrónico</label>
                <input type="text" name="legajo_electronico" id="legajo_electronico" value="{{ old('legajo_electronico', $oc?->legajo_electronico) }}" maxlength="50"
                       class="{{ $campo }} @error('legajo_electronico') border-red-500 @enderror">
                @error('legajo_electronico') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div x-data="{
                    valor: {{ Js::from($importeFormateado) }},
                    bruto: {{ Js::from($importeCrudo) }},
                    onBlur() {
                        let limpio = this.valor.replace(/[^0-9.,]/g, '');
                        if (limpio === '') { this.bruto = ''; this.valor = ''; return; }

                        // El último separador con hasta dos dígitos después es la coma decimal; el resto son de miles.
                        let partes = limpio.match(/^(.*)[.,](\d{0,2})$/);
                        let entero = (partes ? partes[1] : limpio).replace(/[.,]/g, '').replace(/^0+(?=\d)/, '') || '0';
                        let decimales = partes ? partes[2] : '';

                        this.bruto = entero + (decimales !== '' ? '.' + decimales : '');
                        this.valor = Number(this.bruto).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    },
                 }">
                <label for="importe_visible" class="{{ $etiqueta }}">Importe</label>
                <input type="text" id="importe_visible" inputmode="decimal" x-model="valor" @blur="onBlur()"
                       class="{{ $campo }} @error('importe') border-red-500 @enderror">
                <input type="hidden" name="importe" :value="bruto">
                @error('importe') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="moneda" class="{{ $etiqueta }}">Moneda</label>
                <select name="moneda" id="moneda" class="{{ $campo }} @error('moneda') border-red-500 @enderror">
                    <option value="">Sin definir</option>
                    @foreach (\App\Models\SeguimientoOC\OrdenCompra::MONEDAS as $valor => $nombre)
                        <option value="{{ $valor }}" @selected(old('moneda', $oc?->moneda) === $valor)>{{ $nombre }}</option>
                    @endforeach
                </select>
                @error('moneda') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- Con quién --}}
    <section class="pt-6 border-t border-gray-100">
        <h3 class="{{ $seccion }}">Proveedor</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
            <div class="md:col-span-2">
                <label for="buscar_proveedor" class="{{ $etiqueta }}">Proveedor</label>
                @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Formulario\BuscadorProveedor::class, ['proveedorId' => is_numeric($proveedorElegido) ? (int) $proveedorElegido : null])
                @error('proveedor_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="proveedor_contacto_email" class="{{ $etiqueta }}">Mail de contacto del proveedor</label>
                <input type="email" name="proveedor_contacto_email" id="proveedor_contacto_email" value="{{ old('proveedor_contacto_email', $oc?->proveedor_contacto_email) }}" maxlength="255"
                       class="{{ $campo }} @error('proveedor_contacto_email') border-red-500 @enderror">
                <p class="mt-1 text-xs text-gray-500">Puede ser un contacto distinto del registrado en Proveedores.</p>
                @error('proveedor_contacto_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- Dónde y cómo --}}
    <section class="pt-6 border-t border-gray-100">
        <h3 class="{{ $seccion }}">Entrega</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
            <div>
                <label for="entrega_a_cargo_de" class="{{ $etiqueta }}">Entrega a cargo de</label>
                <select name="entrega_a_cargo_de" id="entrega_a_cargo_de"
                        class="{{ $campo }} @error('entrega_a_cargo_de') border-red-500 @enderror">
                    <option value="">Sin definir</option>
                    <option value="proveedor" @selected(old('entrega_a_cargo_de', $oc?->entrega_a_cargo_de) === 'proveedor')>Proveedor</option>
                    <option value="baesa" @selected(old('entrega_a_cargo_de', $oc?->entrega_a_cargo_de) === 'baesa')>BAESA</option>
                </select>
                @error('entrega_a_cargo_de') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fecha_oc_suscripta" class="{{ $etiqueta }}">Fecha en que envían la OC suscripta</label>
                <input type="date" name="fecha_oc_suscripta" id="fecha_oc_suscripta" value="{{ old('fecha_oc_suscripta', $oc?->fecha_oc_suscripta?->format('Y-m-d')) }}"
                       class="{{ $campo }} @error('fecha_oc_suscripta') border-red-500 @enderror">
                @error('fecha_oc_suscripta') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <span class="{{ $etiqueta }}">Sedes</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($sedes as $sede)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="sedes[]" value="{{ $sede->id }}" class="peer sr-only" @checked(in_array($sede->id, $sedesElegidas))>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full border border-gray-300 text-sm text-gray-700 transition-colors hover:bg-gray-50 peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500">{{ $sede->nombre }}</span>
                        </label>
                    @endforeach
                </div>
                @error('sedes.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="pt-6 border-t border-gray-100">
        <h3 class="{{ $seccion }}">Observaciones</h3>

        <label for="observaciones" class="sr-only">Observaciones</label>
        <textarea name="observaciones" id="observaciones" rows="3" maxlength="2000"
                  placeholder="Una descripción de qué se trata esta OC"
                  class="{{ $campo }} @error('observaciones') border-red-500 @enderror">{{ old('observaciones', $oc?->observaciones) }}</textarea>
        @error('observaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </section>
</div>
