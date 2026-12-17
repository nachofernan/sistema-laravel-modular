<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Orden del día — Reunión de comité N° {{ $reunion->numero }}</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #7c3aed; padding-bottom: 5px; margin-bottom: 15px; }
        .subtitulo { text-align: center; color: #777; font-size: 10px; margin-top: -10px; margin-bottom: 15px; }
        .subseccion { font-weight: bold; margin: 14px 0 0; padding: 5px 10px; background-color: #f4f4f4; border-left: 4px solid #4f46e5; }
        .subseccion.alta { border-left-color: #059669; }
        .subseccion.baja { border-left-color: #be123c; color: #be123c; }
        .subseccion.rechazo { border-left-color: #b45309; color: #b45309; }

        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; vertical-align: top; }
        th { background-color: #f9f9f9; font-weight: bold; }

        .nota { color: #777; font-size: 9px; }
        .vacio { color: #777; font-style: italic; padding: 8px 0; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 9px; color: #777; border-top: 1px solid #eee; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin: 0;">ORDEN DEL DÍA — REUNIÓN DE COMITÉ N° {{ $reunion->numero }}</h2>
        <p style="margin: 4px 0 0;">{{ ucfirst($reunion->fecha->locale('es')->translatedFormat('l j \d\e F \d\e Y')) }}</p>
    </div>
    <p class="subtitulo">{{ $tratado ? 'Temas tratados en la reunión' : 'Lo que espera al comité en Pendientes' }} · generado por {{ $user->realname }} el {{ now()->format('d/m/Y H:i') }} hs</p>

    @php
        $naturalezas = ['alta' => 'Altas', 'cambio' => 'Cambios', 'baja' => 'Bajas', 'rechazo' => 'Rechazos'];
        $total = collect($colas)->flatten()->count();
    @endphp

    @if($total === 0)
        <p class="vacio">{{ $tratado ? 'No se resolvió nada en esta reunión.' : 'No hay nada esperando al comité por ahora.' }}</p>
    @endif

    @foreach($colas as $naturaleza => $claves)
        @if(count($claves))
            <p class="subseccion {{ $naturaleza }}">{{ $naturalezas[$naturaleza] }} ({{ count($claves) }})</p>
            <table>
                <thead>
                    <tr>
                        <th style="width: 4%">#</th>
                        <th style="width: 12%">Tipo</th>
                        <th style="width: 26%">Elemento</th>
                        <th style="width: 16%">Área</th>
                        <th>{{ match ($naturaleza) { 'alta' => $tratado ? 'Aprobado por' : 'Registrado por', 'baja', 'rechazo' => 'Motivo', default => 'Cambios' } }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($claves as $i => $clave)
                        @php $d = $detalles[$clave]; @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $d['tipo_label'] }}</td>
                            <td>
                                {{ $d['nombre'] }}
                                @if($d['junto_con'])
                                    <br><span class="nota">Junto con la baja de «{{ $d['junto_con'] }}»</span>
                                @endif
                                @if($d['revision_inicial'])
                                    <br><span class="nota">Revisión inicial</span>
                                @endif
                            </td>
                            <td>{{ $d['area'] }}</td>
                            <td>
                                @switch($naturaleza)
                                    @case('alta') {{ $d['propietario'] ?? '—' }} @break
                                    @case('baja') {{ $d['mensaje'] }} @break
                                    @case('rechazo')
                                        {{ $d['rechazo']['motivo'] }}
                                        <br><span class="nota">Rechazó {{ $d['rechazo']['por'] }} · {{ $d['rechazo']['destino'] }}</span>
                                        @break
                                    @default
                                        @foreach($d['lineas'] as $linea)
                                            {{ $linea }}<br>
                                        @endforeach
                                        @if($d['mensaje'])<span class="nota">“{{ $d['mensaje'] }}”</span>@endif
                                @endswitch
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    <div class="footer">
        Sistema de Gestión de Riesgos
    </div>
</body>
</html>
