<section id="area" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    @php
        $input = 'w-full border-gray-200 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500';
        $label = 'block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1';
        $esPropuesta = $modo !== 'directo';
    @endphp

    <div class="px-4 pt-4 pb-1 flex items-center justify-between gap-2">
        <h2 class="text-[13px] font-extrabold text-gray-900 tracking-tight">Área y gerencia</h2>
        @if($puedeCambiar)
            <button type="button" wire:click="abrir"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-colors {{ $esPropuesta ? 'text-amber-700 bg-amber-50 hover:bg-amber-100' : 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100' }}">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                {{ $esPropuesta ? 'Proponer cambio' : 'Cambiar' }}
            </button>
        @endif
    </div>

    <dl class="mx-4 mt-3 mb-4 text-sm divide-y divide-gray-100">
        <div class="flex items-center justify-between gap-3 py-1.5">
            <dt class="text-gray-500">Área</dt>
            <dd class="text-gray-800 truncate">{{ $entidad->area->nombre ?? '—' }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 py-1.5">
            <dt class="text-gray-500">Gerencia</dt>
            <dd class="text-gray-800 truncate">{{ $gerencia?->nombre ?? '—' }}</dd>
        </div>
        @if($cambiaResponsable)
            <div class="flex items-center justify-between gap-3 py-1.5">
                <dt class="text-gray-500">Responsable</dt>
                <dd class="text-gray-800 truncate">{{ $entidad->user->realname ?? 'Sin asignar' }}</dd>
            </div>
        @else
            <div class="flex items-center justify-between gap-3 py-1.5">
                <dt class="text-gray-500">Registrado por</dt>
                <dd class="text-gray-800 truncate">{{ $entidad->user->realname ?? '—' }}</dd>
            </div>
        @endif
    </dl>

    @if($propuestas->isNotEmpty())
        <div class="px-4 pb-4 space-y-2">
            @foreach($propuestas as $propuesta)
                <x-gestionriesgos.propuesta-pendiente :propuesta="$propuesta" parte="campos" :estadoEntidad="$estadoModelo" />
            @endforeach
        </div>
    @endif

    @if($abierto)
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-40">
            <div class="bg-white rounded-xl shadow-lg max-w-lg w-full mx-4">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-900">{{ $esPropuesta ? 'Proponer cambio de área' : 'Cambiar de área' }}</h3>
                    <button type="button" wire:click="cerrar" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="px-6 py-4 space-y-4">
                    <p class="text-xs text-gray-500">
                        @if($esPropuesta)
                            Queda como propuesta: la envía a comité el responsable primario del área actual y la aprueba el comité. Recién ahí el elemento pasa al área nueva.
                        @else
                            El cambio se aplica en el acto y queda registrado en la actividad.
                        @endif
                    </p>

                    <div>
                        <label class="{{ $label }}">Área de destino *</label>
                        <select wire:model.live="areaId" class="{{ $input }}">
                            <option value="">— Elegí un área —</option>
                            @if($areasPropias->isNotEmpty())
                                <optgroup label="En esta gerencia ({{ $gerencia?->nombre }})">
                                    @foreach($areasPropias as $area)
                                        <option value="{{ $area->id }}" wire:key="area-{{ $area->id }}">{{ $area->nombre }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="A otra gerencia">
                                @foreach($otrasGerencias as $area)
                                    <option value="{{ $area->id }}" wire:key="area-{{ $area->id }}">{{ $area->nombre }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        <p class="text-[11px] text-gray-500 mt-1">A otra gerencia se manda a la gerencia misma: una vez allí, ella define a qué área va.</p>
                        @error('areaId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if($cambiaResponsable && $otraGerencia)
                        <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-sm">
                            <span class="{{ $label }}">Responsable</span>
                            @if($gerenteDestino)
                                <span class="text-gray-800">{{ $gerenteDestino->realname }}</span>
                                <span class="text-xs text-gray-500">— gerente de la gerencia destino</span>
                            @else
                                <span class="text-amber-700">Sin asignar: la gerencia destino no tiene un gerente definido.</span>
                            @endif
                            <p class="text-[11px] text-gray-500 mt-1">Una vez aprobado el cambio, la gerencia destino puede asignar otro responsable.</p>
                        </div>
                    @elseif($cambiaResponsable)
                        <div>
                            <label class="{{ $label }}">Responsable</label>
                            <select wire:model="responsableId" class="{{ $input }}">
                                <option value="">— Sin asignar —</option>
                                @foreach($responsables as $usuario)
                                    <option value="{{ $usuario->id }}" wire:key="resp-{{ $usuario->id }}">{{ $usuario->realname }}</option>
                                @endforeach
                            </select>
                            @error('responsableId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="{{ $label }}">{{ $esPropuesta ? 'Motivo de la propuesta' : 'Motivo del cambio' }} *</label>
                        <input type="text" wire:model="mensaje" placeholder="Queda registrado en la actividad" class="{{ $input }}">
                        @error('mensaje') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" wire:click="cerrar" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-800">Cancelar</button>
                    <button type="button" wire:click="pedirGuardar" wire:loading.attr="disabled" wire:target="guardar,pedirGuardar"
                        class="inline-flex items-center gap-1.5 disabled:opacity-60 px-4 py-2 text-xs font-bold rounded-lg text-white transition-colors {{ $esPropuesta ? 'bg-amber-600 hover:bg-amber-700' : 'bg-indigo-600 hover:bg-indigo-700' }}">
                        <x-gestionriesgos.spinner class="h-3.5 w-3.5" wire:loading wire:target="guardar,pedirGuardar" />
                        {{ $this->requiereElegirRol() ? 'Guardar…' : ($esPropuesta ? 'Enviar propuesta' : 'Guardar') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('gestionriesgos.partials.elegir-rol-modal')
</section>
