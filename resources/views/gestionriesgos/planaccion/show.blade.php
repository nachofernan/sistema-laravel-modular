@extends('layouts.gestionriesgos')
@section('title', $planAccion->nombre)

@section('gestionriesgos')
@php
    $gerencia = $planAccion->area?->gerencia();
@endphp
<div class="space-y-5">

    {{-- Encabezado --}}
    <x-page-header>
        <x-slot:title>{{ $planAccion->nombre }}</x-slot:title>
        <x-slot:subtitle>
            <div class="flex items-center gap-2 flex-wrap text-xs">
                <span class="font-bold text-gray-500 uppercase">Plan de acción</span>
                <x-gestionriesgos.estado-badge :estado="$planAccion->estado" size="sm" />
                <x-gestionriesgos.interno-badge :activo="$planAccion->interno ?? false" size="sm" />
                @include('gestionriesgos.partials.comite-aprobacion', ['item' => $planAccion])
                @if($planAccion->esta_vencido)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Vencido</span>
                @endif
            </div>
            <div class="mt-1 text-sm text-gray-500">
                {{ collect([$planAccion->area?->nombre, $gerencia && $gerencia->id !== $planAccion->area?->id ? $gerencia->nombre : null])->filter()->join(' · ') ?: 'Sin área' }}
            </div>
        </x-slot:subtitle>
        <x-slot:actions>
            @include('gestionriesgos.partials.estado-acciones', ['item' => $planAccion, 'routePrefix' => 'planes'])

            @if($eliminacion)
                @include('gestionriesgos.partials.modal-eliminacion', ['elemento' => $planAccion, 'ruta' => route('gestionriesgos.planes.eliminacion', $planAccion), 'etiqueta' => 'plan de acción', 'datos' => $eliminacion])
            @endif

            @can('delete', $planAccion)
                <div class="relative" x-data="{ abierto: false }" x-on:click.outside="abierto = false">
                    <button type="button" x-on:click="abierto = !abierto" title="Más acciones"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-white border border-gray-200 text-gray-500 hover:text-gray-800 hover:bg-gray-50 transition-colors">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/></svg>
                    </button>
                    <div x-show="abierto" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-44 rounded-xl bg-white border border-gray-200 shadow-lg py-1 z-30">
                        <form action="{{ route('gestionriesgos.planes.destroy', $planAccion) }}" method="POST"
                              onsubmit="return confirm('¿Eliminar este plan de acción? Esta acción no se puede deshacer.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                                Eliminar plan
                            </button>
                        </form>
                    </div>
                </div>
            @endcan

            <a href="{{ route('gestionriesgos.planes.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-7xl mx-auto space-y-5">

    {{-- Qué le falta para la revisión inicial (D-048) --}}
    @livewire('gestion-riesgos.revision-inicial.pendientes-ficha', ['tipo' => 'plan', 'modeloId' => $planAccion->id])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- Qué es el plan, con qué tareas avanza y qué riesgos mitiga --}}
        <div class="lg:col-span-8 space-y-5 order-2 lg:order-1">
            @livewire('gestion-riesgos.plan-accion.show.ficha-plan', ['plan' => $planAccion])
            @livewire('gestion-riesgos.plan-accion.show.gestion-tareas', ['plan' => $planAccion])
            @livewire('gestion-riesgos.plan-accion.show.riesgos-plan', ['plan' => $planAccion])
            @livewire('gestion-riesgos.actualizaciones.conversacion', ['modelType' => 'plan', 'modelId' => $planAccion->id])
        </div>

        {{-- Lateral: cuánto avanzó, cuándo vence, qué pasó --}}
        <aside class="lg:col-span-4 space-y-5 order-1 lg:order-2 lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] lg:overflow-y-auto lg:pb-2 lg:-mr-2 lg:pr-2">
            @livewire('gestion-riesgos.plan-accion.show.info-plan', ['plan' => $planAccion])
            @livewire('gestion-riesgos.cambio-area', ['modelType' => 'plan', 'modelId' => $planAccion->id])
            @livewire('gestion-riesgos.plan-accion.show.valor-plan', ['plan' => $planAccion])
            @livewire('gestion-riesgos.por-validar', ['modelType' => 'plan', 'modelId' => $planAccion->id])
            @livewire('gestion-riesgos.actualizaciones.gestion-actualizaciones', ['modelType' => 'plan', 'modelId' => $planAccion->id, 'variante' => 'timeline'])
        </aside>

    </div>
    </div>
</div>

@livewire('gestion-riesgos.validacion-cascada-modal')
@endsection
