@php
    $fecha = fn ($f) => $f?->format('d/m/Y');
    $aCargoDeBaesa = $oc->entrega_a_cargo_de === 'baesa';
    $diasDeTraslado = $oc->diasDeTraslado();
    $traslado = \App\Models\SeguimientoOC\OrdenCompra::TRASLADOS_BAESA[$oc->traslado_baesa] ?? null;
    if ($oc->traslado_baesa === 'transportista' && filled($oc->transportista_nombre)) {
        $traslado .= ' · '.$oc->transportista_nombre;
    }
    $campo = 'w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500';
    $etiqueta = 'block text-sm font-medium text-gray-700 mb-1';
@endphp
<x-seguimientooc.tarjeta titulo="Entrega" :componente="$this->getId()" editable>
    <x-slot:insignia>
        @if ($oc->estado_seguimiento)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ \App\Models\SeguimientoOC\OrdenCompra::COLORES_ESTADO_SEGUIMIENTO[$oc->estado_seguimiento] ?? 'bg-gray-100 text-gray-600' }}">{{ \App\Models\SeguimientoOC\OrdenCompra::ESTADOS_SEGUIMIENTO[$oc->estado_seguimiento] ?? $oc->estado_seguimiento }}</span>
        @else
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border border-dashed border-gray-300 text-gray-400">Sin estado</span>
        @endif
    </x-slot:insignia>

    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-3">
        <x-seguimientooc.dato etiqueta="Fecha de entrega (según OC)" :valor="$fecha($oc->fecha_entrega)" />
        <x-seguimientooc.dato etiqueta="A cargo de" :valor="['proveedor' => 'Proveedor', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? null" />
        <x-seguimientooc.dato etiqueta="Lugar de retiro" :valor="$oc->lugar_retiro" />
        <x-seguimientooc.dato etiqueta="Peso y dimensiones" :valor="$oc->peso_dimensiones" />
    </dl>

    @if ($oc->horario_entrega || $oc->contacto_envio_telefono || $oc->contacto_envio_email)
        {{-- El contacto de quien efectivamente entrega/traslada: puede no ser el proveedor registrado. --}}
        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3">Contacto de envío y distribución</div>
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-3">
                <x-seguimientooc.dato etiqueta="Horario de entrega" :valor="$oc->horario_entrega" />
                <x-seguimientooc.dato etiqueta="Teléfono" :valor="$oc->contacto_envio_telefono" />
                <x-seguimientooc.dato etiqueta="Mail" :valor="$oc->contacto_envio_email" />
            </dl>
        </div>
    @endif

    @if ($aCargoDeBaesa)
        {{-- El tramo de BAESA: retira en el proveedor y entrega en la Central, que es el final del proceso. --}}
        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3">Traslado a cargo de BAESA</div>
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-3">
                <x-seguimientooc.dato etiqueta="Traslado" :valor="$traslado" />
                <x-seguimientooc.dato etiqueta="Fecha de retiro" :valor="$fecha($oc->fecha_retiro)" />
                <x-seguimientooc.dato etiqueta="Entrega en Central" :valor="$fecha($oc->fecha_entrega_central)" />
                <x-seguimientooc.dato etiqueta="Días de traslado" :valor="$diasDeTraslado === null ? null : $diasDeTraslado.($diasDeTraslado === 1 ? ' día' : ' días')" />
            </dl>

            @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Show\LineaDeTiempo::class, ['oc' => $oc], key('linea-de-tiempo-'.$oc->id))
        </div>
    @endif

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar entrega</x-slot>

            <x-slot name="content">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- En vivo: al pasar a BAESA aparecen el traslado y sus fechas sin cerrar el modal. --}}
                    <div class="sm:col-span-2">
                        <label for="entrega_a_cargo_de_modal" class="{{ $etiqueta }}">Entrega a cargo de</label>
                        <select id="entrega_a_cargo_de_modal" wire:model.live="entrega_a_cargo_de" class="{{ $campo }}">
                            <option value="">Sin definir</option>
                            <option value="proveedor">Proveedor</option>
                            <option value="baesa">BAESA</option>
                        </select>
                        @error('entrega_a_cargo_de') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <x-seguimientooc.campo-fecha modelo="fecha_entrega" label="Fecha de entrega (según OC)" />

                    <div>
                        <label for="estado_seguimiento" class="{{ $etiqueta }}">Estado de seguimiento</label>
                        <select id="estado_seguimiento" wire:model="estado_seguimiento" class="{{ $campo }}">
                            <option value="">Sin estado</option>
                            @foreach (\App\Models\SeguimientoOC\OrdenCompra::ESTADOS_SEGUIMIENTO as $clave => $nombre)
                                <option value="{{ $clave }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                        @error('estado_seguimiento') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="lugar_retiro" class="{{ $etiqueta }}">Lugar de retiro</label>
                        <input type="text" id="lugar_retiro" wire:model="lugar_retiro" maxlength="255" class="{{ $campo }}">
                        @error('lugar_retiro') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="peso_dimensiones" class="{{ $etiqueta }}">Peso y dimensiones</label>
                        <input type="text" id="peso_dimensiones" wire:model="peso_dimensiones" maxlength="255" class="{{ $campo }}">
                        @error('peso_dimensiones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2 pt-3 border-t border-gray-100 text-xs font-semibold uppercase tracking-wide text-gray-500">Contacto de envío y distribución</div>
                    <p class="sm:col-span-2 -mt-2 text-xs text-gray-500">Quien efectivamente entrega o traslada: puede no ser el proveedor.</p>

                    <div>
                        <label for="horario_entrega" class="{{ $etiqueta }}">Horario de entrega</label>
                        <input type="text" id="horario_entrega" wire:model="horario_entrega" maxlength="255" class="{{ $campo }}">
                        @error('horario_entrega') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="contacto_envio_telefono" class="{{ $etiqueta }}">Teléfono de contacto</label>
                        <input type="text" id="contacto_envio_telefono" wire:model="contacto_envio_telefono" maxlength="255" class="{{ $campo }}">
                        @error('contacto_envio_telefono') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="contacto_envio_email" class="{{ $etiqueta }}">Mail de contacto</label>
                        <input type="text" id="contacto_envio_email" wire:model="contacto_envio_email" maxlength="255" class="{{ $campo }}">
                        @error('contacto_envio_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($entrega_a_cargo_de === 'baesa')
                        <div class="sm:col-span-2 pt-3 border-t border-gray-100 text-xs font-semibold uppercase tracking-wide text-gray-500">Traslado a cargo de BAESA</div>

                        <div class="sm:col-span-2">
                            <label for="traslado_baesa" class="{{ $etiqueta }}">Traslado</label>
                            <select id="traslado_baesa" wire:model.live="traslado_baesa" class="{{ $campo }}">
                                <option value="">Sin definir</option>
                                @foreach (\App\Models\SeguimientoOC\OrdenCompra::TRASLADOS_BAESA as $clave => $nombre)
                                    <option value="{{ $clave }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                            @error('traslado_baesa') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($traslado_baesa === 'transportista')
                            <div class="sm:col-span-2">
                                <label for="transportista_nombre" class="{{ $etiqueta }}">Transportista</label>
                                <input type="text" id="transportista_nombre" wire:model="transportista_nombre" maxlength="255" class="{{ $campo }}">
                                @error('transportista_nombre') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <x-seguimientooc.campo-fecha modelo="fecha_retiro" label="Fecha de retiro" />
                        <x-seguimientooc.campo-fecha modelo="fecha_entrega_central" label="Fecha de entrega en Central" />
                    @endif
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
