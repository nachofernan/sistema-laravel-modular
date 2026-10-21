{{-- Filtros del panel. Los incluye search.blade.php. El rango de fechas mira la fecha que dispara el semáforo de cada tipo. --}}
@php
    $campoFiltro = 'px-2.5 py-1.5 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500';
    $etiquetaFiltro = 'block text-xs text-gray-500 mb-1';
    $nombreFecha = $esServicio ? 'Inicio de obra' : 'Fecha de entrega';
@endphp
<div class="flex flex-wrap items-end gap-3 mb-5">
    <div>
        <label for="filtro_desde" class="{{ $etiquetaFiltro }}">{{ $nombreFecha }} desde</label>
        <input type="date" id="filtro_desde" wire:model.live="desde" class="{{ $campoFiltro }}">
    </div>

    <div>
        <label for="filtro_hasta" class="{{ $etiquetaFiltro }}">hasta</label>
        <input type="date" id="filtro_hasta" wire:model.live="hasta" class="{{ $campoFiltro }}">
    </div>

    <div>
        <label for="filtro_sede" class="{{ $etiquetaFiltro }}">Sede</label>
        <select id="filtro_sede" wire:model.live="sede" class="{{ $campoFiltro }} pr-8">
            <option value="">Todas</option>
            @foreach ($sedesParaFiltrar as $sedeParaFiltrar)
                <option value="{{ $sedeParaFiltrar->id }}">{{ $sedeParaFiltrar->nombre }}</option>
            @endforeach
        </select>
    </div>

    @if ($esServicio)
        <div>
            <label for="filtro_ingreso" class="{{ $etiquetaFiltro }}">Ingreso a planta</label>
            <select id="filtro_ingreso" wire:model.live="ingreso" class="{{ $campoFiltro }} pr-8">
                <option value="">Todas</option>
                <option value="por_vencer">Por vencer</option>
                <option value="vencida">Vencidas</option>
            </select>
        </div>

        <div>
            <label for="filtro_reparo" class="{{ $etiquetaFiltro }}">Devolución de reparo</label>
            <select id="filtro_reparo" wire:model.live="reparo" class="{{ $campoFiltro }} pr-8">
                <option value="">Todas</option>
                <option value="por_vencer">Por vencer</option>
                <option value="vencida">Vencidas</option>
            </select>
        </div>
    @endif

    @unless ($esServicio)
        <div>
            <label for="filtro_estado_seguimiento" class="{{ $etiquetaFiltro }}">Estado</label>
            <select id="filtro_estado_seguimiento" wire:model.live="estadoSeguimiento" class="{{ $campoFiltro }} pr-8">
                <option value="">Todos</option>
                @foreach (\App\Models\SeguimientoOC\OrdenCompra::ESTADOS_SEGUIMIENTO as $clave => $nombre)
                    <option value="{{ $clave }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
    @endunless

    @if ($esServicio)
        {{-- El orden no es un filtro: «Limpiar filtros» no lo toca. --}}
        <div class="lg:ml-auto">
            <label for="orden" class="{{ $etiquetaFiltro }}">Ordenar por</label>
            <select id="orden" wire:model.live="orden" class="{{ $campoFiltro }} pr-8">
                <option value="urgencia">Urgencia (alertas primero)</option>
                <option value="ingreso">Límite de ingreso a planta</option>
                <option value="reparo">Devolución de reparo</option>
            </select>
        </div>
    @endif

    @if ($hayFiltros)
        <button type="button" wire:click="limpiarFiltros" class="pb-2 text-sm text-blue-600 hover:text-blue-800">Limpiar filtros</button>
    @endif
</div>
