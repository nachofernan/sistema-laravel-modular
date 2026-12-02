@php
    $cerrados = $ticketsCerrados->sortByDesc('finalizado')->values();
@endphp
<div class="bg-white rounded-lg shadow-sm border border-gray-200" x-data="{ todosCerrados: false }">
    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-gray-100">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 shrink-0 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path>
                </svg>
            </div>
            <h2 class="text-base font-semibold text-gray-900">Mis tickets</h2>
        </div>
        <div class="flex gap-1.5">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                {{ $ticketsAbiertos->count() }} abiertos
            </span>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                {{ $ticketsCerrados->count() }} cerrados
            </span>
        </div>
    </div>

    <div class="p-5 space-y-5">
        {{-- Abiertos --}}
        <section>
            <h3 class="flex items-center gap-2 mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <span class="h-2 w-2 rounded-full bg-green-400"></span>
                Abiertos
            </h3>
            <div class="space-y-2">
                @forelse ($ticketsAbiertos as $ticket)
                    <button type="button" wire:click="abrirTicket({{ $ticket->id }})" wire:key="abierto-{{ $ticket->id }}"
                            class="group w-full flex items-center gap-3 px-3 py-2.5 text-left border border-gray-200 rounded-lg hover:border-blue-300 hover:bg-blue-50/40 transition-colors">
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-bold bg-green-600 text-white">#{{ $ticket->codigo }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium text-gray-900 truncate">{{ $ticket->categoria->nombre }}</div>
                            <div class="text-xs text-gray-500">Creado {{ $ticket->created_at->diffForHumans() }}</div>
                        </div>
                        @if ($ticket->mensajesNuevos())
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                Mensaje nuevo
                            </span>
                        @endif
                        <svg class="h-4 w-4 shrink-0 text-gray-300 group-hover:text-blue-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                @empty
                    <p class="px-3 py-2 text-sm text-gray-500 bg-gray-50 rounded-lg">No tenés tickets abiertos.</p>
                @endforelse
            </div>
        </section>

        {{-- Cerrados: los últimos 5, el resto se despliega --}}
        <section>
            <h3 class="flex items-center gap-2 mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <span class="h-2 w-2 rounded-full bg-gray-300"></span>
                Cerrados
            </h3>
            <div class="space-y-2">
                @forelse ($cerrados as $ticket)
                    <button type="button" wire:click="abrirTicket({{ $ticket->id }})" wire:key="cerrado-{{ $ticket->id }}"
                            @if ($loop->index >= 5) x-show="todosCerrados" x-cloak @endif
                            class="group w-full flex items-center gap-3 px-3 py-2 text-left border border-gray-100 rounded-lg hover:border-gray-300 hover:bg-gray-50 transition-colors">
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-bold bg-gray-400 text-white">#{{ $ticket->codigo }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm text-gray-700 truncate">{{ $ticket->categoria->nombre }}</div>
                            <div class="text-xs text-gray-400">Cerrado {{ \Carbon\Carbon::parse($ticket->finalizado)->diffForHumans() }}</div>
                        </div>
                        <svg class="h-4 w-4 shrink-0 text-gray-300 group-hover:text-gray-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                @empty
                    <p class="px-3 py-2 text-sm text-gray-500 bg-gray-50 rounded-lg">No tenés tickets cerrados.</p>
                @endforelse
            </div>

            @if ($cerrados->count() > 5)
                <button type="button" @click="todosCerrados = !todosCerrados" class="mt-2 text-xs font-medium text-blue-600 hover:text-blue-800">
                    <span x-show="!todosCerrados">Ver los {{ $cerrados->count() }} cerrados</span>
                    <span x-show="todosCerrados" x-cloak>Ver menos</span>
                </button>
            @endif
        </section>
    </div>
</div>
