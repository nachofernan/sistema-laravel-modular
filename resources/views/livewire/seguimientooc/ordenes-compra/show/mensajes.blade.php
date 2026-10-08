<x-seguimientooc.tarjeta titulo="Mensajes">
    <x-slot:insignia>
        @if ($mensajes->isNotEmpty())
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">{{ $mensajes->count() }}</span>
        @endif
    </x-slot:insignia>

    {{-- La charla: los propios a la derecha. La clave cambia con cada mensaje para que vuelva a bajar al último. --}}
    <div wire:key="charla-{{ $mensajes->count() }}" x-data x-init="$el.scrollTop = $el.scrollHeight"
         class="space-y-3 mb-4 max-h-96 overflow-y-auto pr-1">
        @forelse ($mensajes as $m)
            @php $propio = $m->user_id === auth()->id(); @endphp
            <div class="flex {{ $propio ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[85%] rounded-lg px-3 py-2 {{ $propio ? 'bg-blue-50 border border-blue-100' : 'bg-gray-50 border border-gray-100' }}">
                    <div class="text-xs text-gray-500 mb-0.5">
                        <span class="font-medium text-gray-700">{{ $autores[$m->user_id]->realname ?? $autores[$m->user_id]->name ?? 'Usuario eliminado' }}</span>
                        · {{ $m->created_at->format('d/m/Y H:i') }}
                    </div>
                    <p class="text-sm text-gray-900 whitespace-pre-line break-words">{{ $m->mensaje }}</p>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-400">Todavía no hay mensajes. Escribí el primero.</p>
        @endforelse
    </div>

    <form wire:submit="enviar" class="space-y-2">
        <label for="mensaje" class="sr-only">Mensaje</label>
        <textarea id="mensaje" wire:model="mensaje" rows="2" maxlength="2000" placeholder="Escribí un mensaje..."
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
        @error('mensaje') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <div class="flex items-center justify-between gap-3">
            <p class="text-xs text-gray-500">Los mensajes enviados no se pueden editar ni borrar.</p>
            <button type="submit" wire:loading.attr="disabled" wire:target="enviar"
                    class="px-3 py-1.5 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 transition-colors disabled:opacity-50">
                Enviar
            </button>
        </div>
    </form>
</x-seguimientooc.tarjeta>
