{{--
    Reunión de comité de la aprobación vigente de un elemento aprobado (D-039, D-061),
    junto al badge de estado. Variables: $item (el modelo), $comite (ReunionComite|null,
    de Actualizacion::comiteVigenteDe(), calculado en el show() del controlador).
--}}
@if($item->estado?->nombre === 'aprobado')
    <span class="inline-flex items-center gap-1.5">
        @if($comite)
            @include('gestionriesgos.partials.etiqueta-reunion-comite', ['reunion' => $comite, 'clase' => 'px-1.5'])
        @else
            <span class="text-gray-400">Sin comité</span>
        @endif
        @can('registrarComite', [\App\Models\GestionRiesgos\Actualizacion::class, $item])
            <x-gestionriesgos.boton-cargar-comite :comite="$comite" />
        @endcan
    </span>
@endif
