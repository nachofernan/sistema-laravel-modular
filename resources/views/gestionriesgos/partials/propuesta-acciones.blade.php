{{--
    Botones de una propuesta pendiente (validar / aprobar / rechazar / retirar),
    ya resueltos contra la policy en x-gestionriesgos.propuesta-pendiente. Disparan
    'resolver-actualizacion', que atiende GestionActualizaciones. Al confirmar, el botón
    se deshabilita hasta que el bloque se vuelve a dibujar (no es un wire:click propio,
    así que wire:loading no aplica).
    Variables: $propuesta, $btn, $puedeValidar, $puedeAprobar, $puedeRechazar, $puedeRetirar.
--}}
@if($puedeValidar)
    <button type="button" class="{{ $btn }} bg-blue-600 text-white hover:bg-blue-700"
            onclick="if (confirm('¿Enviar esta propuesta a comité?')) { this.disabled = true; this.classList.add('opacity-50', 'cursor-wait'); Livewire.dispatch('resolver-actualizacion', { id: {{ $propuesta->id }}, accion: 'validar' }) }">
        Enviar a comité
    </button>
@endif
@if($puedeAprobar)
    <x-gestionriesgos.boton-aprobar-propuesta :actualizacionId="$propuesta->id" :clase="$btn.' bg-green-600 text-white hover:bg-green-700'" />
@endif
@if($puedeRechazar)
    <x-gestionriesgos.boton-rechazar :actualizacionId="$propuesta->id" :comite="$propuesta->estado?->nombre === 'validado'" :clase="$btn.' text-red-600 hover:bg-red-50'" />
@endif
@if($puedeCancelarEnvio ?? false)
    <button type="button" class="{{ $btn }} text-gray-500 hover:bg-gray-100"
            onclick="if (confirm('¿Cancelar el envío a comité? La propuesta vuelve a borrador.')) { this.disabled = true; this.classList.add('opacity-50', 'cursor-wait'); Livewire.dispatch('resolver-actualizacion', { id: {{ $propuesta->id }}, accion: 'cancelar_envio' }) }">
        Cancelar envío
    </button>
@endif
@if($puedeRetirar)
    <button type="button" class="{{ $btn }} text-gray-500 hover:bg-gray-100"
            onclick="if (confirm('¿Retirar tu propuesta?')) { this.disabled = true; this.classList.add('opacity-50', 'cursor-wait'); Livewire.dispatch('resolver-actualizacion', { id: {{ $propuesta->id }}, accion: 'cancelar' }) }">
        Retirar
    </button>
@endif
