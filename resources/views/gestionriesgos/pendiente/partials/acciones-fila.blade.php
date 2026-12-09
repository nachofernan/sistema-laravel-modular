{{--
    Botones de una fila de Pendientes (aprobar/enviar a comité y rechazar), compartidos con el
    orden del día de la reunión en curso (D-084). Variables: $detalle (payload de
    PendientesService, con puede_* resueltos) y, opcional, $reunionId: la reunión que llega
    preseleccionada a los modales y al rechazo. Vive dentro de un x-data con `procesados`.
--}}
@php
    $reunionId = $reunionId ?? null;
    $clave = $detalle['clave'];
    $accion = $detalle['accion'];
    $esBaja = $detalle['naturaleza'] === 'baja';
    $etiquetaAccion = $accion === 'validar'
        ? ($esBaja ? 'Enviar baja a comité' : 'Enviar a comité')
        : 'Aprobar'.($esBaja ? ' baja' : '');
    $claseAccion = match (true) {
        $esBaja => 'bg-rose-600 text-white hover:bg-rose-700',
        $accion === 'validar' => 'bg-blue-50 text-blue-700 hover:bg-blue-100',
        default => 'bg-green-50 text-green-700 hover:bg-green-100',
    };
    $reunionJs = $reunionId ? ", reunionId: {$reunionId}" : '';
    $abrirAccion = $detalle['modo'] === 'propuesta'
        ? "Livewire.dispatch('abrir-accion-actualizacion', { actualizacionId: {$detalle['id']}, accion: '{$accion}'{$reunionJs} })"
        : "Livewire.dispatch('abrir-validacion-cascada', { tipo: '{$detalle['tipo']}', id: {$detalle['id']}, accion: '{$accion}', sinRedireccion: true{$reunionJs} })";
    // Rechazar una baja es conservar el elemento: no va en rojo.
    $claseRechazar = $esBaja
        ? 'px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-lg hover:bg-gray-200 transition-colors'
        : 'px-3 py-1 bg-red-50 text-red-700 text-xs font-bold rounded-lg hover:bg-red-100 transition-colors';
@endphp
<div class="flex items-center gap-2 shrink-0 pt-0.5">
    <span x-show="procesados.includes('{{ $clave }}')" x-cloak class="text-xs font-bold text-green-600">Hecho ✓</span>

    <template x-if="!procesados.includes('{{ $clave }}')">
        <div class="flex items-center gap-2">
            @if($detalle['puede_accion'])
                <button type="button" onclick="{{ $abrirAccion }}"
                        class="px-3 py-1 {{ $claseAccion }} text-xs font-bold rounded-lg transition-colors">
                    {{ $etiquetaAccion }}
                </button>
            @endif
            @if($detalle['puede_rechazar'])
                @if($detalle['modo'] === 'propuesta')
                    <button type="button"
                            onclick="Livewire.dispatch('abrir-accion-actualizacion', { actualizacionId: {{ $detalle['id'] }}, accion: 'rechazar'{{ $reunionJs }} })"
                            class="{{ $claseRechazar }}">
                        Rechazar
                    </button>
                @else
                    <x-gestionriesgos.boton-rechazar :url="$detalle['url_rechazar']" :comite="$accion === 'aprobar'" :reunion-id="$reunionId" :clase="$claseRechazar" />
                @endif
            @endif
        </div>
    </template>
</div>
