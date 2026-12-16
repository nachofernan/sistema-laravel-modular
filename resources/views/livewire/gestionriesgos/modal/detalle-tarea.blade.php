<div>
@if($abierto && $tarea)
@php
    $tareaVencida = $tarea->fecha && $tarea->fecha->lt(now()->startOfDay()) && $tarea->porcentaje_avance < 100;
    // En la carga inicial muchas tareas repiten el nombre como descripción: no se muestra dos veces.
    $descripcion = trim((string) $tarea->descripcion) !== trim($tarea->nombre) ? $tarea->descripcion : null;
@endphp
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
     wire:click.self="cerrar"
     @keydown.escape.window="$wire.cerrar()">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">

        {{-- Encabezado: qué es y cómo está, en dos líneas. --}}
        <div class="px-6 pt-5 pb-4 border-b border-gray-100 flex items-start gap-4 shrink-0">
            <div class="flex-1 min-w-0">
                <p class="text-[11px] text-gray-400 font-medium uppercase tracking-wide mb-0.5">Tarea</p>
                <h3 class="text-base font-extrabold leading-snug line-clamp-3 {{ $tareaVencida ? 'text-red-700' : 'text-gray-900' }}">{{ $tarea->nombre }}</h3>
                @if($descripcion)
                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $descripcion }}</p>
                @endif
                <div class="flex items-center gap-x-2 gap-y-1 mt-2 flex-wrap text-[12px] text-gray-500">
                    <x-gestionriesgos.estado-badge :estado="$tarea->estado" size="xs" />
                    <x-gestionriesgos.interno-badge :activo="$tarea->interno ?? false" size="xs" />
                    @if($tarea->area) <span>{{ $tarea->area->nombre }}</span> @endif
                    @if($tarea->user) <span>· {{ $tarea->user->realname }}</span> @endif
                    <span>·
                        @if($tarea->fecha)
                            <span class="{{ $tareaVencida ? 'font-bold text-red-600' : 'text-gray-700' }}">{{ $tarea->fecha->format('d/m/Y') }}{{ $tareaVencida ? ' · vencida' : '' }}</span>
                        @else
                            <span class="font-bold text-amber-700">Sin fecha</span>
                        @endif
                    </span>
                    <span>· Avance <strong class="{{ $tarea->porcentaje_avance === 100 ? 'text-green-700' : 'text-gray-800' }}">{{ $tarea->porcentaje_avance }}%</strong></span>
                </div>
            </div>
            <button wire:click="cerrar" class="text-gray-400 hover:text-gray-600 transition-colors shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Lo que está pasando y qué hacer: la FichaTarea compacta (D-092), el mismo
             componente de la página, con su aviso, sus propuestas y la edición. La clave
             cambia en cada apertura para que el foco 'editar' se aplique de nuevo. --}}
        <div class="overflow-y-auto flex-1 px-6 py-4 space-y-4">
            @livewire('gestion-riesgos.tarea.show.ficha-tarea', ['tarea' => $tarea, 'editar' => $foco === 'editar', 'compacto' => true], key('modal-ficha-'.$tarea->id.'-'.$apertura))

            @if($tarea->planesAccion->isNotEmpty())
                <div class="text-[12px] text-gray-500 space-y-1">
                    @foreach($tarea->planesAccion as $plan)
                        <p class="flex items-center gap-1.5 min-w-0">
                            <span class="shrink-0">Plan:</span>
                            <x-gestionriesgos.estado-punto :estado="$plan->estado" soloPunto size="sm" />
                            <span class="truncate text-gray-700">{{ $plan->nombre }}</span>
                        </p>
                    @endforeach
                </div>
            @endif
        </div>

        @can('view', $tarea)
        <div class="px-6 py-3 border-t border-gray-100 flex justify-end shrink-0">
            <a href="{{ route('gestionriesgos.tareas.show', $tarea) }}"
               class="inline-flex items-center gap-1.5 text-sm font-bold text-teal-700 hover:text-teal-800">
                Ver tarea completa
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
        @endcan

    </div>
</div>
@endif
</div>
