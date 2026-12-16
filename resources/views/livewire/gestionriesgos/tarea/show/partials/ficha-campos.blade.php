{{-- Campos editables de la ficha de la tarea: los comparten la ficha de la página y la compacta del modal. --}}
<div class="grid grid-cols-6 gap-x-4 gap-y-3">
    <div class="col-span-6">
        <label class="{{ $label }}">Nombre</label>
        <input type="text" wire:model="form.nombre" class="{{ $input }}" @disabled($bloq('nombre'))>
        @error('form.nombre') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="col-span-6">
        <label class="{{ $label }}">Descripción</label>
        <textarea wire:model="form.descripcion" rows="3" class="{{ $input }}" @disabled($bloq('descripcion'))></textarea>
    </div>
    <div class="col-span-2">
        <label class="{{ $label }}">Fecha límite *</label>
        <input type="date" wire:model="form.fecha" class="{{ $input }}" @disabled($bloq('fecha'))>
        @error('form.fecha') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="col-span-2">
        <label class="{{ $label }}">Avance (%)</label>
        <input type="number" min="0" max="100" step="5" wire:model="form.porcentaje_avance" class="{{ $input }}" @disabled($bloq('porcentaje_avance'))>
        @error('form.porcentaje_avance') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <p class="col-span-2 self-end pb-2.5 text-[11px] text-gray-400">Suma al avance del plan sólo si la tarea está aprobada.</p>
    @if(!empty($bloqueados))
        <p class="col-span-6 text-[11px] text-amber-700">Los campos grisados ya tienen una propuesta pendiente: se pueden volver a tocar cuando se resuelva.</p>
    @endif
</div>
