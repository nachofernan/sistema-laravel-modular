@extends('layouts.gestionriesgos')
@section('title', 'Manual de usuario')

@section('gestionriesgos')
    <div class="space-y-6">
        <x-page-header title="Manual de usuario">
            <x-slot:subtitle><span class="text-sm text-gray-500">Módulo de Gestión de Riesgos</span></x-slot:subtitle>
            <x-slot:actions>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
                    Imprimir / guardar PDF
                </button>
                <a href="{{ route('gestionriesgos.panel.index') }}"
                   class="inline-flex items-center px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-md transition-colors">
                    Volver al panel
                </a>
            </x-slot:actions>
        </x-page-header>

        <article class="prose prose-sm sm:prose-base max-w-4xl bg-white rounded-lg shadow-sm p-6 sm:p-10 prose-headings:scroll-mt-20 prose-a:text-indigo-600">
            {!! $html !!}
        </article>
    </div>
@endsection
