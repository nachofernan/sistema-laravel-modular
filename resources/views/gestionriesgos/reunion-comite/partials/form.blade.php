{{-- Campos de una reunión de comité (D-061). $reunion es null en el alta. --}}
@php $reunion = $reunion ?? null; @endphp
<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div>
        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">N° de reunión *</label>
        <input type="text" name="numero" maxlength="20" value="{{ old('numero', $reunion?->numero) }}"
            class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('numero') border-red-300 @enderror"
            placeholder="Ej: 12" />
        @error('numero') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Fecha *</label>
        <input type="date" name="fecha" max="{{ now()->toDateString() }}" value="{{ old('fecha', $reunion?->fecha?->toDateString()) }}"
            class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('fecha') border-red-300 @enderror" />
        @error('fecha') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
    </div>
</div>
