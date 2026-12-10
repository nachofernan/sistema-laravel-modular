import './bootstrap';

import Alpine from 'alpinejs'
import focus from '@alpinejs/focus'
import { grafico } from './graficos'

// Registrar el plugin Focus ANTES de iniciar Alpine
Alpine.plugin(focus)

// Componentes Alpine propios. Se registran en alpine:init sobre la instancia que
// termine arrancando (la de Livewire o la de acá abajo).
document.addEventListener('alpine:init', () => {
    window.Alpine.data('grafico', grafico)
})

// Iniciar Alpine solo si Livewire no lo ha hecho ya
if (!window.Alpine) {
    window.Alpine = Alpine
    Alpine.start()
}