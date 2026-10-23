@php
    $fecha = fn ($f) => $f?->format('d/m/Y');
    $correo = $oc->adjunto('poliza_adjudicacion_devolucion');
    // Si no se requiere (o no se definió) y no hay nada cargado, alcanza con una línea.
    $conDatos = $oc->poliza_adjudicacion
        || filled($oc->poliza_adjudicacion_numero) || $oc->poliza_adjudicacion_fecha
        || $oc->poliza_adjudicacion_devolucion_ok_proveedor || filled($oc->poliza_adjudicacion_observaciones) || $correo;

    // Se debe devolver 30 días después del fin real de la obra; el aviso es por los días que faltan.
    $devolucion = $oc->fechaDevolucionAdjudicacion();
    $alerta = $oc->alertaDeAdjudicacion();
    $dias = $devolucion ? (int) now()->startOfDay()->diffInDays($devolucion->copy()->startOfDay(), false) : null;
    $cuando = match (true) {
        $dias === null => null,
        $dias === 0 => 'Vence hoy',
        $dias === 1 => 'Falta 1 día',
        $dias > 0 => "Faltan $dias días",
        $dias === -1 => 'Venció ayer',
        default => 'Venció hace '.abs($dias).' días',
    };
    $colorAlerta = ['rojo' => 'bg-red-100 text-red-800', 'amarillo' => 'bg-yellow-100 text-yellow-800'][$alerta] ?? null;
    $textoAlerta = ['rojo' => 'text-red-700', 'amarillo' => 'text-yellow-700'][$alerta] ?? 'text-gray-500';
@endphp
<x-seguimientooc.tarjeta titulo="Póliza de garantía de adjudicación" :componente="$this->getId()" editable>
    <x-slot:insignia>
        <x-seguimientooc.insignia-requerida :valor="$oc->poliza_adjudicacion" />
        @if ($colorAlerta)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $colorAlerta }}">Devolución: {{ mb_strtolower($cuando) }}</span>
        @endif
    </x-slot:insignia>

    @if ($conDatos)
        <dl class="grid grid-cols-2 gap-x-6 gap-y-3">
            <x-seguimientooc.dato etiqueta="Número" :valor="$oc->poliza_adjudicacion_numero" />
            <x-seguimientooc.dato etiqueta="Fecha" :valor="$fecha($oc->poliza_adjudicacion_fecha)" />
            {{-- El conteo deja de importar cuando el proveedor ya confirmó la devolución. --}}
            <x-seguimientooc.dato etiqueta="Fecha en que se debe devolver">@if ($devolucion){{ $fecha($devolucion) }}@unless ($oc->poliza_adjudicacion_devolucion_ok_proveedor)<span class="block text-xs font-normal {{ $textoAlerta }}">{{ $cuando }}</span>@endunless @else<span class="text-xs font-normal text-gray-400">Se calcula al cargar el fin real de la obra (30 días después)</span>@endif</x-seguimientooc.dato>
            @if ($correo)
                <x-seguimientooc.dato etiqueta="Devolución confirmada por el proveedor">{{ $fecha($oc->poliza_adjudicacion_devolucion_ok_proveedor) ?? 'Sin fecha' }}<x-seguimientooc.versiones :oc="$oc" coleccion="poliza_adjudicacion_devolucion" class="mt-0.5 font-normal" /></x-seguimientooc.dato>
            @else
                <x-seguimientooc.dato etiqueta="Devolución confirmada por el proveedor" :valor="$fecha($oc->poliza_adjudicacion_devolucion_ok_proveedor)" />
            @endif
            <x-seguimientooc.dato etiqueta="Observaciones" class="col-span-2">@if (filled($oc->poliza_adjudicacion_observaciones))<span class="font-normal whitespace-pre-line">{{ $oc->poliza_adjudicacion_observaciones }}</span>@endif</x-seguimientooc.dato>
        </dl>
    @else
        <p class="text-sm text-gray-400">
            {{ $oc->poliza_adjudicacion === null ? 'Todavía no se definió si hace falta esta póliza.' : 'Esta OC no lleva esta póliza.' }}
        </p>
    @endif

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar póliza de garantía de adjudicación</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <div>
                        <label for="poliza_adjudicacion" class="block text-sm font-medium text-gray-700 mb-1">Requerida</label>
                        <select id="poliza_adjudicacion" wire:model="poliza_adjudicacion"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Sin definir</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div>
                        <label for="poliza_adjudicacion_numero" class="block text-sm font-medium text-gray-700 mb-1">Número de póliza</label>
                        <input type="text" id="poliza_adjudicacion_numero" wire:model="poliza_adjudicacion_numero" maxlength="50"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('poliza_adjudicacion_numero') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <x-seguimientooc.campo-fecha modelo="poliza_adjudicacion_fecha" label="Fecha" />
                    <p class="text-xs text-gray-500">La fecha en que se debe devolver no se carga: es 30 días después del fin real de la obra.</p>

                    <div class="rounded-md border border-gray-200 p-3 space-y-3">
                        <x-seguimientooc.campo-fecha modelo="poliza_adjudicacion_devolucion_ok_proveedor" label="Devolución confirmada por el proveedor" />
                        <div class="text-sm">
                            <span class="block text-sm font-medium text-gray-700 mb-1">PDF del correo (opcional)</span>
                            @if ($correo)
                                <span class="text-gray-700">Versión actual: {{ $correo->file_name }}</span>
                                <button type="button" wire:click="quitarPdf" wire:confirm="¿Quitar la versión actual del correo de devolución? Si había una anterior, vuelve a ser la actual."
                                        class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar esta versión</button>
                            @endif
                            <input type="file" wire:model="pdf" accept="application/pdf"
                                   class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                            @error('pdf') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            <p class="mt-1 text-xs text-gray-500">Solo PDF, hasta 10 MB. Subir uno nuevo no borra el anterior: queda como versión anterior.</p>
                        </div>
                    </div>

                    <div>
                        <label for="poliza_adjudicacion_observaciones" class="block text-sm font-medium text-gray-700 mb-1">Observaciones</label>
                        <textarea id="poliza_adjudicacion_observaciones" wire:model="poliza_adjudicacion_observaciones" rows="3" maxlength="1000"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                        @error('poliza_adjudicacion_observaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
