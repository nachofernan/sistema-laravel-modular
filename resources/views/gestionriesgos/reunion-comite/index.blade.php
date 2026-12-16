@extends('layouts.gestionriesgos')
@section('title', 'Reuniones de comité')

{{--
    Listado de reuniones (D-070): arriba la próxima con su orden del día (lo que espera al comité
    en Pendientes); abajo las demás, con lo resuelto en cada una en altas / cambios / bajas / rechazos.
    D-096: entre las dos, lo que la gerencia vigente mandó al comité (haya o no reunión programada),
    y en el historial cuánto de lo resuelto es de esa gerencia. Quien ve todas las áreas la elige.
--}}
@php
    $chips = [
        'alta' => ['Altas', 'bg-emerald-50 text-emerald-700'],
        'cambio' => ['Cambios', 'bg-indigo-50 text-indigo-700'],
        'baja' => ['Bajas', 'bg-rose-50 text-rose-700'],
        'rechazo' => ['Rechazos', 'bg-orange-50 text-orange-700'],
    ];
    $badges = [
        'realizada' => ['Realizada', 'bg-gray-100 text-gray-500'],
        'hoy' => ['Es hoy', 'bg-emerald-100 text-emerald-700'],
        'proxima' => ['Próxima', 'bg-violet-100 text-violet-700'],
        'programada' => ['Programada', 'bg-sky-100 text-sky-700'],
    ];
