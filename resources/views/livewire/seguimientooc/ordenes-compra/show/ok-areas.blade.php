@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $enDias = fn (int $n) => abs($n) === 1 ? $n.' día' : $n.' días';
    $areas = \App\Models\SeguimientoOC\OrdenCompra::AREAS_OK;

    $alerta = $oc->alerta();
    $pendientes = $oc->okPendientes();
    $requeridos = collect(array_keys($areas))->filter(fn ($clave) => $oc->{"requiere_ok_$clave"})->count();
    $pdfPedido = $oc->adjunto('pedido_documentacion');

    // El aviso de arriba: solo cuando la OC está en rojo o en amarillo.
    $aviso = [
        'rojo' => ['border-red-200 bg-red-50 text-red-800', 'bg-red-600'],
        'amarillo' => ['border-yellow-200 bg-yellow-50 text-yellow-800', 'bg-yellow-400'],
    ][$alerta] ?? null;
    $cajaPendiente = [
        'rojo' => ['border-red-300 bg-red-50', 'text-red-700'],
        'amarillo' => ['border-yellow-300 bg-yellow-50', 'text-yellow-700'],
    ][$alerta] ?? ['border-gray-200 bg-gray-50', 'text-gray-600'];

    if ($aviso) {
        $dias = (int) now()->startOfDay()->diffInDays($oc->fecha_inicio_obra->copy()->startOfDay(), false);
        $cuando = match (true) {
            $dias === 0 => 'La obra empieza hoy',
            $dias === 1 => 'La obra empieza mañana',
            $dias > 0 => "La obra empieza en $dias días",
            $dias === -1 => 'La obra empezó ayer',
            default => 'La obra empezó hace '.abs($dias).' días',
        };
    }

    $botonEditar = 'px-2 py-0.5 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors';
    $esPedido = $enEdicion === 'pedido';
    $pdfEnEdicion = match (true) {
        $enEdicion === null => null,
        $esPedido => $pdfPedido,
        default => $oc->okArchivo($enEdicion),
    };

    // Los tres pasos de Legales en el modal: cada uno con su campo de fecha, su campo de archivo y el PDF ya cargado (si hay).
    $pasosDeLegales = [
        ['fecha' => 'fecha_proveedor_produccion', 'label' => 'Proveedor → Producción', 'campo' => 'pdf_proveedor_produccion', 'bloque' => 'legales_proveedor_produccion', 'actual' => $oc->adjunto('legales_proveedor_produccion')],
        ['fecha' => 'fecha_produccion_legales', 'label' => 'Producción → Legales', 'campo' => 'pdf_produccion_legales', 'bloque' => 'legales_produccion_legales', 'actual' => $oc->adjunto('legales_produccion_legales')],
        ['fecha' => 'fecha', 'label' => 'Legales → Producción (es el OK de Legales)', 'campo' => 'pdf', 'bloque' => 'legales', 'actual' => $oc->okArchivo('legales')],
    ];
