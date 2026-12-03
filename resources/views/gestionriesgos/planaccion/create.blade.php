@extends('layouts.gestionriesgos')
@section('title', 'Nuevo Plan de Acción')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Nuevo Plan de Acción">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.planes.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto space-y-6">

    <form action="{{ route('gestionriesgos.planes.store') }}" method="POST">
        @csrf
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre del Plan *</label>
                <input type="text" name="nombre" value="{{ old('nombre') }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror"
                    placeholder="Ej: Plan de contingencia ante ciberataques..." />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Descripción general del plan de acción...">{{ old('descripcion') }}</textarea>
            </div>

            @include('gestionriesgos.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', auth()->user()->area_id),
                'responsableSeleccionado' => old('user_id', auth()->id()),
            ])

            @include('gestionriesgos.partials.interno-toggle', ['valor' => false])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('gestionriesgos.planes.index') }}"
                   class="px-5 py-2.5 text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-xl hover:bg-indigo-700 shadow-sm transition-colors">
                    Crear Plan
                </button>
            </div>

        </div>
    </form>

    </div>
</div>
@endsection
