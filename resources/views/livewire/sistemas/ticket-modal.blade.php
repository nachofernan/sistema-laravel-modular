<div>
    @if ($showModal && $ticket)
        <div class="fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50" wire:click="cerrarModal">
            <div class="relative top-10 mx-auto w-11/12 max-w-5xl bg-white rounded-lg shadow-lg border border-gray-200" wire:click.stop>

                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                    <div class="flex items-center gap-3 min-w-0">
                    <div class="h-9 w-9 shrink-0 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-gray-900">
                            Ticket <span class="font-mono">#{{ $ticket->codigo }}</span>
                            <span class="ml-2 align-middle inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $ticket->finalizado ? 'bg-gray-100 text-gray-700' : 'bg-green-100 text-green-800' }}">
                                {{ $ticket->estado->nombre ?? ($ticket->finalizado ? 'Cerrado' : 'Abierto') }}
                            </span>
                        </h3>
                        <p class="text-xs text-gray-500">{{ $ticket->categoria->nombre }}</p>
                    </div>
                    </div>
                    <button wire:click="cerrarModal" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Cerrar">&times;</button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-5 gap-5 p-5">

                    {{-- Datos del ticket --}}
                    <div class="lg:col-span-2 space-y-3">
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
                            <div>
                                <dt class="text-xs text-gray-500">Creación</dt>
                                <dd class="text-sm text-gray-900">{{ $ticket->created_at->format('d/m/Y H:i') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Finalizado</dt>
                                @if ($ticket->finalizado)
                                    <dd class="text-sm text-gray-900">{{ \Carbon\Carbon::parse($ticket->finalizado)->format('d/m/Y H:i') }}</dd>
                                @else
                                    <dd class="text-sm text-gray-300">—</dd>
                                @endif
                            </div>
                            @if ($ticket->documento)
                                <div class="col-span-2">
                                    <dt class="text-xs text-gray-500">Documento</dt>
                                    <dd class="text-sm">
                                        @if ($ticket->documento->getFirstMedia('archivos'))
                                            <a href="{{ route('home.tickets.documentos', $ticket) }}" target="_blank"
                                               class="text-blue-600 hover:text-blue-800">Descargar documento</a>
                                        @else
                                            <span class="text-gray-500">Archivo no disponible</span>
                                        @endif
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        @if ($ticket->notas)
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Descripción inicial</div>
                                <div class="text-sm text-gray-700 bg-gray-50 border border-gray-100 rounded-md p-2.5">
                                    {!! nl2br(e($ticket->notas)) !!}
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Conversación --}}
                    <div class="lg:col-span-3 flex flex-col h-96">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-sm font-semibold text-gray-900">Conversación</h4>
                            <span class="text-xs text-gray-500">{{ $ticket->mensajes->count() }} mensajes</span>
                        </div>

                        <div class="flex-1 overflow-y-auto bg-gray-50 rounded-md p-3 space-y-2">
                            @forelse ($ticket->mensajes->reverse() as $mensaje)
                                <div class="flex {{ $mensaje->user_id === $ticket->user_id ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-xs lg:max-w-md px-3 py-1.5 rounded-lg {{ $mensaje->user_id === $ticket->user_id ? 'bg-blue-600 text-white' : 'bg-white text-gray-800 border border-gray-200' }}">
                                        <div class="text-[11px] opacity-75">
                                            <span class="font-medium">{{ $mensaje->user_id === $ticket->user_id ? $mensaje->user->realname : 'Sistemas' }}</span>
                                            <span class="ml-1">{{ $mensaje->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                        <div class="text-sm">{{ $mensaje->mensaje }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-center text-sm text-gray-500 py-6">Todavía no hay mensajes.</p>
                            @endforelse
                        </div>

                        @if (! $ticket->finalizado)
                            <form wire:submit="enviarMensaje" class="mt-2 flex gap-2">
                                <div class="flex-1">
                                    <input wire:model="nuevoMensaje" type="text" maxlength="500"
                                           placeholder="Escribí tu mensaje..."
                                           class="w-full py-1.5 text-sm rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @error('nuevoMensaje')
                                        <span class="text-red-500 text-xs">{{ $message }}</span>
                                    @enderror
                                </div>
                                <button type="submit" wire:loading.attr="disabled"
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition-colors">
                                    <span wire:loading.remove wire:target="enviarMensaje">Enviar</span>
                                    <span wire:loading wire:target="enviarMensaje">Enviando...</span>
                                </button>
                            </form>
                        @else
                            <p class="mt-2 px-3 py-2 bg-yellow-50 border border-yellow-200 rounded-md text-xs text-yellow-800">
                                Este ticket está cerrado. No se pueden enviar más mensajes.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
