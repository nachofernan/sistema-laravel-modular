@extends('layouts.gestionriesgos')
@section('title', 'Reunión de comité N° '.$reunion->numero)

{{--
    Ficha de una reunión de comité, hermana de Pendientes (D-070). Dos vistas:
    - Resuelto: lo que se aprobó/estableció en la reunión, en altas / cambios / bajas.
    - Orden del día (la próxima reunión y la en curso): la cola «Me toca aprobar» de Pendientes.
      En la próxima, en solo lectura. En la en curso (D-084: la de hoy, o una futura marcada
      realizada) con los botones de Pendientes y la reunión preseleccionada.
    - Lo resuelto suma los rechazos del comité en la reunión (D-083).
    - D-096: con una gerencia vigente ($gerenciaVigente), las filas suyas llevan su marca, la cabecera
      cuenta cuántas son y un toggle deja solo esas.
    Todo se pinta en Blade; Alpine sólo elige vista, pestaña y tipo (en la query string).
--}}
@php
    $naturalezas = [
        'alta' => ['label' => 'Altas', 'ayuda' => 'Elementos nuevos aprobados'],
        'cambio' => ['label' => 'Cambios', 'ayuda' => 'Propuestas sobre algo aprobado'],
        'baja' => ['label' => 'Bajas', 'ayuda' => 'Elementos eliminados'],
        'rechazo' => ['label' => 'Rechazos', 'ayuda' => 'Lo que el comité devolvió a borrador o borró'],
    ];

    $secciones = ['resuelto' => $resuelto];
    if ($ordenDelDia) {
        $secciones = ['orden' => array_map(
            fn ($claves) => array_map(fn ($clave) => $ordenDelDia['detalles'][$clave], $claves),
            $ordenDelDia['colas'],
        )] + $secciones;
    }
    $conteos = array_map(fn ($porNaturaleza) => array_map('count', $porNaturaleza), $secciones);
    $conteosMia = array_map(fn ($porNaturaleza) => array_map(
        fn ($filas) => count(array_filter($filas, fn ($f) => $f['de_mi_gerencia'] ?? false)), $porNaturaleza,
    ), $secciones);
    $totales = array_map('array_sum', $conteos);

    $tiposPresentes = collect($secciones)->flatMap(fn ($s) => collect($s)->flatten(1)->pluck('tipo'))->filter()->unique();
    $tiposPresentes = collect($tipos)->only($tiposPresentes->all());

    $situacion = $reunion->situacion;
    $badge = [
        'realizada' => ['Realizada', 'bg-gray-100 text-gray-600'],
        'hoy' => ['Es hoy', 'bg-emerald-100 text-emerald-700'],
        'proxima' => ['Próxima', 'bg-violet-100 text-violet-700'],
        'programada' => ['Programada', 'bg-sky-100 text-sky-700'],
    ][$situacion];
    $cuando = match ($situacion) {
        'hoy' => 'Se hace hoy',
        'realizada' => $reunion->fecha->isFuture()
            ? 'Marcada realizada el '.$reunion->realizada_en->format('d/m/Y')
            : 'Fue '.$reunion->fecha->locale('es')->diffForHumans(),
        default => ($dias = (int) today()->diffInDays($reunion->fecha)) === 1 ? 'Falta 1 día' : "Faltan {$dias} días",
    };
@endphp

