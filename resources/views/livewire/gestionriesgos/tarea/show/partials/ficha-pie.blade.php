{{-- Motivo y botones de guardar de la ficha de la tarea (página y modal). --}}
<div class="space-y-2">
    <div>
        <label class="{{ $label }}">{{ $esPropuesta ? 'Motivo de la propuesta' : 'Motivo del cambio' }}</label>
        <input type="text" wire:model="mensaje" placeholder="Queda registrado en la actividad de la tarea" class="{{ $input }}">
        @error('mensaje') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        @error('form') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="flex items-center justify-end gap-2">
        <button type="button" wire:click="cancelarEdicion" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-800">Cancelar</button>
        <button type="button" wire:click="pedirGuardar" wire:loading.attr="disabled" wire:target="guardar,pedirGuardar"
            class="inline-flex items-center gap-1.5 disabled:opacity-60 px-4 py-2 text-xs font-bold rounded-lg text-white transition-colors {{ $esPropuesta ? 'bg-amber-600 hover:bg-amber-700' : 'bg-indigo-600 hover:bg-indigo-700' }}">
            <x-gestionriesgos.spinner class="h-3.5 w-3.5" wire:loading wire:target="guardar,pedirGuardar" />
            {{ $this->requiereElegirRol() ? 'Guardar…' : ($esPropuesta ? 'Enviar propuesta' : 'Guardar') }}
        </button>
    </div>
</div>
