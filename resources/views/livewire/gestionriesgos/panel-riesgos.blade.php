<div class="space-y-6">

    {{-- Encabezado --}}
    <x-page-header title="Panel de Riesgos">
        <x-slot:subtitle><span class="text-sm text-gray-500">Situación y reportes de la matriz · Mirando: <span class="font-semibold text-gray-700">{{ $descripcionAlcance }}</span></span></x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.panel.manual') }}" target="_blank"
               class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                Manual de usuario
            </a>
            @if($urlExcel)
                <a href="{{ $urlExcel }}"
                   class="inline-flex items-center px-3 py-1.5 bg-green-500 hover:bg-green-600 text-white text-sm rounded-md transition-colors">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    Descargar Excel
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Pestañas --}}
    <div class="border-b border-gray-200 overflow-x-auto">
        <nav class="flex gap-1 -mb-px min-w-max">
            @foreach($pestanas as $clave => $etiqueta)
                <button type="button" wire:click="$set('pestana', '{{ $clave }}')"
                        class="px-4 py-2.5 text-sm font-semibold border-b-2 transition whitespace-nowrap
                               {{ $pestana === $clave ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    {{ $etiqueta }}
                </button>
            @endforeach
        </nav>
    </div>

    {{-- Filtros (valen para todas las pestañas y para el Excel) --}}
    <div class="flex items-end gap-x-5 gap-y-3 flex-wrap">
        {{-- Alcance (D-086): qué porción de la empresa se mira --}}
        <x-gestionriesgos.filtro-segmentado etiqueta="Ver" propiedad="alcance" :actual="$alcance" :opciones="$alcances" />
        <div>
            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Gerencia</span>
            <select wire:model.live="gerencia"
                    class="h-9 text-xs border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ $alcance === 'empresa' ? 'Todas las gerencias' : '— Elegir otra gerencia —' }}</option>
                @foreach($gerencias as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex items-center gap-x-5 gap-y-3 flex-wrap">
        <label class="flex items-center gap-2 cursor-pointer select-none" title="Encendido: sólo riesgos aprobados. Apagado: también los enviados a comité. Nunca borradores.">
            <button type="button" wire:click="$toggle('soloAprobados')"
                    class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $soloAprobados ? 'bg-indigo-600' : 'bg-gray-300' }}">
                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition {{ $soloAprobados ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
            </button>
            <span class="text-xs font-medium text-gray-600">Solo aprobados</span>
        </label>

        @if($pestana !== 'planes')
            <select wire:model.live="filtroTipo"
                    class="text-xs border-gray-300 rounded-lg py-1.5 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Todos los tipos</option>
                @foreach($tipos as $tipo)
                    <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroRespuesta"
                    class="text-xs border-gray-300 rounded-lg py-1.5 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Todas las respuestas</option>
                @foreach($respuestas as $respuesta)
                    <option value="{{ $respuesta->value }}">{{ $respuesta->label() }}</option>
                @endforeach
            </select>
            @if($filtroTipo !== '' || $filtroRespuesta !== '')
                <button type="button" wire:click="limpiarFiltros" class="text-xs text-indigo-600 hover:underline">Limpiar filtros</button>
            @endif
        @endif

        @if(in_array($pestana, ['evolucion', 'tablero']))
            <div class="flex items-center gap-2 text-xs text-gray-600">
                <span class="font-medium">Desde</span>
                <input type="date" wire:model.live="desde" class="text-xs border-gray-300 rounded-lg py-1.5 focus:ring-indigo-500 focus:border-indigo-500">
                <span class="font-medium">hasta</span>
                <input type="date" wire:model.live="hasta" class="text-xs border-gray-300 rounded-lg py-1.5 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-50" class="transition-opacity">
        @include('livewire.gestionriesgos.panel.'.$pestana)
    </div>

</div>
