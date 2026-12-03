@extends('layouts.gestionriesgos')
@section('title', 'Editar Objetivo')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Editar Objetivo">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.objetivos.show', $objetivo) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto space-y-6">

    <form action="{{ route('gestionriesgos.objetivos.update', $objetivo) }}" method="POST">
        @csrf @method('PATCH')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre *</label>
                <input type="text" name="nombre" value="{{ old('nombre', $objetivo->nombre) }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror" />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('descripcion', $objetivo->descripcion) }}</textarea>
            </div>

            <div x-data="{ noAplica: {{ old('fecha_objetivo', $objetivo->fecha_objetivo) ? 'false' : 'true' }} }">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Fecha Objetivo</label>
                <div class="flex items-center gap-3 mb-2">
                    <input type="hidden" name="fecha_objetivo" value="">
                    <input type="date" name="fecha_objetivo" value="{{ old('fecha_objetivo', $objetivo->fecha_objetivo?->format('Y-m-d')) }}"
                        :disabled="noAplica"
                        class="flex-1 border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100 disabled:text-gray-400 @error('fecha_objetivo') border-red-300 @enderror" />
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-500 whitespace-nowrap">
                        <input type="checkbox" x-model="noAplica"
                            class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        No aplica
                    </label>
                </div>
                @error('fecha_objetivo') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            @include('gestionriesgos.partials.objetivo-clasificacion', ['objetivo' => $objetivo])

            @include('gestionriesgos.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', $objetivo->area_id),
                'responsableSeleccionado' => old('user_id', $objetivo->user_id),
            ])

            @include('gestionriesgos.partials.interno-toggle', ['valor' => $objetivo->interno])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('gestionriesgos.objetivos.show', $objetivo) }}"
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

    </div>
</div>
@endsection
