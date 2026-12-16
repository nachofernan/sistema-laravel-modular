<div>
@if($visible)
    @if($firma)
        <p class="flex items-center gap-1.5 text-xs text-gray-500">
            <svg class="h-4 w-4 text-green-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
            </svg>
            Revisión inicial completada por <strong class="font-semibold text-gray-700">{{ $firma->firmadoPor?->realname ?? '—' }}</strong>
            el {{ $firma->firmado_en->format('d/m/Y') }}
        </p>
    @else
        @php
            $tono = match (true) {
                $eliminacion !== null => ['caja' => 'border-gray-300 bg-gray-50', 'titulo' => 'text-gray-800', 'boton' => 'bg-gray-700 hover:bg-gray-800'],
                $errores > 0 => ['caja' => 'border-red-200 bg-red-50/70', 'titulo' => 'text-red-800', 'boton' => 'bg-red-600 hover:bg-red-700'],
                $pendientes > 0 => ['caja' => 'border-amber-200 bg-amber-50/70', 'titulo' => 'text-amber-900', 'boton' => 'bg-amber-600 hover:bg-amber-700'],
                default => ['caja' => 'border-green-200 bg-green-50/70', 'titulo' => 'text-green-800', 'boton' => 'bg-green-600 hover:bg-green-700'],
            };
            $resumen = match (true) {
                $eliminacion === 'enviada' => 'Propuesta de eliminación enviada a comité',
                $eliminacion === 'borrador' => 'Eliminación propuesta, todavía en borrador',
                $errores > 0 => $errores === 1 ? '1 cosa impide completarla' : "{$errores} cosas impiden completarla",
                $pendientes > 0 => $pendientes === 1 ? '1 advertencia para revisar' : "{$pendientes} advertencias para revisar",
                default => 'Lista para completar',
            };
            $hayAccionFinal = $puedeRevisar || $puedeFirmar || $puedeProponerEliminacion;
            // Cómo se ve cada estado del checklist: ícono, color y qué significa.
            $estados = [
                'error' => ['✕', 'bg-red-100 text-red-700', null],
                'advertencia' => ['!', 'bg-amber-100 text-amber-700', 'Puede estar bien: se acepta con un comentario al completar.'],
                'borrador' => ['✎', 'bg-indigo-100 text-indigo-700', null],
                'en_curso' => ['⧗', 'bg-sky-100 text-sky-700', 'El arreglo ya está enviado a comité: no bloquea.'],
                'listo' => ['✓', 'bg-green-100 text-green-700', null],
                'eliminacion' => ['–', 'bg-gray-200 text-gray-500', null],
            ];
            $resueltos = $items->whereIn('estado', ['borrador', 'en_curso', 'listo'])->count();
            $etiquetaFirma = $cambiosAValidar > 0
                ? "Enviar a comité y completar ({$cambiosAValidar} ".($cambiosAValidar === 1 ? 'cambio' : 'cambios').')'
                : 'Marcar revisión completa';
        @endphp

        {{-- El aviso de la ficha: una línea con el estado y la entrada al checklist (D-093). --}}
        <section class="rounded-2xl border {{ $tono['caja'] }} px-4 py-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
            <h2 class="text-sm {{ $tono['titulo'] }} min-w-0">
                <strong class="font-extrabold">Revisión inicial</strong> · {{ $resumen }}
            </h2>
            <div class="ml-auto flex items-center gap-3 text-[11px] text-gray-500">
                @if($revision?->revisado_en)
                    <span>Revisado por {{ $revision->revisadoPor?->realname ?? '—' }} el {{ $revision->revisado_en->format('d/m/Y') }}</span>
                @endif
                @if(Route::has('gestionriesgos.revision-inicial.index'))
                    <a href="{{ route('gestionriesgos.revision-inicial.index', $tipo !== 'riesgo' ? ['tipo' => $tipo] : []) }}"
                       class="font-bold hover:text-indigo-700">Ir a la revisión</a>
                @endif
                @unless($panelAbierto)
                    <button type="button" wire:click="abrirPanel"
                            class="text-xs font-bold text-white rounded-lg px-3 py-1.5 {{ $tono['boton'] }}">
                        {{ $items->isNotEmpty() ? 'Ver qué falta' : 'Completar la revisión' }}
                    </button>
                @endunless
            </div>
            @if($mensaje && ! $panelAbierto)
                <p class="w-full text-xs font-semibold text-green-700">{{ $mensaje }}</p>
            @endif
        </section>

        {{-- Checklist en un panel lateral: la ficha queda a la vista para arreglar al lado.
             Al abrirse corre el contenido con lg:pr-[24rem] (lo pone PendientesFicha::abrirPanel). --}}
        @if($panelAbierto)
            <aside class="fixed inset-y-0 right-0 z-40 w-full sm:w-[24rem] bg-white border-l border-gray-200 shadow-xl flex flex-col"
                   @keydown.escape.window="$wire.cerrarPanel()">
                <div class="px-5 pt-5 pb-4 border-b border-gray-100 shrink-0">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Revisión inicial</p>
                            <h3 class="text-base font-extrabold text-gray-900">
                                @if($eliminacion)
                                    Se propone eliminarlo
                                @elseif($items->isEmpty())
                                    No falta nada
                                @else
                                    {{ $resueltos }} de {{ $items->count() }} resueltos
                                @endif
                            </h3>
                        </div>
                        <button type="button" wire:click="cerrarPanel" class="text-gray-400 hover:text-gray-600" title="Cerrar">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    @if($eliminacion)
                        <div class="mt-3 rounded-lg bg-gray-100 px-3 py-2 text-[12px] leading-snug text-gray-700">
                            @if($eliminacion === 'enviada')
                                La propuesta espera al comité. Si la aprueba, el elemento se elimina y estos temas
                                dejan de importar; si la rechaza, hay que arreglarlos. Mientras tanto, la revisión se puede completar.
                            @else
                                La propuesta está en borrador.
                                {{ $puedeFirmar ? 'Se envía a comité cuando completes la revisión.' : 'La envía a comité el gerente al completar la revisión.' }}
                                Estos temas no se arreglan: dejan de importar si el elemento se elimina.
                            @endif
                        </div>
                    @elseif($items->isNotEmpty())
                        <div class="mt-3 h-1.5 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full rounded-full bg-green-500 transition-all" style="width: {{ round($resueltos / $items->count() * 100) }}%"></div>
                        </div>
                    @endif
                </div>

                <ol class="flex-1 overflow-y-auto divide-y divide-gray-100">
                    @foreach($items as $item)
                        @php
                            [$icono, $claseIcono, $nota] = $estados[$item['estado']];
                            [$bloque, $boton, $explicacion, $titulo] = $item['paso'];
                            $abierto = in_array($item['estado'], ['error', 'advertencia'], true);
                        @endphp
                        <li wire:key="item-{{ $item['codigo'] }}" class="px-5 py-3.5 {{ $abierto ? '' : 'bg-gray-50/60' }}">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 h-5 w-5 shrink-0 inline-flex items-center justify-center rounded-full text-[11px] font-extrabold {{ $claseIcono }}">{{ $icono }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold {{ match ($item['estado']) { 'listo' => 'text-gray-400 line-through', 'eliminacion' => 'text-gray-500', default => 'text-gray-900' } }}">
                                        {{ $titulo }}
                                        @if($item['estado'] === 'advertencia')
                                            <span class="ml-1 text-[10px] font-semibold text-amber-700">opcional</span>
                                        @endif
                                    </p>

                                    @if($abierto)
                                        <p class="mt-0.5 text-[13px] text-gray-700">{{ $item['mensaje'] }}</p>
                                        @if($explicacion)
                                            <p class="mt-1 text-[12px] leading-snug text-gray-500">{{ $explicacion }}</p>
                                        @endif
                                        @if($nota)
                                            <p class="mt-1 text-[11px] text-amber-700">{{ $nota }}</p>
                                        @endif

                                        {{-- Tareas del plan sin fecha o vencidas: cada una se abre editando (D-092). --}}
                                        @if(isset($tareasDelPaso[$item['codigo']]))
                                            <ul class="mt-2 space-y-1">
                                                @foreach($tareasDelPaso[$item['codigo']] as $tarea)
                                                    <li class="flex items-center justify-between gap-2 rounded-lg bg-gray-50 px-2.5 py-1.5">
                                                        <span class="min-w-0 truncate text-[12px] text-gray-800">{{ $tarea->nombre }}</span>
                                                        <button type="button" wire:click="abrirTarea({{ $tarea->id }})"
                                                                class="shrink-0 text-[11px] font-bold text-indigo-700 hover:underline">
                                                            {{ $item['codigo'] === 'tareas_sin_fecha' ? 'Cargar fecha' : 'Actualizar' }}
                                                        </button>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @elseif($item['codigo'] === 'sin_evaluacion')
                                            @if($puedeRecalcular)
                                                <a href="{{ route('gestionriesgos.riesgos.recalcular', $elemento) }}"
                                                   class="mt-2 inline-flex text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg px-3 py-1.5">Recalcular →</a>
                                            @else
                                                <p class="mt-1 text-[11px] text-gray-400">Lo recalcula quien gestiona el riesgo.</p>
                                            @endif
                                        @elseif($puedeArreglar)
                                            <button type="button" wire:click="arreglar('{{ $item['codigo'] }}')"
                                                    class="mt-2 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg px-3 py-1.5">{{ $boton }}</button>
                                        @else
                                            <a href="#{{ $bloque }}" class="mt-2 inline-flex text-xs font-bold text-gray-600 hover:text-indigo-700">Ver en la ficha ↓</a>
                                        @endif
                                    @elseif($item['estado'] === 'borrador')
                                        <p class="mt-0.5 text-[12px] text-indigo-700">
                                            Propuesto, todavía en borrador.
                                            {{ $puedeFirmar ? 'Se envía a comité cuando completes la revisión.' : 'Lo envía a comité el gerente al completar la revisión.' }}
                                        </p>
                                    @elseif($item['estado'] === 'en_curso')
                                        <p class="mt-0.5 text-[12px] text-sky-700">{{ $nota }}</p>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Al pie: completar (D-049, D-058), con la misma lógica de siempre. --}}
                <div class="border-t border-gray-200 px-5 py-4 shrink-0 bg-white">
                    @if($mensaje)
                        <p class="mb-2 text-xs font-semibold text-green-700">{{ $mensaje }}</p>
                    @endif
                    @error('revision')
                        <p class="mb-2 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror

                    @if(! $hayAccionFinal)
                        <p class="text-[12px] text-gray-500">La completa el gerente del área; el responsable o el coordinador la dejan revisada.</p>
                    @elseif($accion)
                        <label class="block text-[11px] font-semibold text-gray-600">
                            Comentario
                            @if($accion === 'firmar' && $advertencias > 0)
                                <span class="text-amber-700">(obligatorio: hay advertencias que se aceptan)</span>
                            @else
                                <span class="font-normal text-gray-400">(opcional)</span>
                            @endif
                        </label>
                        <textarea wire:model="comentario" rows="2"
                                  class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-400 focus:ring-indigo-200"></textarea>
                        @error('comentario')
                            <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                        @if($accion === 'firmar' && $cambiosAValidar > 0)
                            <p class="mt-1 text-[11px] text-gray-500">Se envían a comité los cambios propuestos y se marca la revisión completa, todo junto. Si no se puede completar, no se envía nada.</p>
                        @endif
                        <div class="mt-2 flex items-center justify-end gap-2">
                            <button type="button" wire:click="cancelar"
                                    class="text-xs font-semibold text-gray-500 hover:text-gray-800 px-2 py-1">Cancelar</button>
                            <button type="button" wire:click="{{ $accion === 'firmar' ? 'firmar' : 'marcarRevisado' }}" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg px-3 py-1.5">
                                <x-gestionriesgos.spinner class="h-3.5 w-3.5" wire:loading wire:target="firmar,marcarRevisado" />
                                Confirmar
                            </button>
                        </div>
                    @else
                        @if($puedeFirmar && $errores > 0)
                            <p class="mb-2 text-[11px] text-red-700">{{ $puedeProponerEliminacion ? 'Arreglá los errores o proponé eliminarlo para poder completar la revisión.' : 'Arreglá los errores para poder completar la revisión.' }}</p>
                        @endif
                        <div class="flex flex-col gap-2">
                            @if($puedeFirmar)
                                @if($errores > 0)
                                    <button type="button" disabled
                                            class="w-full text-sm font-bold text-white bg-gray-300 rounded-lg px-3 py-2 cursor-not-allowed">{{ $etiquetaFirma }}</button>
                                @else
                                    <button type="button" wire:click="abrir('firmar')"
                                            class="w-full text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg px-3 py-2">{{ $etiquetaFirma }}</button>
                                @endif
                            @endif
                            @if($puedeRevisar)
                                <button type="button" wire:click="abrir('revisar')"
                                        class="w-full text-sm font-bold text-indigo-700 bg-white border border-indigo-200 hover:bg-indigo-50 rounded-lg px-3 py-2">Marcar revisado</button>
                            @endif
                            {{-- La otra salida de la revisión (D-058): proponer el borrado deja todo en curso. --}}
                            @if($puedeProponerEliminacion)
                                <button type="button" x-on:click="$dispatch('abrir-eliminacion')"
                                        class="text-xs font-bold text-red-700 hover:underline self-center">Proponer eliminación</button>
                            @endif
                        </div>
                    @endif
                </div>
            </aside>
        @endif

        {{-- Marca los bloques de la ficha con algo abierto (por su id de ancla).
             Mientras un bloque se edita, manda su propio borde. --}}
        @if($marcas->isNotEmpty() || $faltaRecalcular)
            <style>
                @foreach($marcas as $ancla => $marca)
                    #{{ $ancla }}:not([data-editando]) {
                        border-color: {{ $marca === 'error' ? '#fca5a5' : '#fcd34d' }};
                        box-shadow: 0 0 0 4px {{ $marca === 'error' ? '#fef2f2' : '#fffbeb' }};
                    }
                @endforeach
                @if($faltaRecalcular)
                    #valor [data-revision-recalcular] { display: block; }
                @endif
            </style>
        @endif
    @endif
@endif
</div>
