@props(['cerrar' => 'open', 'accion' => 'guardar', 'texto' => 'Guardar'])

{{-- Pie común de los modales del detalle: Cancelar (cierra la propiedad $cerrar) y el botón que llama a $accion. --}}
<div class="flex justify-between items-center w-full">
    <button type="button" wire:click="$set('{{ $cerrar }}', false)"
            class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 transition-colors">
        Cancelar
    </button>
    <button type="button" wire:click="{{ $accion }}" wire:loading.attr="disabled" wire:target="{{ $accion }}"
            class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 transition-colors disabled:opacity-50">
        {{ $texto }}
    </button>
</div>
