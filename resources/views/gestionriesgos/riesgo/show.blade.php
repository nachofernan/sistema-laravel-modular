@extends('layouts.gestionriesgos')
@section('title', $riesgo->nombre)

@section('gestionriesgos')
@php
    $gerencia = $riesgo->area?->gerencia();
@endphp
<div class="space-y-5">

    {{-- Encabezado --}}
    <x-page-header>
        <x-slot:title>{{ $riesgo->nombre }}</x-slot:title>
        <x-slot:subtitle>
            <div class="flex items-center gap-2 flex-wrap text-xs">
                <x-gestionriesgos.estado-badge :estado="$riesgo->estado" size="sm" />
                <x-gestionriesgos.interno-badge :activo="$riesgo->interno ?? false" size="sm" />
                @include('gestionriesgos.partials.comite-aprobacion', ['item' => $riesgo])
                @if($riesgo->mayor_criticidad)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Mayor criticidad</span>
                @endif
            </div>
            <div class="mt-1 text-sm text-gray-500">
                {{ collect([$riesgo->tipoRiesgo?->nombre, $riesgo->area?->nombre, $gerencia && $gerencia->id !== $riesgo->area?->id ? $gerencia->nombre : null])->filter()->join(' · ') }}
            </div>
        </x-slot:subtitle>
        <x-slot:actions>
            @include('gestionriesgos.partials.estado-acciones', ['item' => $riesgo, 'routePrefix' => 'riesgos'])

            @if($eliminacion)
                @include('gestionriesgos.riesgo.partials.modal-eliminacion', ['riesgo' => $riesgo, 'dependientes' => $eliminacion, 'eligeRol' => $eligeRolEliminacion, 'comiteEliminacion' => $comiteEliminacion])
            @endif

            <a href="{{ route('gestionriesgos.riesgos.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-7xl mx-auto space-y-5">

    {{-- Propuestas pendientes: cuántas, cuáles me tocan y dónde están --}}
    @livewire('gestion-riesgos.riesgo.show.resumen-propuestas', ['riesgo' => $riesgo])
    @livewire('gestion-riesgos.revision-inicial.pendientes-ficha', ['tipo' => 'riesgo', 'modeloId' => $riesgo->id])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- La historia del riesgo: qué es, a qué amenaza, qué lo mitiga --}}
        <div class="lg:col-span-8 space-y-5 order-2 lg:order-1">
            @livewire('gestion-riesgos.riesgo.show.ficha-riesgo', ['riesgo' => $riesgo])
            @livewire('gestion-riesgos.riesgo.show.gestion-objetivos', ['riesgo' => $riesgo])
            @livewire('gestion-riesgos.riesgo.show.gestion-controles', ['riesgo' => $riesgo])
            @livewire('gestion-riesgos.riesgo.show.gestion-planes', ['riesgo' => $riesgo])
            @livewire('gestion-riesgos.actualizaciones.conversacion', ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
        </div>

        {{-- Lateral: cuánto vale, quién lo gestiona, qué pasó --}}
        <aside class="lg:col-span-4 space-y-5 order-1 lg:order-2 lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] lg:overflow-y-auto lg:pb-2 lg:-mr-2 lg:pr-2">
            @livewire('gestion-riesgos.riesgo.show.info-riesgo', ['riesgo' => $riesgo])
            @livewire('gestion-riesgos.cambio-area', ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            {{-- Mientras se edita la mitigación de los controles (edición directa o propuesta), la card de valor
                 se achica a residual + proyección para que la referencia quede a la vista justo debajo. --}}
            <div id="referencia-valoracion" class="hidden">
                @include('gestionriesgos.partials.referencia-valoracion-control')
            </div>
            <style>
                body:has(#controles[data-editando]) #referencia-valoracion { display: block; }
                body:has(#controles[data-editando]) #valor [data-detalle-valor] { display: none; }
                body:has(#controles[data-editando]) #valor > div { padding-bottom: 1rem; }
            </style>
            @livewire('gestion-riesgos.actualizaciones.gestion-actualizaciones', ['modelType' => 'riesgo', 'modelId' => $riesgo->id, 'variante' => 'timeline'])
        </aside>

    </div>
    </div>
</div>

@livewire('gestion-riesgos.validacion-cascada-modal')
@endsection