@endphp
<x-seguimientooc.tarjeta titulo="Documentación y OK de las áreas" :componente="$this->getId()">
    <x-slot:insignia>
        @if ($requeridos)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $pendientes ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-800' }}">
                {{ $requeridos - count($pendientes) }}/{{ $requeridos }}
            </span>
        @endif
    </x-slot:insignia>

    @if ($aviso)
        <div class="mb-4 flex items-start gap-3 rounded-md border px-4 py-3 {{ $aviso[0] }}">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $aviso[1] }}"></span>
            <p class="text-sm">
                <span class="font-semibold">{{ $cuando }}</span>
                y {{ count($pendientes) === 1 ? 'falta el OK de' : 'faltan los OK de' }}
                <span class="font-semibold">{{ collect($pendientes)->join(', ', ' y ') }}</span>.
            </p>
        </div>
    @endif

    {{-- El pedido de documentación al proveedor: desde esta fecha se cuentan los días de cada área. --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-md border px-4 py-3 {{ $oc->fecha_pedido_documentacion ? 'border-blue-200 bg-blue-50' : 'border-dashed border-gray-300 bg-white' }}">
        <div class="min-w-0">
            <div class="text-xs text-gray-600">Pedido de documentación al proveedor</div>
            <div class="text-sm font-semibold {{ $oc->fecha_pedido_documentacion ? 'text-gray-900' : 'text-gray-400' }}">
                {{ $oc->fecha_pedido_documentacion ? 'Enviado el '.$fecha($oc->fecha_pedido_documentacion) : 'Sin cargar' }}
            </div>
            @unless ($oc->fecha_pedido_documentacion)
                <div class="text-xs text-gray-400">Sin esta fecha no se pueden contar los días de cada área.</div>
            @endunless
        </div>
        <div class="flex items-center gap-3">
            <x-seguimientooc.versiones :oc="$oc" coleccion="pedido_documentacion" class="max-w-[14rem]" />
            @can('SeguimientoOC/OC/Editar')
                <button type="button" wire:click="editarPedido" class="{{ $botonEditar }}">Editar</button>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @foreach ($areas as $clave => $nombre)
            @php
                $f = $oc->{"fecha_ok_$clave"};
                $necesita = $oc->{"requiere_ok_$clave"};
                $diasDeOk = $oc->diasDeOk($clave);
                $caja = match (true) {
                    (bool) $f => 'border-green-200 bg-green-50',
                    ! $necesita => 'border-dashed border-gray-200 bg-white',
                    default => $cajaPendiente[0],
                };
            @endphp
            <div class="flex flex-col rounded-md border p-3 {{ $caja }}">
                <div class="text-xs {{ ! $f && ! $necesita ? 'text-gray-400' : 'text-gray-600' }}">{{ $nombre }}</div>
                @if ($f)
                    <div class="mt-1 flex items-center gap-1 text-sm font-semibold text-green-800">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        {{ $fecha($f) }}
                    </div>
                    @if ($diasDeOk !== null)
                        <div class="text-xs text-green-700">tardó {{ $enDias($diasDeOk) }}</div>
                    @endif
                @elseif (! $necesita)
                    <div class="mt-1 text-sm text-gray-400">No aplica</div>
                @else
                    <div class="mt-1 text-sm font-semibold {{ $cajaPendiente[1] }}">Pendiente</div>
                    @if ($diasDeOk !== null)
                        <div class="text-xs {{ $cajaPendiente[1] }}">van {{ $enDias($diasDeOk) }}</div>
                    @endif
                @endif
                @if ($clave === 'rrhh' && $oc->fecha_limite_ingreso_planta)
                    <div class="mt-1 text-xs text-gray-700">Ingreso hasta <span class="font-semibold">{{ $fecha($oc->fecha_limite_ingreso_planta) }}</span></div>
                @endif
                <x-seguimientooc.versiones :oc="$oc" :coleccion="'ok_'.$clave" class="mt-2" />
                @can('SeguimientoOC/OC/Editar')
                    <div class="mt-auto pt-2">
                        <button type="button" wire:click="editarArea('{{ $clave }}')" class="{{ $botonEditar }}">Editar</button>
                    </div>
                @endcan
            </div>
        @endforeach
    </div>

    @if ($oc->requiere_ok_legales || $oc->fecha_ok_legales || $oc->fecha_legales_proveedor_produccion || $oc->fecha_legales_produccion_legales)
        {{-- El recorrido de Legales: el proveedor no trata con Legales, todo pasa por Producción. --}}
        <div class="mt-3 rounded-md border border-gray-200 px-4 py-3">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Recorrido de Legales</div>
            <ol class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach ($oc->tramosDeLegales() as $tramo)
                    <li>
                        <div class="text-xs text-gray-500">{{ $tramo['nombre'] }}</div>
                        <div class="text-sm {{ $tramo['fecha'] ? 'font-semibold text-gray-900' : 'text-gray-300' }}">{{ $tramo['fecha'] ? $fecha($tramo['fecha']) : 'Sin cargar' }}</div>
                        @if ($tramo['dias'] !== null)
                            <div class="text-xs text-gray-500">{{ $enDias($tramo['dias']) }}</div>
                        @endif
                        <x-seguimientooc.versiones :oc="$oc" :coleccion="$tramo['coleccion']" class="mt-1" />
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="md">
            <x-slot name="title">{{ $esPedido ? 'Pedido de documentación al proveedor' : 'OK de '.($areas[$enEdicion] ?? '') }}</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    @if ($esPedido)
                        <x-seguimientooc.campo-fecha modelo="fecha" label="Fecha en que se envió el pedido" />
                        <p class="text-xs text-gray-500">Desde esta fecha se cuentan los días que tarda cada área en dar su OK.</p>

                        <div class="text-sm">
                            <span class="block text-sm font-medium text-gray-700 mb-1">PDF del correo (opcional)</span>
                            @if ($pdfEnEdicion)
                                <span class="text-gray-700">Versión actual: {{ $pdfEnEdicion->file_name }}</span>
                                <button type="button" wire:click="quitarPdf('{{ $enEdicion }}')" wire:confirm="¿Quitar la versión actual de este PDF? Si había una anterior, vuelve a ser la actual."
                                        class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar esta versión</button>
                            @endif
                            <input type="file" wire:model="pdf" accept="application/pdf"
                                   class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                            @error('pdf') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            <p class="mt-1 text-xs text-gray-500">Solo PDF, hasta 10 MB. Subir uno nuevo no borra el anterior: queda como versión anterior.</p>
                        </div>
                    @else
                        <label class="inline-flex items-center text-sm text-gray-700">
                            <input type="checkbox" wire:model="requiere" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                            Se necesita este OK
                        </label>

                        @if ($enEdicion === 'legales')
                            @foreach ($pasosDeLegales as $paso)
                                <div class="rounded-md border border-gray-100 p-3">
                                    <x-seguimientooc.campo-fecha :modelo="$paso['fecha']" :label="$paso['label']" />
                                    <div class="text-sm mt-2">
                                        <span class="block text-xs font-medium text-gray-700 mb-1">PDF del correo (opcional)</span>
                                        @if ($paso['actual'])
                                            <span class="text-gray-700">Versión actual: {{ $paso['actual']->file_name }}</span>
                                            <button type="button" wire:click="quitarPdf('{{ $paso['bloque'] }}')" wire:confirm="¿Quitar la versión actual de este PDF? Si había una anterior, vuelve a ser la actual."
                                                    class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar esta versión</button>
                                        @endif
                                        <input type="file" wire:model="{{ $paso['campo'] }}" accept="application/pdf"
                                               class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                                        @error($paso['campo']) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @endforeach
                            <p class="text-xs text-gray-500">Dejá la fecha vacía si el OK todavía está pendiente. Desmarcá «Se necesita» si este OK no hace falta para esta OC. Cada PDF pesa hasta 10 MB; subir uno nuevo no borra el anterior.</p>
                        @else
                            <x-seguimientooc.campo-fecha modelo="fecha" label="Fecha del OK" />
                            @if ($enEdicion === 'rrhh')
                                <x-seguimientooc.campo-fecha modelo="fecha_limite_ingreso" label="Límite de ingreso a planta" />
                                <p class="text-xs text-gray-500">La fecha que avisa RRHH como tope para que el personal contratado por la OC entre a planta.</p>
                            @endif
                            <p class="text-xs text-gray-500">Dejá la fecha vacía si el OK todavía está pendiente. Desmarcá «Se necesita» si este OK no hace falta para esta OC.</p>

                            <div class="text-sm">
                                <span class="block text-sm font-medium text-gray-700 mb-1">PDF de la respuesta (opcional)</span>
                                @if ($pdfEnEdicion)
                                    <span class="text-gray-700">Versión actual: {{ $pdfEnEdicion->file_name }}</span>
                                    <button type="button" wire:click="quitarPdf('{{ $enEdicion }}')" wire:confirm="¿Quitar la versión actual de este PDF? Si había una anterior, vuelve a ser la actual."
                                            class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar esta versión</button>
                                @endif
                                <input type="file" wire:model="pdf" accept="application/pdf"
                                       class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                                @error('pdf') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-gray-500">Solo PDF, hasta 10 MB. Subir uno nuevo no borra el anterior: queda como versión anterior.</p>
                            </div>
                        @endif
                    @endif
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
