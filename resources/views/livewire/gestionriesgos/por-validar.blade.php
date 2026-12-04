<div>
    @if($modo)
        @php
            $btnChico = 'shrink-0 text-[11px] font-bold px-2.5 py-1 rounded-lg text-blue-700 bg-blue-50 hover:bg-blue-100 disabled:opacity-60';
            $etiquetaTipo = ['objetivo' => 'Objetivo', 'control' => 'Control', 'plan' => 'Plan', 'tarea' => 'Tarea'];
        @endphp
        <section id="por-validar" class="bg-white rounded-2xl border border-blue-200 shadow-sm overflow-hidden">
            <header class="px-4 pt-4 pb-2 flex items-center gap-2">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-60 animate-ping"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                </span>
                <h2 class="text-[13px] font-extrabold text-gray-900 tracking-tight">Por validar</h2>
            </header>

            @if($aviso)
                <p class="mx-4 mb-2 text-xs text-green-700 bg-green-50 rounded-lg px-3 py-2">{{ $aviso }}</p>
            @endif

            @if($modo === 'entidad')
                <div class="px-4 pb-4 space-y-3">
                    <p class="text-sm text-gray-700">
                        Validá {{ $sustantivo }} para enviar{{ $femenino ? 'la' : 'lo' }} al comité{{ $acompanan->isNotEmpty() ? ' con estos elementos:' : '.' }}
                    </p>

                    @if($acompanan->isNotEmpty())
                        <ul class="space-y-1">
                            @foreach($acompanan as $item)
                                <li class="flex items-center gap-2 text-xs text-gray-700" wire:key="acompana-{{ $item['tipo'] }}-{{ $item['id'] }}">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $etiquetaTipo[$item['tipo']] ?? $item['tipo'] }}</span>
                                    <span class="truncate">{{ $item['nombre'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @foreach($impedimentos as $impedimento)
                        <p class="text-xs text-red-700 bg-red-50 rounded-lg px-3 py-2">{{ $impedimento }}</p>
                    @endforeach

                    <div class="flex justify-end">
                        <button type="button"
                                onclick="Livewire.dispatch('abrir-validacion-cascada', { tipo: '{{ $modelType }}', id: {{ $modelId }}, accion: 'validar' })"
                                class="px-3 py-1.5 text-xs font-bold rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                            Validar
                        </button>
                    </div>
                </div>
            @else
                <div class="px-4 pb-4 space-y-3">
                    <p class="text-sm text-gray-700">
                        @if($aprobada)
                            Validá {{ $sustantivo }} {{ $femenino ? 'actualizada' : 'actualizado' }} para enviar{{ $femenino ? 'la' : 'lo' }} al comité con estos cambios:
                        @else
                            Validá estos cambios para que el comité los vea en {{ $sustantivo }}:
                        @endif
                    </p>

                    <ul class="divide-y divide-gray-100 border-y border-gray-100">
                        @foreach($propuestas as $propuesta)
                            <li class="py-2 flex items-start gap-2" wire:key="propuesta-{{ $propuesta->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-gray-800">
                                        {{ $propuesta->esEliminacion() ? 'Eliminación' : $propuesta->mensaje }}
                                    </p>
                                    @foreach($propuesta->lineasDeCambio() as $linea)
                                        <p class="text-[11px] text-gray-500 truncate" title="{{ $linea }}">{{ $linea }}</p>
                                    @endforeach
                                    <p class="text-[10px] text-gray-400">{{ $propuesta->user?->realname }}</p>
                                </div>
                                <button type="button" wire:click="validarPropuesta({{ $propuesta->id }})"
                                        wire:loading.attr="disabled" class="{{ $btnChico }}">
                                    Validar
                                </button>
                            </li>
                        @endforeach

                        @foreach($elementos as $elemento)
                            <li class="py-2 flex items-start gap-2" wire:key="elemento-{{ $elemento['tipo'] }}-{{ $elemento['modelo']->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-gray-800">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $etiquetaTipo[$elemento['tipo']] }} nuevo</span>
                                        {{ $elemento['modelo']->nombre }}
                                    </p>
                                    @if($elemento['motivo'])
                                        <p class="text-[11px] text-amber-700">{{ $elemento['motivo'] }}</p>
                                    @endif
                                </div>
                                @unless($elemento['motivo'])
                                    <button type="button" wire:click="validarElemento('{{ $elemento['tipo'] }}', {{ $elemento['modelo']->id }})"
                                            wire:loading.attr="disabled" class="{{ $btnChico }}">
                                        Validar
                                    </button>
                                @endunless
                            </li>
                        @endforeach
                    </ul>

                    <div class="flex justify-end">
                        <button type="button" wire:click="validarTodo" wire:loading.attr="disabled"
                                wire:confirm="¿Validar todos estos cambios y enviarlos al comité?"
                                class="px-3 py-1.5 text-xs font-bold rounded-lg text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-60">
                            Validar todo
                        </button>
                    </div>
                </div>
            @endif
        </section>
    @endif
</div>
