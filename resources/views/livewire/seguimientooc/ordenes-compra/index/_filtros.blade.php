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
        {{-- Botones de vencimiento: borran los demás filtros, dejan solo las OC con esa fecha y las ordenan de la más vencida a la más lejana. --}}
        <div class="flex items-center gap-2 lg:ml-auto">
            @foreach (['ingreso' => 'Ingreso a planta', 'adjudicacion' => 'Devolución de adjudicación', 'reparo' => 'Devolución de reparo'] as $clave => $texto)
                <button type="button" wire:click="filtrarPorVencimiento('{{ $clave }}')"
                        class="px-3 py-1.5 text-sm font-medium rounded-lg border transition-colors {{ $vencimiento === $clave ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50' }}"
                        title="Solo las OC con esta fecha, de la más vencida a la más lejana">{{ $texto }}</button>
            @endforeach
        </div>
    @endif

    @if ($hayFiltros)
        <button type="button" wire:click="limpiarFiltros" class="pb-2 text-sm text-blue-600 hover:text-blue-800">Limpiar filtros</button>
    @endif
</div>
