@extends('layouts.gestionriesgos')
@section('title', 'Editar Control')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Editar Control">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.controles.show', $control) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-7xl mx-auto space-y-6">

    <div class="grid grid-cols-2 gap-6 items-start">
    <form action="{{ route('gestionriesgos.controles.update', $control) }}" method="POST" class="flex-1 min-w-0">
        @csrf @method('PATCH')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre *</label>
                <input type="text" name="nombre" value="{{ old('nombre', $control->nombre) }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror" />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('descripcion', $control->descripcion) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">¿Qué mitiga? *</label>
                <select name="eje"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('eje') border-red-300 @enderror">
                    <option value="">Elegí…</option>
                    @foreach(\App\Models\GestionRiesgos\Control::EJES as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('eje', $control->eje) === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1.5">Un control de un solo eje no mitiga más que lo que tiene el riesgo en ese eje.</p>
                @error('eje') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs text-gray-500">El cuestionario que da el valor del control se contesta desde la ficha (card «Valor del control»).</p>

            @include('gestionriesgos.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', $control->area_id),
                'responsableSeleccionado' => old('user_id', $control->user_id),
            ])

            @include('gestionriesgos.partials.interno-toggle', ['valor' => $control->interno])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('gestionriesgos.controles.show', $control) }}"
                   class="px-5 py-2.5 text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-xl hover:bg-indigo-700 shadow-sm transition-colors">
                    Guardar Cambios
                </button>
            </div>

        </div>
    </form>

    <div class="shrink-0">
        @include('gestionriesgos.partials.referencia-valoracion-control')
    </div>
    </div>

    </div>
</div>
@endsection
