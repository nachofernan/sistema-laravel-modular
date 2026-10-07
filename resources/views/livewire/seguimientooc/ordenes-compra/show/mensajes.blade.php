<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Mensajes</h2>

    <div class="space-y-3 mb-4">
        @forelse ($mensajes as $m)
            <div class="rounded-md bg-gray-50 border border-gray-100 px-4 py-3">
                <div class="text-xs text-gray-500 mb-1">
                    <span class="font-medium text-gray-700">{{ $autores[$m->user_id]->name ?? 'Usuario eliminado' }}</span>
                    · {{ $m->created_at->format('d/m/Y H:i') }}
                </div>
                <p class="text-sm text-gray-900 whitespace-pre-line">{{ $m->mensaje }}</p>
            </div>
        @empty
            <p class="text-sm text-gray-500">Todavía no hay mensajes. Escribí el primero.</p>
        @endforelse
    </div>

    <form wire:submit="enviar" class="space-y-2">
        <label for="mensaje" class="sr-only">Mensaje</label>
        <textarea id="mensaje" wire:model="mensaje" rows="3" maxlength="2000" placeholder="Escribí un mensaje..."
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
        @error('mensaje') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <div class="flex items-center justify-between">
            <p class="text-xs text-gray-500">Los mensajes enviados no se pueden editar ni borrar.</p>
            <button type="submit"
                    class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 transition-colors">
                Enviar
            </button>
        </div>
    </form>
</div>
