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
            <label for="filtro_ok_pendiente" class="{{ $etiquetaFiltro }}">OK pendiente de</label>
            <select id="filtro_ok_pendiente" wire:model.live="okPendiente" class="{{ $campoFiltro }} pr-8">
                <option value="">Cualquiera</option>
                @foreach (\App\Models\SeguimientoOC\OrdenCompra::AREAS_OK as $clave => $nombre)
                    <option value="{{ $clave }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
    @else
        <div>
            <label for="filtro_estado_evolutivo" class="{{ $etiquetaFiltro }}">Estado</label>
            <select id="filtro_estado_evolutivo" wire:model.live="estadoEvolutivo" class="{{ $campoFiltro }} pr-8">
                <option value="">Todos</option>
                @foreach (\App\Models\SeguimientoOC\OrdenCompra::ESTADOS_EVOLUTIVOS as $clave => $nombre)
                    <option value="{{ $clave }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
    @endif

    @if ($hayFiltros)
        <button type="button" wire:click="limpiarFiltros" class="pb-2 text-sm text-blue-600 hover:text-blue-800">Limpiar filtros</button>
    @endif
</div>
