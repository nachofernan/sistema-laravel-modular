<x-seguimientooc.tarjeta titulo="Archivo de la OC" :componente="$this->getId()">
    @if ($archivo)
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-red-100 text-xs font-bold text-red-700">PDF</span>
            <div class="min-w-0 flex-1 text-sm">
                <a href="{{ route('seguimientooc.ordenes-compra.archivo', $oc->id) }}" target="_blank"
                   class="block truncate font-medium text-blue-600 hover:text-blue-800 transition-colors" title="{{ $archivo->file_name }}">{{ $archivo->file_name }}</a>
                <div class="text-xs text-gray-500">{{ $archivo->human_readable_size }} · subido el {{ $archivo->created_at->format('d/m/Y') }}</div>
            </div>
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="quitar" wire:confirm="¿Quitar el PDF de esta OC?"
                        class="text-xs text-red-600 hover:text-red-800 transition-colors">Quitar</button>
            @endcan
        </div>
    @else
        <p class="text-sm text-gray-400">Todavía no hay un PDF cargado.</p>
    @endif

    @can('SeguimientoOC/OC/Editar')
        <form wire:submit="subir" class="mt-4 pt-4 border-t border-gray-100 space-y-2">
            <input type="file" wire:model="pdf" accept="application/pdf"
                   class="block w-full text-xs text-gray-700 file:mr-3 file:px-3 file:py-1.5 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
            @error('pdf') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-gray-500">
                    <span wire:loading.remove wire:target="pdf">Solo PDF, hasta 10 MB.</span>
                    <span wire:loading wire:target="pdf">Cargando...</span>
                </p>
                <button type="submit" wire:loading.attr="disabled" wire:target="pdf,subir"
                        class="px-3 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-md shadow-sm hover:bg-blue-700 transition-colors disabled:opacity-50">
                    {{ $archivo ? 'Reemplazar PDF' : 'Subir PDF' }}
                </button>
            </div>
        </form>
    @endcan
</x-seguimientooc.tarjeta>
