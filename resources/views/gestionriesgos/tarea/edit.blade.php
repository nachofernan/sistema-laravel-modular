@extends('layouts.gestionriesgos')
@section('title', 'Editar Tarea')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Editar Tarea">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.tareas.show', $tarea) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto space-y-6">

    <form action="{{ route('gestionriesgos.tareas.update', $tarea) }}" method="POST">
        @csrf @method('PATCH')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre *</label>
                <input type="text" name="nombre" value="{{ old('nombre', $tarea->nombre) }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror" />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('descripcion', $tarea->descripcion) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Fecha límite *</label>
                <input type="date" name="fecha" value="{{ old('fecha', $tarea->fecha?->format('Y-m-d') ?? '') }}" required
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('fecha') border-red-300 @enderror" />
                @error('fecha') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ avance: {{ old('porcentaje_avance', $tarea->porcentaje_avance) }} }">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                    Porcentaje de Avance (<span x-text="avance + '%'"></span>) *
                </label>
                <input type="range" name="porcentaje_avance" min="0" max="100" step="5"
                    x-model="avance"
                    class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-indigo-600 mb-2" />
                <div class="flex justify-between text-[10px] text-gray-400 font-bold uppercase">
                    <span>Inicio (0%)</span>
                    <span>Completo (100%)</span>
                </div>
                @error('porcentaje_avance') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            @include('gestionriesgos.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', $tarea->area_id),
                'responsableSeleccionado' => old('user_id', $tarea->user_id),
            ])

            @include('gestionriesgos.partials.interno-toggle', ['valor' => $tarea->interno])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('gestionriesgos.tareas.show', $tarea) }}"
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
