{{--
    Reunión del comité que dictamina una aprobación (D-039, D-061): se elige de las ya
    cargadas en "Reuniones de comité"; es opcional.
    Dentro de un componente Livewire se enlaza a `$prop` (por defecto 'comite');
    con $livewire = false sale como input de formulario `comite[reunion_id]`.
--}}
@php
    $prop = $prop ?? 'comite';
    $livewire = $livewire ?? true;
    $reuniones = \App\Models\GestionRiesgos\ReunionComite::opciones();
@endphp
<div>
    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Reunión de comité</label>
    <select @if($livewire) wire:model="{{ $prop }}.reunion_id" @else name="comite[reunion_id]" @endif
            class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
        <option value="">Sin reunión</option>
        @foreach($reuniones as $id => $etiqueta)
            <option value="{{ $id }}" @if(! $livewire && (string) old('comite.reunion_id') === (string) $id) selected @endif>{{ $etiqueta }}</option>
        @endforeach
    </select>
    @if($reuniones->isEmpty())
        <p class="mt-1 text-xs text-gray-500">Todavía no hay reuniones cargadas.</p>
    @endif
    @error($prop.'.reunion_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>
