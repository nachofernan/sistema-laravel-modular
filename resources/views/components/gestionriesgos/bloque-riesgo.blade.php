{{--
    Contenedor común de los bloques de las pantallas de detalle (Ficha, Objetivos, Controles,
    Planes, Tareas). Arriba lo vigente (slot por defecto); abajo, aparte y en ámbar punteado,
    lo que está en propuesta y todavía no forma parte del elemento (slot `propuestas`).
    Mientras se edita (D-067), el slot por defecto, la franja de qué va a pasar al guardar
    según `modo` ('directo' | 'propuesta') y el pie se muestran en un modal; la tarjeta queda
    marcada como «en edición». El modal se cierra con `cancelar` (método del componente,
    por defecto cancelarEdicion) o al guardar; un click afuera no lo cierra.
    `sujeto` nombra la entidad en los textos ('riesgo' | 'control' | 'objetivo' | 'plan' | 'tarea').
    Slots: accion (botón del encabezado), pie (barra de edición), propuestas, ayuda (debajo
    del formulario en el modal: vista previa, referencias).
--}}
@props([
    'ancla',
    'titulo',
    'contador' => null,
    'subtitulo' => null,
    'modo' => null,
    'editando' => false,
    'hayPropuestas' => false,
    'compacto' => false,
    'sujeto' => 'riesgo',
    'cancelar' => 'cancelarEdicion',
])
@php
    [$al, $del] = $sujeto === 'tarea' ? ['a la tarea', 'de la tarea'] : ["al {$sujeto}", "del {$sujeto}"];
    $borde = match (true) {
        $editando && $modo === 'directo' => 'border-indigo-300 ring-4 ring-indigo-50',
        $editando => 'border-amber-300 ring-4 ring-amber-50',
        default => 'border-gray-200',
    };
    $pad = $compacto ? 'px-4' : 'px-5';
@endphp
<section id="{{ $ancla }}" @if($editando) data-editando @endif class="scroll-mt-24 bg-white rounded-2xl border shadow-sm transition-shadow {{ $borde }}">

    <header class="{{ $pad }} pt-4 pb-3 flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h2 class="text-[13px] font-extrabold text-gray-900 tracking-tight">{{ $titulo }}</h2>
                @if(!is_null($contador))
                    <span class="text-[11px] font-bold text-gray-500 bg-gray-100 rounded-full px-2 py-0.5 tabular-nums">{{ $contador }}</span>
                @endif
            </div>
            @if($subtitulo)
                <p class="text-xs text-gray-500 mt-0.5">{{ $subtitulo }}</p>
            @endif
        </div>
        @isset($accion)
            <div class="shrink-0 flex items-center gap-2">{{ $accion }}</div>
        @endisset
    </header>

    @if($editando)
        <div class="{{ $pad }} pb-4">
            <p class="flex items-center gap-2 rounded-xl border border-dashed px-3 py-2 text-xs
                      {{ $modo === 'directo' ? 'border-indigo-200 bg-indigo-50/60 text-indigo-800' : 'border-amber-200 bg-amber-50/60 text-amber-900' }}">
                <svg class="h-4 w-4 shrink-0 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 14.5H9V11z"/></svg>
                Editando en la ventana abierta: todavía no se guardó nada.
            </p>
        </div>

        <div class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4 sm:p-8"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-xl border {{ $borde }}">
                <div class="{{ $pad }} pt-4 pb-3 flex items-start justify-between gap-3 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="text-base font-extrabold text-gray-900 tracking-tight">{{ $titulo }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $modo === 'directo' ? 'Editar' : 'Proponer cambio' }}</p>
                    </div>
                    <button type="button" wire:click="{{ $cancelar }}" class="text-gray-400 hover:text-gray-600" title="Cerrar sin guardar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                @if($modo)
                    <div class="{{ $compacto ? 'mx-4' : 'mx-5' }} mt-4 flex items-start gap-2 rounded-xl px-3 py-2 text-xs leading-5
                                {{ $modo === 'directo' ? 'bg-indigo-50 text-indigo-800' : 'bg-amber-50 text-amber-900' }}">
                        <svg class="h-4 w-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>
                            @if($modo === 'directo')
                                Los cambios se aplican {{ $al }} en cuanto guardes.
                            @else
                                Vas a armar una <strong>propuesta</strong>: lo vigente no cambia hasta que se envíe a comité.
                            @endif
                        </span>
                    </div>
                @endif

                <div class="{{ $pad }} py-4 space-y-2">
                    {{ $slot }}
                </div>

                @isset($ayuda)
                    <div class="{{ $pad }} pb-4">{{ $ayuda }}</div>
                @endisset

                @isset($pie)
                    <div class="{{ $pad }} py-3 border-t border-gray-100 bg-gray-50/70 rounded-b-2xl">{{ $pie }}</div>
                @endisset
            </div>
        </div>
    @else
        <div class="{{ $pad }} pb-4 space-y-2">
            {{ $slot }}
        </div>
    @endif

    @isset($propuestas)
        @if($hayPropuestas)
            {{-- Sin overflow-hidden en el section (cortaba el popover del comité): las esquinas se redondean acá. --}}
            <div class="last:rounded-b-2xl border-t-2 border-dashed border-amber-200 bg-[repeating-linear-gradient(135deg,rgba(254,243,199,0.35)_0_10px,rgba(255,251,235,0.6)_10px_20px)] {{ $pad }} py-3 space-y-2">
                <p class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-widest text-amber-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    En propuesta · todavía no forma parte {{ $del }}
                </p>
                {{ $propuestas }}
            </div>
        @endif
    @endisset
</section>
