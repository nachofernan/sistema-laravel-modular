{{-- Vista previa del residual del riesgo con lo que se está armando en el modal de controles o planes (D-067). --}}
@props(['total', 'residual'])
<div class="flex items-center justify-between rounded-lg border border-dashed border-indigo-300 bg-indigo-50/60 px-3 py-2 text-xs text-indigo-800">
    <span>Con lo que estás armando</span>
    <span class="tabular-nums">total <strong>{{ $total }}</strong> · residual <strong class="text-sm">{{ $residual }}</strong></span>
</div>
