<x-app-layout>
    <x-page-header title="Sistemas" />

    @if (session('mensaje_verde'))
        <div x-data="{ visible: true }" x-show="visible"
             class="mt-4 flex items-center justify-between gap-3 px-4 py-3 bg-green-50 border border-green-200 rounded-lg">
            <div class="flex items-center gap-3">
                <svg class="h-5 w-5 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm font-medium text-green-800">{{ session('mensaje_verde') }}</p>
            </div>
            <button type="button" @click="visible = false" class="text-green-500 hover:text-green-700" aria-label="Cerrar">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    @endif

    <div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 space-y-5">
            @livewire('sistemas.nuevo-ticket')
            @livewire('sistemas.mi-inventario')
        </div>

        <div class="lg:col-span-5 space-y-5">
            @livewire('sistemas.mis-tickets')
        </div>
    </div>

    @livewire('sistemas.ticket-modal')
</x-app-layout>
