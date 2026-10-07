@props(['componente'])

{{-- "Guardado" que aparece 2,5 s cuando la tarjeta con ese id de componente guardó (evento tarjeta-guardada). --}}
<span x-data="{ visible: false }"
      x-show="visible"
      x-cloak
      x-on:tarjeta-guardada.window="if ($event.detail.componente === '{{ $componente }}') { visible = true; setTimeout(() => visible = false, 2500) }"
      class="text-sm text-green-600">Guardado</span>
