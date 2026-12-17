<div class="bg-white rounded-2xl border border-gray-200 shadow-sm px-6 py-5 space-y-4">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-base font-bold text-gray-900">Documentos de la reunión</h2>
        <span class="text-xs text-gray-500">PDF: orden del día, acta o informe</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach(\App\Models\GestionRiesgos\ReunionComite::TIPOS_DOCUMENTO as $clave => $etiqueta)
            <div class="rounded-xl border border-gray-100 bg-gray-50/50 px-4 py-3">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-600">{{ $etiqueta }}</p>
                <ul class="mt-2 space-y-1.5">
                    @forelse($porTipo[$clave] as $media)
                        <li class="flex items-start justify-between gap-2 text-sm" wire:key="documento-{{ $media->id }}">
                            <div class="min-w-0">
                                <a href="{{ route('gestionriesgos.reuniones-comite.documentos.download', [$reunion, $media]) }}"
                                   class="block truncate font-semibold text-indigo-700 hover:underline" title="{{ $media->file_name }}">
                                    {{ $media->file_name }}
                                </a>
                                <p class="text-[11px] text-gray-500">
                                    {{ $autores[$media->getCustomProperty('user_id')] ?? '—' }} · {{ $media->created_at->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            @if($puedeGestionar)
                                <button type="button" wire:click="quitar({{ $media->id }})"
                                        wire:confirm="¿Quitar «{{ $media->file_name }}» de la reunión?"
                                        class="shrink-0 text-[11px] font-bold text-gray-400 hover:text-rose-600">Quitar</button>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs italic text-gray-400">Sin documentos.</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>

    @if($puedeGestionar)
        <form wire:submit="subir" class="flex flex-col md:flex-row md:items-start gap-2 border-t border-gray-100 pt-4">
            <div>
                <select wire:model="tipo" class="w-full md:w-48 border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Tipo de documento…</option>
                    @foreach(\App\Models\GestionRiesgos\ReunionComite::TIPOS_DOCUMENTO as $clave => $etiqueta)
                        <option value="{{ $clave }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @error('tipo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex-1">
                <input type="file" wire:model="archivo" accept="application/pdf"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-violet-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-violet-700 hover:file:bg-violet-100" />
                @error('archivo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="archivo,subir"
                    class="px-4 py-2 bg-violet-600 hover:bg-violet-700 disabled:opacity-50 text-white text-sm font-semibold rounded-xl transition-colors">
                <span wire:loading.remove wire:target="subir">Subir</span>
                <span wire:loading wire:target="subir">Subiendo…</span>
            </button>
        </form>
    @endif
</div>
