@extends('layouts.gestionriesgos')
@section('title', 'Editar Plan de Acción')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Editar Plan de Acción">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.planes.show', $planAccion) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto space-y-6">

    <form action="{{ route('gestionriesgos.planes.update', $planAccion) }}" method="POST">
        @csrf @method('PATCH')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre del Plan *</label>
                <input type="text" name="nombre" value="{{ old('nombre', $planAccion->nombre) }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror" />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('descripcion', $planAccion->descripcion) }}</textarea>
            </div>

            @include('gestionriesgos.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', $planAccion->area_id),
                'responsableSeleccionado' => old('user_id', $planAccion->user_id),
            ])

            @include('gestionriesgos.partials.interno-toggle', ['valor' => $planAccion->interno])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('gestionriesgos.planes.show', $planAccion) }}"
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
