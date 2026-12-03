@extends('layouts.gestionriesgos')
@section('title', 'Reunión de comité N° '.$reunion->numero)

@php
    // Tipo de elemento (actualizable_type) => [título del grupo, ruta de su ficha].
    $tipos = [
        App\Models\GestionRiesgos\Objetivo::class => ['Objetivos', 'gestionriesgos.objetivos.show'],
        App\Models\GestionRiesgos\Riesgo::class => ['Riesgos', 'gestionriesgos.riesgos.show'],
        App\Models\GestionRiesgos\Control::class => ['Controles', 'gestionriesgos.controles.show'],
        App\Models\GestionRiesgos\PlanAccion::class => ['Planes de acción', 'gestionriesgos.planes.show'],
        App\Models\GestionRiesgos\Tarea::class => ['Tareas', 'gestionriesgos.tareas.show'],
    ];
@endphp

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Reunión de comité N° {{ $reunion->numero }}">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $reunion->fecha->format('d/m/Y') }}</span></x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.reuniones-comite.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al listado
            </a>
            @can('update', $reunion)
                <a href="{{ route('gestionriesgos.reuniones-comite.edit', $reunion) }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    Editar
                </a>
            @endcan
            @can('delete', $reunion)
                <form action="{{ route('gestionriesgos.reuniones-comite.destroy', $reunion) }}" method="POST"
                      onsubmit="return confirm('¿Eliminar la reunión de comité N° {{ $reunion->numero }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-sm rounded-md transition-colors">
                        Eliminar
                    </button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-7xl mx-auto space-y-6">
        @foreach($tipos as $clase => [$titulo, $ruta])
            @continue(! $porTipo->has($clase))
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                    <h3 class="text-sm font-bold text-gray-700">{{ $titulo }} <span class="font-normal text-gray-500">({{ $porTipo[$clase]->count() }})</span></h3>
                </div>
                <ul class="divide-y divide-gray-100">
                    @foreach($porTipo[$clase] as $actualizacion)
                        <li class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                @if($actualizacion->actualizable)
                                    <a href="{{ route($ruta, $actualizacion->actualizable) }}" class="font-medium text-indigo-600 hover:underline">
                                        {{ $actualizacion->actualizable->nombre }}
                                    </a>
                                @else
                                    <span class="font-medium text-gray-400">Elemento eliminado</span>
                                @endif
                                <span class="text-xs text-gray-500">
                                    {{ $actualizacion->user?->realname }} · {{ $actualizacion->created_at->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            <p class="mt-1 text-gray-600">{{ $actualizacion->mensaje }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if($porTipo->isEmpty())
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 px-4 py-8 text-center text-sm text-gray-500">
                Todavía no hay aprobaciones ni cambios asociados a esta reunión.
            </div>
        @endif
    </div>
</div>
@endsection
