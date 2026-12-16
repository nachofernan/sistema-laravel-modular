<div>
    @php
        $input = 'w-full border-gray-200 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-400';
        $label = 'block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1';
        $esPropuesta = $modo !== 'directo';
        $bloq = fn ($c) => in_array($c, $bloqueados, true);
        $aviso = [
            'tarea' => $tarea,
            // Con un arreglo propuesto no se insiste: la propuesta ya se ve (D-092).
            'arreglando' => $arreglando,
            'editar' => ! $puedeActualizar ? null : ($estadoModelo === 'borrador' ? route('gestionriesgos.tareas.edit', $tarea) : true),
        ];
    @endphp

    @if($compacto)
        {{-- Versión del modal de la tarea (D-092): sin marco ni título; lo que está
             pasando en pocas líneas y el formulario sólo al editar. --}}
        <div class="space-y-3">
            @if(!$editando)
                @include('livewire.gestionriesgos.tarea.partials.aviso-fecha', $aviso)
                @foreach($propuestas as $propuesta)
                    <x-gestionriesgos.propuesta-pendiente :propuesta="$propuesta" parte="campos" :estadoEntidad="$estadoModelo" compacto />
                @endforeach
                @if($puedeActualizar)
                    <div>
                        @if($estadoModelo === 'borrador')
                            <a href="{{ route('gestionriesgos.tareas.edit', $tarea) }}" class="text-[11px] font-bold text-indigo-700 hover:underline">Editar la tarea →</a>
                        @else
                            @include('livewire.gestionriesgos.riesgo.show.partials.boton-editar', ['modo' => $modo])
                        @endif
                    </div>
                @endif
            @else
                @include('livewire.gestionriesgos.tarea.show.partials.ficha-campos')
                @include('livewire.gestionriesgos.tarea.show.partials.ficha-pie')
            @endif
        </div>
    @else
    <x-gestionriesgos.bloque-riesgo ancla="ficha" titulo="Ficha de la tarea" sujeto="tarea"
        :modo="$modo" :editando="$editando" :hayPropuestas="$propuestas->isNotEmpty()">

        <x-slot:accion>
            @if($puedeActualizar && !$editando)
                @if($estadoModelo === 'borrador')
                    <a href="{{ route('gestionriesgos.tareas.edit', $tarea) }}"
                       class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1.5 rounded-lg transition-colors">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 11l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 14.5H9V11z"/></svg>
                        Editar
                    </a>
                @else
                    @include('livewire.gestionriesgos.riesgo.show.partials.boton-editar', ['modo' => $modo])
                @endif
            @endif
        </x-slot:accion>

        @if(!$editando)
            @include('livewire.gestionriesgos.tarea.partials.aviso-fecha', $aviso)
            @if($tarea->descripcion)
                <p class="text-[15px] leading-relaxed text-gray-700 whitespace-pre-line">{{ $tarea->descripcion }}</p>
            @else
                <p class="text-sm text-gray-400 italic">Sin descripción.</p>
            @endif
        @else
            @include('livewire.gestionriesgos.tarea.show.partials.ficha-campos')
        @endif

        <x-slot:pie>
            @include('livewire.gestionriesgos.tarea.show.partials.ficha-pie')
        </x-slot:pie>

        <x-slot:propuestas>
            @foreach($propuestas as $propuesta)
                <x-gestionriesgos.propuesta-pendiente :propuesta="$propuesta" parte="campos" :estadoEntidad="$estadoModelo" />
            @endforeach
        </x-slot:propuestas>
    </x-gestionriesgos.bloque-riesgo>
    @endif
    @include('gestionriesgos.partials.elegir-rol-modal')
</div>
