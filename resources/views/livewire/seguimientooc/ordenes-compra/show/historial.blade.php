{{-- Plegado por defecto: es auditoría, se consulta de vez en cuando. --}}
<div x-data="{ abierto: false }" class="bg-white rounded-lg shadow-sm border border-gray-200">
    <button type="button" x-on:click="abierto = ! abierto" class="flex w-full items-center justify-between gap-3 px-5 py-3 text-left">
        <span class="flex items-center gap-2">
            <span class="text-base font-semibold text-gray-900">Historial de cambios</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">{{ $historial->count() }}</span>
        </span>
        <svg class="h-4 w-4 text-gray-400 transition-transform" x-bind:class="abierto && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div x-show="abierto" x-cloak class="px-5 pb-5 border-t border-gray-100">
        @forelse ($historial as $cambio)
            <div class="relative pl-5 py-2 border-l border-gray-200 first:mt-4 text-sm">
                <span class="absolute -left-[5px] top-3.5 h-2.5 w-2.5 rounded-full bg-gray-300"></span>
                <div class="text-xs text-gray-500">
                    {{ $cambio->created_at->format('d/m/Y H:i') }} · {{ $usuarios[$cambio->user_id]->name ?? 'Sin usuario' }}
                </div>
                <div class="text-gray-900">
                    <span class="font-medium">{{ $cambio->etiqueta() }}:</span>
                    <span class="text-gray-500">{{ $cambio->antes ?? 'vacío' }}</span>
                    <span class="text-gray-300">→</span>
                    <span class="font-medium">{{ $cambio->despues ?? 'vacío' }}</span>
                </div>
            </div>
        @empty
            <p class="mt-4 text-sm text-gray-400">Todavía no hay cambios registrados.</p>
        @endforelse
    </div>
</div>
