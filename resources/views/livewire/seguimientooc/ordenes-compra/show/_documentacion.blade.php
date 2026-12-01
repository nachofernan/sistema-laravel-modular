{{-- Columna «Documentación» de los modales de OK de áreas: la versión actual del PDF y su historial y, para quien edita,
     quitar la versión actual y subir una nueva. Lo incluye ok-areas.blade.php con $coleccion, $campo (el wire:model del archivo),
     $bloque (lo que recibe quitarPdf), $titulo y $puedeEditar. --}}
<div class="text-sm">
    <span class="block text-xs font-medium text-gray-700 mb-1">{{ $titulo }}</span>

    @if ($oc->archivoActual($coleccion))
        <div class="flex items-start justify-between gap-2">
            <x-seguimientooc.versiones :oc="$oc" :coleccion="$coleccion" class="flex-1" />
            @if ($puedeEditar)
                <button type="button" wire:click="quitarPdf('{{ $bloque }}')" wire:confirm="¿Quitar la versión actual de este PDF? Si había una anterior, vuelve a ser la actual."
                        class="shrink-0 text-xs text-red-600 hover:text-red-800 transition-colors">Quitar esta versión</button>
            @endif
        </div>
    @else
        <p class="text-xs text-gray-400">Sin PDF cargado.</p>
    @endif

    @if ($puedeEditar)
        <input type="file" wire:model="{{ $campo }}" accept="application/pdf"
               class="mt-2 block w-full text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
        @error($campo) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    @endif
</div>
