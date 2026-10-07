<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Historial de cambios</h2>
    @forelse ($historial as $cambio)
        <div class="py-2 border-b border-gray-100 last:border-0 text-sm">
            <div class="text-gray-500">
                {{ $cambio->created_at->format('d/m/Y H:i') }} · {{ $usuarios[$cambio->user_id]->name ?? 'Sin usuario' }}
            </div>
            <div class="text-gray-900">
                <span class="font-medium">{{ $cambio->etiqueta() }}:</span>
                <span class="text-gray-500">{{ $cambio->antes ?? 'vacío' }}</span>
                →
                <span class="font-medium">{{ $cambio->despues ?? 'vacío' }}</span>
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-500">Todavía no hay cambios registrados.</p>
    @endforelse
</div>