@section('gestionriesgos')
<div class="space-y-6"
     x-data="{
        conteos: @js($conteos),
        vista: null, tab: null, tipo: '', soloMia: false,
        procesados: [],
        init() {
            const p = new URLSearchParams(location.search);
            const vistas = Object.keys(this.conteos);
            this.vista = vistas.includes(p.get('vista')) ? p.get('vista') : vistas[0];
            this.tipo = p.get('tipo') ?? '';
            this.soloMia = @js((bool) $gerenciaVigente) && p.get('mia') === '1';
            this.tab = Object.keys(this.conteos[this.vista]).includes(p.get('tab')) ? p.get('tab') : this.primeraPestana();
            ['vista', 'tab', 'tipo', 'soloMia'].forEach(k => this.$watch(k, () => this.sincronizar()));
        },
        primeraPestana() {
            return Object.keys(this.conteos[this.vista]).find(n => this.conteos[this.vista][n] > 0) ?? 'alta';
        },
        elegirVista(v) { this.vista = v; this.tab = this.primeraPestana(); },
        sincronizar() {
            const p = new URLSearchParams();
            p.set('vista', this.vista);
            p.set('tab', this.tab);
            if (this.tipo) p.set('tipo', this.tipo);
            if (this.soloMia) p.set('mia', '1');
            history.replaceState(null, '', location.pathname + '?' + p.toString());
        },
     }"
     x-on:cascada-procesada.window="procesados.push($event.detail.tipo + '-' + $event.detail.id)"
     x-on:actualizacion-procesada.window="procesados.push('actualizacion-' + $event.detail.id)">

    <x-page-header title="Reunión de comité N° {{ $reunion->numero }}">
        <x-slot:actions>
            <a href="{{ route('gestionriesgos.reuniones-comite.index') }}"
               class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
                Volver al listado
            </a>
            @if($ordenDelDia || $reunion->tieneOrdenDelDiaTratado())
                <a href="{{ route('gestionriesgos.reuniones-comite.orden-del-dia', $reunion) }}"
                   class="px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white text-sm rounded-md transition-colors">
                    Orden del día (PDF)
                </a>
                <a href="{{ route('gestionriesgos.reuniones-comite.orden-del-dia-word', $reunion) }}"
                   class="px-3 py-1.5 bg-violet-50 hover:bg-violet-100 text-violet-700 text-sm rounded-md transition-colors">
                    Orden del día (Word)
                </a>
            @endif
            @can('update', $reunion)
                @if($reunion->fecha->isFuture())
                    @if($reunion->realizada_en)
                        <form action="{{ route('gestionriesgos.reuniones-comite.desmarcar-realizada', $reunion) }}" method="POST"
                              onsubmit="return confirm('¿Volver la reunión N° {{ $reunion->numero }} a programada?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
                                Deshacer realizada
                            </button>
                        </form>
                    @else
                        <form action="{{ route('gestionriesgos.reuniones-comite.marcar-realizada', $reunion) }}" method="POST"
                              onsubmit="return confirm('¿Marcar la reunión N° {{ $reunion->numero }} como realizada? Desde ahí se pueden registrar dictámenes en ella.')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm rounded-md transition-colors">
                                Marcar realizada
                            </button>
                        </form>
                    @endif
                @endif
                <a href="{{ route('gestionriesgos.reuniones-comite.edit', $reunion) }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    Editar
                </a>
            @endcan
            @can('delete', $reunion)
                <form action="{{ route('gestionriesgos.reuniones-comite.destroy', $reunion) }}" method="POST"
                      onsubmit="return confirm('¿Eliminar la reunión de comité N° {{ $reunion->numero }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-sm rounded-md transition-colors">
                        Eliminar
                    </button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Cabecera: fecha grande + situación + resumen --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="flex flex-col md:flex-row">
            <div class="md:w-44 shrink-0 bg-gradient-to-br from-violet-600 to-indigo-600 text-white px-6 py-5 flex md:flex-col items-center md:justify-center gap-3 md:gap-0">
                <span class="text-xs font-bold uppercase tracking-widest opacity-80">{{ $reunion->fecha->locale('es')->translatedFormat('l') }}</span>
                <span class="text-5xl font-extrabold leading-none md:my-1">{{ $reunion->fecha->format('d') }}</span>
                <span class="text-sm font-semibold opacity-90">{{ $reunion->fecha->locale('es')->translatedFormat('F Y') }}</span>
            </div>

            <div class="flex-1 px-6 py-5 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badge[1] }}">{{ $badge[0] }}</span>
                    <span class="text-sm text-gray-500">{{ $cuando }}</span>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach(['alta' => 'emerald', 'cambio' => 'indigo', 'baja' => 'rose', 'rechazo' => 'orange'] as $naturaleza => $color)
                        <div class="rounded-xl border px-4 py-3
                                    {{ ['emerald' => 'border-emerald-100 bg-emerald-50/50', 'indigo' => 'border-indigo-100 bg-indigo-50/50', 'rose' => 'border-rose-100 bg-rose-50/50', 'orange' => 'border-orange-100 bg-orange-50/50'][$color] }}">
                            <p class="text-xs font-bold uppercase tracking-wider
                                      {{ ['emerald' => 'text-emerald-700', 'indigo' => 'text-indigo-700', 'rose' => 'text-rose-700', 'orange' => 'text-orange-700'][$color] }}">
                                {{ $naturalezas[$naturaleza]['label'] }}
                            </p>
                            <p class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-extrabold text-gray-900">{{ $conteos['resuelto'][$naturaleza] }}</span>
                                <span class="text-xs text-gray-500">{{ $naturaleza === 'rechazo' ? 'en la reunión' : 'resueltas' }}</span>
                                @if($ordenDelDia && isset($conteos['orden'][$naturaleza]))
                                    <span class="ml-auto text-xs font-semibold text-violet-700">{{ $conteos['orden'][$naturaleza] }} por tratar</span>
                                @endif
                            </p>
                            @if($gerenciaVigente && $conteosMia['resuelto'][$naturaleza] > 0)
                                <p class="text-[11px] font-semibold text-violet-700">{{ $conteosMia['resuelto'][$naturaleza] }} de {{ $gerenciaVigente->nombre }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @livewire('gestion-riesgos.reunion-comite.documentos', ['reunion' => $reunion])

    @if($situacion === 'programada')
        <div class="rounded-xl border border-dashed border-sky-200 bg-sky-50/50 px-5 py-4 text-sm text-sky-800">
            Está programada después de la próxima reunión. Su orden del día se arma cuando le toque ser la próxima.
        </div>
    @endif

    {{-- Vista: orden del día / resuelto (sólo la próxima tiene las dos) --}}
    @if($ordenDelDia)
        <div class="inline-flex rounded-xl bg-gray-100 p-1">
            @foreach(['orden' => 'Orden del día', 'resuelto' => 'Resuelto en la reunión'] as $vista => $label)
                <button type="button" x-on:click="elegirVista('{{ $vista }}')"
                        class="px-4 py-2 rounded-lg text-sm font-bold transition-colors"
                        :class="vista === '{{ $vista }}' ? 'bg-white shadow-sm {{ $vista === 'orden' ? 'text-violet-700' : 'text-gray-800' }}' : 'text-gray-500 hover:text-gray-700'">
                    {{ $label }}
                    <span class="ml-1 text-xs font-semibold opacity-70">{{ $totales[$vista] }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @foreach($secciones as $vista => $porNaturaleza)
        <div x-show="vista === '{{ $vista }}'" x-cloak class="space-y-2">
            @if($vista === 'orden' && $enCurso)
                <p class="text-sm text-gray-500 max-w-3xl">
                    Reunión en curso: lo que espera al comité en <span class="font-semibold text-gray-700">Pendientes</span>,
                    con sus botones. Lo que se apruebe o rechace desde acá queda registrado en esta reunión.
                </p>
            @elseif($vista === 'orden')
                <p class="text-sm text-gray-500 max-w-3xl">
                    Lo que hoy espera al comité en <span class="font-semibold text-gray-700">Pendientes</span>: se arma solo
                    y cambia a medida que se envía a comité o se aprueba. Para decidir, entrá a Pendientes
                    o marcá la reunión como realizada.
                </p>
            @endif

            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                {{-- Pestañas por naturaleza --}}
                <div class="flex items-end gap-1 px-4 pt-3 border-b border-gray-100">
                    @foreach(array_intersect_key($naturalezas, $porNaturaleza) as $naturaleza => $cfg)
                        <button type="button" x-on:click="tab = '{{ $naturaleza }}'" title="{{ $cfg['ayuda'] }}"
                                class="px-4 py-2 -mb-px border-b-2 text-sm font-bold transition-colors"
                                :class="tab === '{{ $naturaleza }}'
                                    ? '{{ $naturaleza === 'baja' ? 'border-rose-500 text-rose-700' : 'border-indigo-500 text-indigo-700' }}'
                                    : 'border-transparent text-gray-400 hover:text-gray-600'">
                            {{ $cfg['label'] }}
                            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[11px]
                                         {{ $conteos[$vista][$naturaleza] === 0 ? 'bg-gray-50 text-gray-300' : ($naturaleza === 'baja' ? 'bg-rose-50 text-rose-700' : 'bg-indigo-50 text-indigo-700') }}">
                                {{ $conteos[$vista][$naturaleza] }}
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Filtro por tipo de elemento y por gerencia (D-096) --}}
                @if($tiposPresentes->count() > 1 || $gerenciaVigente)
                    <div class="px-4 py-3 border-b border-gray-100 flex flex-wrap items-center gap-2">
                        @if($tiposPresentes->count() > 1)
                        <button type="button" x-on:click="tipo = ''"
                                class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors"
                                :class="tipo === '' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'">Todos</button>
                        @foreach($tiposPresentes as $clave => $cfg)
                            <button type="button" x-on:click="tipo = '{{ $clave }}'"
                                    class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors"
                                    :class="tipo === '{{ $clave }}' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'">{{ $cfg['label'] }}</button>
                        @endforeach
                        @endif
                        @if($gerenciaVigente)
                            <button type="button" x-on:click="soloMia = ! soloMia"
                                    class="ml-auto px-2.5 py-1 rounded-full text-xs font-semibold transition-colors"
                                    :class="soloMia ? 'bg-violet-600 text-white' : 'bg-violet-50 text-violet-700 hover:bg-violet-100'">
                                Solo {{ $gerenciaVigente->nombre }}
                                <span class="opacity-70">({{ array_sum($conteosMia[$vista]) }})</span>
                            </button>
                        @endif
                    </div>
                @endif

                @foreach($porNaturaleza as $naturaleza => $filas)
                    <div x-show="tab === '{{ $naturaleza }}'" x-cloak>
                        @if(count($filas))
                            <ul class="divide-y divide-gray-100">
                                @foreach($filas as $fila)
                                    @include('gestionriesgos.reunion-comite.partials.fila', ['fila' => $fila, 'origen' => $vista, 'naturaleza' => $naturaleza, 'conAcciones' => $vista === 'orden' && $enCurso, 'reunionId' => $reunion->id, 'gerenciaVigente' => $gerenciaVigente])
                                @endforeach
                            </ul>
                        @else
                            <div class="px-6 py-10 text-center text-sm text-gray-400 italic">
                                @if($vista === 'orden')
                                    No hay {{ mb_strtolower($naturalezas[$naturaleza]['label']) }} esperando al comité.
                                @elseif($situacion === 'realizada')
                                    No se registraron {{ mb_strtolower($naturalezas[$naturaleza]['label']) }} en esta reunión.
                                @else
                                    Todavía no se registraron {{ mb_strtolower($naturalezas[$naturaleza]['label']) }} en esta reunión.
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

@if($ordenDelDia)
    @include('gestionriesgos.pendiente.partials.modal-detalle', ['reunionId' => $enCurso ? $reunion->id : null])
@endif
@if($enCurso)
    @livewire('gestion-riesgos.validacion-cascada-modal')
    @livewire('gestion-riesgos.actualizaciones.accion-actualizacion-modal')
@endif
@endsection
