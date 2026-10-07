<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Archivo de la OC</h2>
        <x-seguimientooc.guardado :componente="$this->getId()" />
    </div>

    @if ($archivo)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm">
                <a href="{{ route('seguimientooc.ordenes-compra.archivo', $oc->id) }}" target="_blank"
                   class="font-medium text-blue-600 hover:text-blue-800 transition-colors">{{ $archivo->file_name }}</a>
                <span class="text-gray-500">· {{ $archivo->human_readable_size }} · subido el {{ $archivo->created_at->format('d/m/Y') }}</span>
            </div>
            @can('SeguimientoOC/OC/Editar')
                <button wire:click="quitar" wire:confirm="¿Quitar el PDF de esta OC?"
                        class="text-sm text-red-600 hover:text-red-800 transition-colors">Quitar</button>
            @endcan
        </div>
    @else
        <p class="text-sm text-gray-500">Todavía no hay un PDF cargado.</p>
    @endif

    @can('SeguimientoOC/OC/Editar')
        <form wire:submit="subir" class="mt-4 flex flex-wrap items-center gap-3">
            <input type="file" wire:model="pdf" accept="application/pdf"
                   class="text-sm text-gray-700 file:mr-3 file:px-3 file:py-1.5 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
            <button type="submit" wire:loading.attr="disabled" wire:target="pdf,subir"
                    class="px-3 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-md shadow-sm hover:bg-blue-700 transition-colors disabled:opacity-50">
                {{ $archivo ? 'Reemplazar PDF' : 'Subir PDF' }}
            </button>
            <span wire:loading wire:target="pdf" class="text-sm text-gray-500">Cargando...</span>
        </form>
        @error('pdf') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        <p class="mt-2 text-xs text-gray-500">Solo PDF, hasta 10 MB.</p>
    @endcan
</div>
