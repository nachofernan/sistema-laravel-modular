<div class="bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
        <div class="h-9 w-9 shrink-0 rounded-lg bg-green-100 text-green-600 flex items-center justify-center">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
        </div>
        <div>
            <h2 class="text-base font-semibold text-gray-900">Nuevo ticket</h2>
            <p class="text-xs text-gray-500">Contale a Sistemas qué necesitás o qué está fallando.</p>
        </div>
    </div>

    <form wire:submit="crearTicket" class="p-5 space-y-4">
        <div>
            <label for="categoria" class="block text-sm font-medium text-gray-700 mb-1">Categoría *</label>
            <select wire:model.live="categoria_id" id="categoria"
                    class="w-full text-sm rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500"
                    @disabled($enviando)>
                <option value="">Seleccione una categoría</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                @endforeach
            </select>
            @error('categoria_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notas" class="block text-sm font-medium text-gray-700 mb-1">Descripción del problema *</label>
            <textarea wire:model="notas" id="notas" rows="4" maxlength="1000"
                      placeholder="Describí la consulta o el problema: qué pasa, desde cuándo y cómo reproducirlo."
                      class="w-full text-sm rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 resize-y"
                      @disabled($enviando)></textarea>
            <div class="mt-1 flex justify-between items-center">
                @error('notas')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @else
                    <p class="text-xs text-gray-500">Mínimo 10 caracteres</p>
                @enderror
                <span class="text-xs text-gray-400">{{ strlen($notas ?? '') }}/1000</span>
            </div>
        </div>

        <div>
            <label for="documento" class="block text-sm font-medium text-gray-700 mb-1">
                Archivo adjunto
                @if ($categoria_id == 9)
                    <span class="text-red-500">*</span>
                @else
                    <span class="font-normal text-gray-400">(opcional)</span>
                @endif
            </label>
            <input wire:model="documento" type="file" id="documento"
                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt,.zip"
                   class="w-full text-sm text-gray-600 border border-gray-300 rounded-md file:mr-3 file:py-2 file:px-3 file:border-0 file:text-sm file:font-medium file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100"
                   @disabled($enviando)>
            @error('documento')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @else
                <p class="mt-1 text-xs text-gray-500">PDF, DOC, DOCX, JPG, PNG, TXT o ZIP, hasta 10MB.</p>
            @enderror
        </div>

        <div class="flex justify-end pt-1">
            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-green-600 hover:bg-green-700 disabled:bg-gray-400 text-white text-sm font-medium rounded-md transition-colors focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                    wire:loading.attr="disabled" @disabled($enviando)>
                <span wire:loading.remove wire:target="crearTicket">Enviar ticket</span>
                <span wire:loading wire:target="crearTicket" class="flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Enviando...
                </span>
            </button>
        </div>
    </form>
</div>
