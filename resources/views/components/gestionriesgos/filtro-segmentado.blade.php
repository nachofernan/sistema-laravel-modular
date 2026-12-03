{{-- Filtro de opciones excluyentes en botones (slot de x-gestionriesgos.filtros-listado). --}}
@props(['etiqueta', 'propiedad', 'actual', 'opciones'])
<div>
    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">{{ $etiqueta }}</span>
    <div class="inline-flex flex-wrap rounded-lg border border-gray-200 overflow-hidden text-xs font-semibold">
        @foreach($opciones as $valor => $texto)
            <button type="button" wire:click="$set('{{ $propiedad }}', '{{ $valor }}')"
                @class(['h-9 px-3 transition-colors border-l border-gray-200 first:border-l-0',
                        'bg-indigo-600 text-white' => (string) $actual === (string) $valor,
                        'bg-white text-gray-600 hover:bg-gray-50' => (string) $actual !== (string) $valor])>
                {{ $texto }}
            </button>
        @endforeach
    </div>
</div>
