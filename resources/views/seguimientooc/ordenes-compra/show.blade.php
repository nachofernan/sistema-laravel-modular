@php
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $siNo = fn ($v) => $v === null ? '—' : ($v ? 'Sí' : 'No');
    $esMaterial = $oc->tipo === 'material';
@endphp
<x-app-layout>
    <x-page-header title="OC {{ $oc->numero_oc ?? 'sin número' }}">
        <x-slot:actions>
            <a href="{{ route('seguimientooc.ordenes-compra.index') }}"
               class="px-3 py-1.5 bg-gray-500 hover:bg-gray-600 text-white text-sm rounded-md transition-colors">
                Volver al Listado
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="w-full max-w-5xl mx-auto space-y-6">

        <!-- Datos generales -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Datos generales</h2>
                @can('SeguimientoOC/OC/Editar')
                    <a href="{{ route('seguimientooc.ordenes-compra.edit', $oc->id) }}" class="text-sm text-blue-600 hover:text-blue-800 transition-colors">Editar</a>
                @endcan
            </div>
            <dl class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-4 text-sm">
                <div><dt class="text-gray-500">Número de OC</dt><dd class="font-medium text-gray-900">{{ $oc->numero_oc ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Tipo</dt><dd class="font-medium text-gray-900">{{ $oc->tipo ? ucfirst($oc->tipo) : '—' }}</dd></div>
                <div><dt class="text-gray-500">Entrega a cargo de</dt><dd class="font-medium text-gray-900">{{ $oc->entrega_a_cargo_de ? ucfirst($oc->entrega_a_cargo_de) : '—' }}</dd></div>
                <div class="md:col-span-2"><dt class="text-gray-500">Proveedor</dt><dd class="font-medium text-gray-900">{{ $oc->proveedor?->razonsocial ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Sedes</dt><dd class="font-medium text-gray-900">{{ $sedes->pluck('nombre')->implode(', ') ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Área</dt><dd class="font-medium text-gray-900">{{ $oc->area?->nombre ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Cargada por</dt><dd class="font-medium text-gray-900">{{ $oc->creador?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Fecha de carga</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->created_at) }}</dd></div>
            </dl>
        </div>

        <!-- Fechas -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Fechas</h2>
            <dl class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-4 text-sm">
                <div><dt class="text-gray-500">OC suscripta</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_oc_suscripta) }}</dd></div>
                @unless ($esMaterial)
                    <div><dt class="text-gray-500">Inicio de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_inicio_obra) }}</dd></div>
                    <div><dt class="text-gray-500">Fin de obra (según OC)</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_obra) }}</dd></div>
                    <div><dt class="text-gray-500">Fin real de obra</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->fecha_fin_real_obra) }}</dd></div>
                @endunless
            </dl>
        </div>

        @unless ($esMaterial)
            <!-- OK de las áreas -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-1">Documentación y OK de las áreas</h2>
                <p class="text-sm text-gray-500 mb-4">Pedido de documentación al proveedor: <span class="font-medium text-gray-900">{{ $fecha($oc->fecha_pedido_documentacion) }}</span></p>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    @foreach (['RRHH' => $oc->fecha_ok_rrhh, 'Seguridad e Higiene' => $oc->fecha_ok_seh, 'Medio Ambiente' => $oc->fecha_ok_ma, 'Tesorería' => $oc->fecha_ok_tesoreria, 'Legales' => $oc->fecha_ok_legales] as $area => $f)
                        <div class="rounded-md border p-3 {{ $f ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50' }}">
                            <div class="text-xs text-gray-500">{{ $area }}</div>
                            <div class="text-sm font-medium {{ $f ? 'text-green-800' : 'text-gray-500' }}">{{ $f ? 'OK '.$fecha($f) : 'Pendiente' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Póliza de garantía de adjudicación -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Póliza de garantía de adjudicación</h2>
                <dl class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-4 text-sm">
                    <div><dt class="text-gray-500">Requerida</dt><dd class="font-medium text-gray-900">{{ $siNo($oc->poliza_adjudicacion) }}</dd></div>
                    <div><dt class="text-gray-500">Número</dt><dd class="font-medium text-gray-900">{{ $oc->poliza_adjudicacion_numero ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Fecha</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_adjudicacion_fecha) }}</dd></div>
                    <div><dt class="text-gray-500">Vencimiento</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_adjudicacion_vencimiento) }}</dd></div>
                    <div class="md:col-span-4"><dt class="text-gray-500">Observaciones</dt><dd class="text-gray-900">{{ $oc->poliza_adjudicacion_observaciones ?? '—' }}</dd></div>
                </dl>
            </div>

            <!-- Póliza de fondo de reparo -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Póliza de garantía de fondo de reparo</h2>
                <dl class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-4 text-sm">
                    <div><dt class="text-gray-500">Requerida</dt><dd class="font-medium text-gray-900">{{ $siNo($oc->poliza_reparo) }}</dd></div>
                    <div><dt class="text-gray-500">Número</dt><dd class="font-medium text-gray-900">{{ $oc->poliza_reparo_numero ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Fecha</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_fecha) }}</dd></div>
                    <div><dt class="text-gray-500">Fecha en que se debe devolver</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_fecha_devolucion) }}</dd></div>
                    <div><dt class="text-gray-500">Devolución confirmada por el proveedor</dt><dd class="font-medium text-gray-900">{{ $fecha($oc->poliza_reparo_devolucion_ok_proveedor) }}</dd></div>
                    <div class="md:col-span-3"><dt class="text-gray-500">Observaciones</dt><dd class="text-gray-900">{{ $oc->poliza_reparo_observaciones ?? '—' }}</dd></div>
                </dl>
            </div>
        @endunless

        @if ($esMaterial || $oc->poliza_anticipo !== null)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Póliza de anticipo financiero</h2>
                <p class="text-sm font-medium text-gray-900">{{ $siNo($oc->poliza_anticipo) }}</p>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Observaciones</h2>
            <p class="text-sm text-gray-900">{{ $oc->observaciones ?? '—' }}</p>
        </div>

        <!-- Historial de cambios -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Historial de cambios</h2>
            @forelse ($historial as $cambio)
                <div class="py-2 border-b border-gray-100 last:border-0 text-sm">
                    <div class="text-gray-500">
                        {{ $cambio->created_at->format('d/m/Y H:i') }} · {{ $usuarios[$cambio->user_id]->name ?? 'Sin usuario' }}
                    </div>
                    <div class="text-gray-900">
                        <span class="font-medium">{{ $cambio->etiqueta() }}:</span>
                        <span class="text-gray-500">{{ $cambio->antes ?? 'vacío' }}</span>
                        →
                        <span class="font-medium">{{ $cambio->despues ?? 'vacío' }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Todavía no hay cambios registrados.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