@endphp

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Reuniones de comité">
        <x-slot:subtitle>
            <p class="text-sm text-gray-500 max-w-3xl">
                Lo que el comité resolvió en cada reunión y lo que va a tratar en la próxima. El orden del
                día se arma solo con lo que espera al comité en Pendientes.
            </p>
        </x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\ReunionComite::class)
                <a href="{{ route('gestionriesgos.reuniones-comite.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva reunión
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Próxima reunión --}}
    @if($proxima)
        @php $totalOrden = array_sum($ordenDelDia); @endphp
        <a href="{{ route('gestionriesgos.reuniones-comite.show', $proxima) }}"
           class="block group rounded-2xl overflow-hidden shadow-sm border border-violet-200 hover:shadow-md transition-shadow">
            <div class="flex flex-col sm:flex-row">
                <div class="sm:w-40 shrink-0 bg-gradient-to-br from-violet-600 to-indigo-600 text-white px-6 py-5 flex sm:flex-col items-center sm:justify-center gap-3 sm:gap-0">
                    <span class="text-xs font-bold uppercase tracking-widest opacity-80">{{ $proxima->fecha->locale('es')->translatedFormat('D') }}</span>
                    <span class="text-5xl font-extrabold leading-none sm:my-1">{{ $proxima->fecha->format('d') }}</span>
                    <span class="text-sm font-semibold opacity-90">{{ $proxima->fecha->locale('es')->translatedFormat('M Y') }}</span>
                </div>
                <div class="flex-1 bg-white px-6 py-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badges[$proxima->situacion][1] }}">{{ $badges[$proxima->situacion][0] }}</span>
                        <span class="text-sm text-gray-500">
                            @if($proxima->fecha->isToday())
                                Se hace hoy
                            @else
                                @php $dias = (int) today()->diffInDays($proxima->fecha); @endphp
                                {{ $dias === 1 ? 'Falta 1 día' : "Faltan {$dias} días" }}
                            @endif
                        </span>
                    </div>
                    <h3 class="mt-2 text-lg font-extrabold text-gray-900 group-hover:text-violet-700 transition-colors">
                        Reunión N° {{ $proxima->numero }}
                    </h3>
                    <p class="text-sm text-gray-500">
                        @if($totalOrden > 0)
                            {{ $totalOrden }} {{ $totalOrden === 1 ? 'tema' : 'temas' }} en el orden del día
                        @else
                            Nada espera al comité por ahora
                        @endif
                    </p>
                    @if($totalOrden > 0)
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($chips as $naturaleza => [$label, $clase])
                                @if(($ordenDelDia[$naturaleza] ?? 0) > 0)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $clase }}">{{ $ordenDelDia[$naturaleza] }} {{ mb_strtolower($label) }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="hidden sm:flex items-center pr-6 bg-white text-violet-400 group-hover:text-violet-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </div>
        </a>
    @else
        <div class="rounded-2xl border-2 border-dashed border-gray-200 px-6 py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="text-sm font-bold text-gray-700">No hay una próxima reunión programada</p>
                <p class="text-sm text-gray-500">Al programarla, su ficha muestra el orden del día armado desde Pendientes.</p>
            </div>
            @can('create', App\Models\GestionRiesgos\ReunionComite::class)
                <a href="{{ route('gestionriesgos.reuniones-comite.create') }}"
                   class="shrink-0 px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold rounded-lg transition-colors">
                    Programar próxima reunión
                </a>
            @endcan
        </div>
    @endif

    {{-- Lo que la gerencia mandó al comité (D-096) --}}
    @if($enviado !== null)
        @php $totalEnviado = array_sum(array_map('count', $enviado)); @endphp
        {{-- Colapsado por defecto: con muchos envíos empujaría el historial hacia abajo. --}}
        <div x-data="{ abierto: false }" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div x-on:click="abierto = ! abierto" class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 cursor-pointer hover:bg-gray-50 transition-colors"
                 :class="abierto ? 'border-b border-gray-100' : ''">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400 transition-transform" :class="abierto ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    <div>
                    <h3 class="text-sm font-bold text-gray-700">
                        {{ $gerenciaVigente ? 'Lo que '.$gerenciaVigente->nombre.' mandó al comité' : 'Lo que las gerencias mandaron al comité' }}
                    </h3>
                    <p class="text-xs text-gray-400">Enviado a comité y esperando su decisión, esté o no programada la reunión.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if($opcionesGerencia !== null)
                        <form x-on:click.stop method="GET" action="{{ route('gestionriesgos.reuniones-comite.index') }}">
                            <select name="gerencia" onchange="this.form.submit()"
                                    class="text-sm border-gray-300 rounded-md py-1 pr-8 focus:border-indigo-400 focus:ring-indigo-400">
                                <option value="todas">Todas las gerencias</option>
                                @foreach($opcionesGerencia as $opcion)
                                    <option value="{{ $opcion->id }}" @selected($gerenciaVigente?->id === $opcion->id)>{{ $opcion->nombre }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $totalEnviado > 0 ? 'bg-violet-100 text-violet-700' : 'bg-gray-100 text-gray-400' }}">{{ $totalEnviado }} {{ $totalEnviado === 1 ? 'elemento' : 'elementos' }}</span>
                </div>
            </div>
            <div x-show="abierto" x-collapse x-cloak>
            @if($totalEnviado > 0)
                <ul class="divide-y divide-gray-100">
                    @foreach($enviado as $naturaleza => $filas)
                        @foreach($filas as $fila)
                            <li class="flex items-start gap-3 px-5 py-3">
                                <span class="shrink-0 mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $chips[$naturaleza][1] }}">
                                    {{ ['alta' => 'Alta', 'cambio' => 'Cambio', 'baja' => 'Baja'][$naturaleza] }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase">{{ $fila['tipo_label'] }}</span>
                                        @if($fila['puede_ver'] && $fila['url'])
                                            <a href="{{ $fila['url'] }}" class="text-sm font-semibold text-gray-800 hover:text-indigo-600">{{ $fila['nombre'] }}</a>
                                        @else
                                            <span class="text-sm font-semibold text-gray-700">{{ $fila['nombre'] }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        {{ $fila['area'] }}
                                        @if($fila['propietario']) &middot; {{ $fila['propietario'] }} @endif
                                        @if($fila['fecha'] ?? null) &middot; <span title="{{ $fila['fecha_completa'] }}">{{ $fila['fecha'] }}</span> @endif
                                    </p>
                                    @if($naturaleza === 'cambio' && ! empty($fila['lineas']))
                                        <p class="text-xs text-gray-600 mt-0.5 truncate">{{ $fila['lineas'][0] }}@if(count($fila['lineas']) > 1) <span class="text-gray-400">y {{ count($fila['lineas']) - 1 }} más…</span>@endif</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @else
                <p class="px-5 py-6 text-center text-sm text-gray-400 italic">
                    {{ $gerenciaVigente ? 'La gerencia no tiene nada esperando al comité.' : 'No hay nada esperando al comité.' }}
                </p>
            @endif
            </div>
        </div>
    @endif

    {{-- Resto de las reuniones --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-700">Historial de reuniones</h3>
            <span class="text-xs text-gray-400">{{ $reuniones->total() }} {{ $reuniones->total() === 1 ? 'reunión' : 'reuniones' }}</span>
        </div>
        <ul class="divide-y divide-gray-100">
            @forelse($reuniones as $reunion)
                @php $conteo = $conteos[$reunion->id]; $total = array_sum($conteo); @endphp
                <li>
                    <a href="{{ route('gestionriesgos.reuniones-comite.show', $reunion) }}"
                       class="group flex items-center gap-4 px-5 py-3.5 hover:bg-gray-50 transition-colors">
                        <div class="w-12 text-center shrink-0">
                            <p class="text-xl font-extrabold text-gray-800 leading-none">{{ $reunion->fecha->format('d') }}</p>
                            <p class="text-[10px] font-bold uppercase text-gray-400">{{ $reunion->fecha->locale('es')->translatedFormat('M y') }}</p>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-gray-800 group-hover:text-indigo-600">Reunión N° {{ $reunion->numero }}</span>
                                @if($reunion->situacion !== 'realizada')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badges[$reunion->situacion][1] }}">{{ $badges[$reunion->situacion][0] }}</span>
                                @endif
                                @if(($conteosGerencia[$reunion->id] ?? 0) > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-violet-100 text-violet-700"
                                          title="Resoluciones de {{ $gerenciaVigente->nombre }}">
                                        {{ $conteosGerencia[$reunion->id] }} de {{ $gerenciaVigente->nombre }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-400 mt-0.5">
                                @if($total > 0)
                                    {{ $total }} {{ $total === 1 ? 'resolución' : 'resoluciones' }}
                                @else
                                    Sin resoluciones registradas
                                @endif
                            </p>
                        </div>
                        <div class="hidden sm:flex flex-wrap justify-end gap-1.5">
                            @foreach($chips as $naturaleza => [$label, $clase])
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $conteo[$naturaleza] > 0 ? $clase : 'bg-gray-50 text-gray-300' }}">
                                    {{ $conteo[$naturaleza] }} {{ mb_strtolower($label) }}
                                </span>
                            @endforeach
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-gray-400 italic">Todavía no hay reuniones de comité cargadas.</li>
            @endforelse
        </ul>
    </div>

    {{ $reuniones->links() }}
</div>
@endsection
