{{--
    Partial reutilizable: botones de transición de estado.
    El badge de estado NO va acá — vive junto al título de cada vista show.
    Variables esperadas: $routePrefix (ej. 'riesgos'), $item (el modelo instance)
--}}
@php
    $modelTipo = match($routePrefix ?? '') {
        'riesgos'   => 'riesgo',
        'planes'    => 'plan',
        'objetivos' => 'objetivo',
        'controles' => 'control',
        'tareas'    => 'tarea',
        default     => null,
    };
    // Estilo compartido de los botones para que todos tengan el mismo peso visual.
    $btn = 'px-3 py-1.5 text-sm rounded-md transition-colors';
@endphp

@can('validar', $item)
    @if($modelTipo)
        <button type="button"
                onclick="Livewire.dispatch('abrir-validacion-cascada', { tipo: '{{ $modelTipo }}', id: {{ $item->id }}, accion: 'validar' })"
                class="{{ $btn }} bg-blue-500 hover:bg-blue-600 text-white">
            Enviar a comité
        </button>
    @else
        <form action="{{ route('gestionriesgos.' . $routePrefix . '.validar', $item) }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="{{ $btn }} bg-blue-500 hover:bg-blue-600 text-white">
                Enviar a comité
            </button>
        </form>
    @endif
@endcan

@can('aprobar', $item)
    @if($modelTipo)
        <button type="button"
                onclick="Livewire.dispatch('abrir-validacion-cascada', { tipo: '{{ $modelTipo }}', id: {{ $item->id }}, accion: 'aprobar' })"
                class="{{ $btn }} bg-green-500 hover:bg-green-600 text-white">
            Aprobar
        </button>
    @else
        <form action="{{ route('gestionriesgos.' . $routePrefix . '.aprobar', $item) }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="{{ $btn }} bg-green-500 hover:bg-green-600 text-white">
                Aprobar
            </button>
        </form>
    @endif
@endcan

{{-- Gerente sobre un borrador, o comité sobre lo validado (D-031); el comité elige reunión y destino (D-083). --}}
@can('rechazar', $item)
    <x-gestionriesgos.boton-rechazar :url="route('gestionriesgos.' . $routePrefix . '.rechazar', $item)"
        :comite="$item->estado?->nombre === 'validado'"
        :clase="$btn . ' bg-red-500 hover:bg-red-600 text-white'" />
@endcan

{{-- Quien lo envió lo puede retirar del comité antes de la reunión: vuelve a borrador (D-083). --}}
@can('cancelarEnvio', $item)
    <form action="{{ route('gestionriesgos.' . $routePrefix . '.cancelar-envio', $item) }}" method="POST" class="inline"
          onsubmit="return confirm('¿Cancelar el envío a comité? Vuelve a borrador.')">
        @csrf
        <button type="submit" class="{{ $btn }} bg-gray-100 hover:bg-gray-200 text-gray-700">
            Cancelar envío
        </button>
    </form>
@endcan
