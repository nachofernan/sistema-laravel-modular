<div>
    {{-- Lo que viaja con el formulario --}}
    <input type="hidden" name="proveedor_id" value="{{ $proveedorId }}">

    @if ($elegido)
        <div class="flex items-center justify-between gap-3 rounded-md border border-blue-200 bg-blue-50 px-3 py-2">
            <div class="min-w-0">
                <div class="text-sm font-medium text-gray-900 truncate">{{ $elegido->razonsocial }}</div>
                <div class="text-xs text-gray-500 truncate">
                    {{ collect([$elegido->fantasia, $elegido->cuit ? 'CUIT '.$elegido->cuit : null])->filter()->implode(' · ') ?: 'Sin CUIT cargado' }}
                </div>
            </div>
            <button type="button" wire:click="quitar"
                    class="shrink-0 px-2.5 py-1 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">Cambiar</button>
        </div>
    @else
        {{-- Enter no tiene que enviar el formulario de la OC mientras se busca. --}}
        <div class="relative" x-data x-on:keydown.enter.prevent>
            <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
            </svg>
            <input type="text" id="buscar_proveedor" wire:model.live.debounce.300ms="buscar" autocomplete="off"
                   placeholder="Buscar por razón social, nombre de fantasía o CUIT..."
                   class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

            @if (mb_strlen(trim($buscar)) >= 2)
                <div class="absolute z-10 mt-1 w-full max-h-72 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg">
                    @forelse ($resultados as $proveedor)
                        <button type="button" wire:click="elegir({{ $proveedor->id }})" wire:key="proveedor-{{ $proveedor->id }}"
                                class="block w-full px-3 py-2 text-left hover:bg-blue-50 border-b border-gray-100 last:border-b-0">
                            <div class="text-sm font-medium text-gray-900 truncate">{{ $proveedor->razonsocial }}</div>
                            <div class="text-xs text-gray-500 truncate">
                                {{ collect([$proveedor->fantasia, $proveedor->cuit ? 'CUIT '.$proveedor->cuit : null])->filter()->implode(' · ') }}
                            </div>
                        </button>
                    @empty
                        <p class="px-3 py-3 text-sm text-gray-500">Ningún proveedor coincide con «{{ $buscar }}».</p>
                    @endforelse
                </div>
            @endif
        </div>
        <p class="mt-1 text-xs text-gray-500">Escribí al menos dos letras. Si todavía no está definido, dejalo vacío.</p>

        @if ($anterior)
            {{-- El que estaba antes de tocar «Cambiar»: para no perder de vista cuál era. --}}
            <div class="mt-2 flex items-center justify-between gap-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
                <div class="min-w-0 text-sm text-amber-900">
                    <div class="truncate">Antes estaba: <span class="font-semibold">{{ $anterior->razonsocial }}</span></div>
                    <div class="text-xs text-amber-800">Si guardás sin elegir otro, la OC queda sin proveedor.</div>
                </div>
                <button type="button" wire:click="elegir({{ $anterior->id }})"
                        class="shrink-0 px-2.5 py-1 text-xs font-medium text-amber-900 bg-white border border-amber-300 rounded-md hover:bg-amber-100 transition-colors">Volver a elegirlo</button>
            </div>
        @endif
    @endif
</div>
