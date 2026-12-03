{{--
    Badge "Comité N° X · dd/mm/aaaa" de una reunión de comité (D-061); enlaza a su ficha
    si quien mira puede verla. Variables: $reunion (ReunionComite), $clase (padding).
--}}
@php $estilo = 'font-semibold text-violet-700 bg-violet-50 rounded-md py-0.5 '.($clase ?? 'px-2'); @endphp
@can('view', $reunion)
    <a href="{{ route('gestionriesgos.reuniones-comite.show', $reunion) }}" class="{{ $estilo }} hover:bg-violet-100">
        Comité N° {{ $reunion->numero }} · {{ $reunion->fecha->format('d/m/Y') }}
    </a>
@else
    <span class="{{ $estilo }}">Comité N° {{ $reunion->numero }} · {{ $reunion->fecha->format('d/m/Y') }}</span>
@endcan
