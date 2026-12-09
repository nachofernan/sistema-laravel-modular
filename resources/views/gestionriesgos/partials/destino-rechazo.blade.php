{{--
    Destino de un rechazo del comité (D-083): vuelve a borrador o se borra.
    Dentro de un componente Livewire ($livewire = true) se enlaza a `destino`; si no, sale
    como input de formulario `destino`, enlazado a la variable Alpine `destino` si existe.
--}}
@php $livewire = $livewire ?? false; @endphp
<div>
    <p class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Qué pasa con lo rechazado *</p>
    <div class="flex flex-col gap-1">
        @foreach(\App\Models\GestionRiesgos\Actualizacion::DESTINOS_RECHAZO as $valor => $etiqueta)
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="destino" value="{{ $valor }}"
                    @if($livewire) wire:model="destino" @else x-model="destino" @endif
                    class="border-gray-300 text-red-600 focus:ring-red-500">
                {{ $etiqueta }}
                <span class="text-[11px] text-gray-400">{{ $valor === 'borrador' ? '(se puede corregir y volver a enviar)' : '(queda descartado)' }}</span>
            </label>
        @endforeach
    </div>
    @if($livewire)
        @error('destino') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    @endif
</div>
