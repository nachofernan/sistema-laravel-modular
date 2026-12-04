{{--
    Barra de filtros común de los listados (trait FiltraListado, D-065): búsqueda, gerencia,
    área (+ sub-áreas), responsable y estado. Los filtros propios de cada listado van en el
    slot y ocupan la segunda fila. Se usa dentro de la vista del componente Livewire, así que
    los wire:model apuntan a sus propiedades.
--}}
@props([
    'estados',
    'gerencias',
    'areas',
    'responsables',
    'hayFiltros' => false,
    'placeholder' => 'Buscar por nombre…',
    'conEstado' => true,
    'etiquetaResponsable' => 'Responsable',
])
@php
    $campo = 'w-full h-9 px-3 border border-gray-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500';
    $etiqueta = 'block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1';
@endphp
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-3">
            <label class="{{ $etiqueta }}">Buscar</label>
            <div class="relative">
                <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ $placeholder }}" class="{{ $campo }} pl-8">
            </div>
        </div>

        <div class="lg:col-span-2">
            <label class="{{ $etiqueta }}">Gerencia</label>
            <select wire:model.live="filtroGerencia" class="{{ $campo }}">
                <option value="">Todas</option>
                @foreach($gerencias as $gerencia)
                    <option value="{{ $gerencia->id }}">{{ $gerencia->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-3">
            <div class="flex items-center justify-between">
                <label class="{{ $etiqueta }}">Área</label>
                <label class="flex items-center gap-1 mb-1 cursor-pointer">
                    <input type="checkbox" wire:model.live="mostrarHijos" class="w-3 h-3 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500">
                    <span class="text-[10px] text-gray-500">con sub-áreas</span>
                </label>
            </div>
            <select wire:model.live="filtroArea" class="{{ $campo }}">
                <option value="">Todas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label class="{{ $etiqueta }}">{{ $etiquetaResponsable }}</label>
            <select wire:model.live="filtroResponsable" class="{{ $campo }}">
                <option value="">Todos</option>
                @foreach($responsables as $usuario)
                    <option value="{{ $usuario->id }}">{{ $usuario->realname }}</option>
                @endforeach
            </select>
        </div>

        @if($conEstado)
            <div class="lg:col-span-2">
                <label class="{{ $etiqueta }}">Estado</label>
                <select wire:model.live="filtroEstado" class="{{ $campo }} capitalize">
                    <option value="">Todos</option>
                    @foreach($estados as $estado)
                        <option value="{{ $estado->id }}">{{ $estado->etiqueta }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if(trim($slot) !== '' || $hayFiltros)
        <div class="flex flex-wrap items-end gap-3 pt-3 border-t border-gray-100">
            {{ $slot }}
            @if($hayFiltros)
                <button type="button" wire:click="limpiarFiltros"
                    class="ml-auto inline-flex items-center gap-1 h-9 px-3 text-xs font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Limpiar filtros
                </button>
            @endif
        </div>
    @endif
</div>
