@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $areas = \App\Models\SeguimientoOC\OrdenCompra::AREAS_OK;

    $alerta = $oc->alerta();
    $pendientes = $oc->okPendientes();
    $requeridos = collect(array_keys($areas))->filter(fn ($clave) => $oc->{"requiere_ok_$clave"})->count();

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
@endphp
<x-seguimientooc.tarjeta titulo="Documentación y OK de las áreas" :componente="$this->getId()" editable>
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

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @foreach ($areas as $clave => $nombre)
            @php
                $f = $oc->{"fecha_ok_$clave"};
                $necesita = $oc->{"requiere_ok_$clave"};
                $pdf = $oc->okArchivo($clave);
            @endphp
            @if ($f)
                <div class="rounded-md border p-3 border-green-200 bg-green-50">
                    <div class="text-xs text-gray-600">{{ $nombre }}</div>
                    <div class="mt-1 flex items-center gap-1 text-sm font-semibold text-green-800">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        OK {{ $fecha($f) }}
                    </div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                </div>
            @elseif (! $necesita)
                <div class="rounded-md border border-dashed p-3 border-gray-200 bg-white">
                    <div class="text-xs text-gray-400">{{ $nombre }}</div>
                    <div class="mt-1 text-sm text-gray-400">No aplica</div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                </div>
            @else
                <div class="rounded-md border p-3 {{ $cajaPendiente[0] }}">
                    <div class="text-xs text-gray-600">{{ $nombre }}</div>
                    <div class="mt-1 text-sm font-semibold {{ $cajaPendiente[1] }}">Pendiente</div>
                    @include('seguimientooc.ordenes-compra._ok-pdf')
                    @can('SeguimientoOC/OC/Editar')
                        <button type="button" wire:click="abrirSolicitud('{{ $clave }}')"
                                class="mt-2 px-2 py-1 text-xs font-medium text-blue-700 bg-white border border-blue-200 rounded-md hover:bg-blue-50 transition-colors">Solicitar OK</button>
                    @endcan
                </div>
            @endif
        @endforeach
    </div>

    <p class="mt-4 text-xs text-gray-500">
        Pedido de documentación al proveedor:
        <span class="font-medium {{ $oc->fecha_pedido_documentacion ? 'text-gray-900' : 'text-gray-300' }}">{{ $fecha($oc->fecha_pedido_documentacion) }}</span>
    </p>

    @can('SeguimientoOC/OC/Editar')
        <x-dialog-modal wire:model="open" maxWidth="lg">
            <x-slot name="title">Editar documentación y OK de las áreas</x-slot>

            <x-slot name="content">
                <div class="space-y-4">
                    <x-seguimientooc.campo-fecha modelo="fecha_pedido_documentacion" label="Pedido de documentación al proveedor" />

                    <div class="space-y-3">
                        @foreach ($areas as $clave => $nombre)
                            @php $pdf = $oc->okArchivo($clave); @endphp
                            <div class="rounded-md border border-gray-200 p-3">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                    <x-seguimientooc.campo-fecha :modelo="'fecha_ok_'.$clave" :label="'OK de '.$nombre" />
                                    <label class="inline-flex items-center text-sm text-gray-700 pb-2">
                                        <input type="checkbox" wire:model="requiere_ok_{{ $clave }}"
                                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                                        Se necesita este OK
                                    </label>
                                </div>
                                <div class="mt-2 text-sm">
                                    @if ($pdf)
                                        <span class="text-gray-700">{{ $pdf->file_name }}</span>
                                        <button type="button" wire:click="quitarPdf('{{ $clave }}')" wire:confirm="¿Quitar el PDF del OK de {{ $nombre }}?"
                                                class="ml-2 text-red-600 hover:text-red-800 transition-colors">Quitar</button>
                                    @endif
                                    <input type="file" wire:model="pdfs.{{ $clave }}" accept="application/pdf"
                                           class="mt-1 block text-xs text-gray-700 file:mr-3 file:px-2 file:py-1 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                                    @error("pdfs.$clave") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">Dejá la fecha vacía si el OK todavía está pendiente. Desmarcá «Se necesita» si este OK no hace falta para esta OC. Podés adjuntar un PDF por área (opcional, hasta 10 MB).</p>
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal />
            </x-slot>
        </x-dialog-modal>

        <x-dialog-modal wire:model="solicitudAbierta" maxWidth="md">
            <x-slot name="title">Solicitar el OK de {{ $areas[$solicitudArea] ?? '' }}</x-slot>

            <x-slot name="content">
                <div class="space-y-3">
                    <label for="solicitudEmail" class="block text-sm font-medium text-gray-700">Mail de destino</label>
                    <input type="email" id="solicitudEmail" wire:model="solicitudEmail" wire:keydown.enter="enviarSolicitud"
                           class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                    @error('solicitudEmail') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-500">Se envía un aviso «se solicita el OK» con los datos de la OC y un link para verla.</p>
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-seguimientooc.pie-modal cerrar="solicitudAbierta" accion="enviarSolicitud" texto="Enviar" />
            </x-slot>
        </x-dialog-modal>
    @endcan
</x-seguimientooc.tarjeta>
