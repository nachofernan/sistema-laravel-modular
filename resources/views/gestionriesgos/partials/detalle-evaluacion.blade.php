{{--
    Las preguntas de un cuestionario que cambiaron en un recálculo (Actualizacion::cambiosEvaluacion()),
    debajo de su fila «antes → después». Variables: $lineas (list<string>).
--}}
@if(!empty($lineas))
    <ul class="mt-1 space-y-0.5 text-[11px] leading-4 text-gray-600 list-disc pl-4">
        @foreach($lineas as $linea)
            <li>{{ $linea }}</li>
        @endforeach
    </ul>
@endif
