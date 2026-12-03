@extends('layouts.gestionriesgos')
@section('title', 'Editar reunión de comité')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Editar reunión de comité">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.reuniones-comite.show', $reunion) }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-4xl mx-auto">
        <form action="{{ route('gestionriesgos.reuniones-comite.update', $reunion) }}" method="POST">
            @csrf @method('PATCH')
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                @include('gestionriesgos.reunion-comite.partials.form', ['reunion' => $reunion])

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                    <a href="{{ route('gestionriesgos.reuniones-comite.show', $reunion) }}"
                       class="px-5 py-2.5 text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-xl hover:bg-indigo-700 shadow-sm transition-colors">
                        Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
