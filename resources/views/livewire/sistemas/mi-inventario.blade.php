<div class="bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-gray-100">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 shrink-0 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-semibold text-gray-900">Mi inventario</h2>
                <p class="text-xs text-gray-500">Equipamiento entregado a tu nombre.</p>
            </div>
        </div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
            {{ $elementos->count() }} {{ $elementos->count() === 1 ? 'elemento' : 'elementos' }}
        </span>
    </div>

    @if ($elementos->count() > 0)
        <ul class="divide-y divide-gray-100">
            @foreach ($elementos as $elemento)
                @php
                    $entrega = $elemento->entregaActual();
                    $requiereFirma = $entrega
                        && $entrega->user_id === Auth::id()
                        && ! $entrega->fecha_devolucion
                        && ! $entrega->fecha_firma;
                    $yaFirmado = $entrega && $entrega->fecha_firma;
                @endphp
                <li class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50 transition-colors" wire:key="elemento-{{ $elemento->id }}">
                    <div class="h-10 w-10 shrink-0 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                        @if ($elemento->categoria->icono)
                            {!! $elemento->categoria->icono !!}
                        @else
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-900 truncate">{{ $elemento->categoria->nombre }}</span>
                            <span class="shrink-0 px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700 font-mono">{{ $elemento->codigo }}</span>
                        </div>
                        <div class="text-xs text-gray-500 truncate">
                            @if ($elemento->descripcion)
                                {{ Str::limit($elemento->descripcion, 50) }} ·
                            @endif
                            @if ($entrega)
                                Entregado el {{ \Carbon\Carbon::parse($entrega->fecha_entrega)->format('d/m/Y') }}
                            @else
                                Sin entrega registrada
                            @endif
                        </div>
                    </div>

                    <div class="shrink-0 text-right">
                        @if ($requiereFirma)
                            <button wire:click="firmarEntrega({{ $elemento->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded-md transition-colors">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                Firmar entrega
                            </button>
                        @elseif ($yaFirmado)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                Firmado
                            </span>
                            <div class="mt-0.5 text-[11px] text-gray-400">{{ \Carbon\Carbon::parse($entrega->fecha_firma)->format('d/m/Y') }}</div>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-yellow-500"></span>
                                Pendiente
                            </span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <div class="px-5 py-8 text-center">
            <svg class="h-10 w-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <p class="text-sm text-gray-500">No tenés elementos del inventario asignados.</p>
        </div>
    @endif
</div>
