<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Póliza de anticipo financiero": un solo sí/no (micromodal). Se usa sobre todo en materiales.
 */
class PolizaAnticipo extends Component
{
    use EditaOrdenCompra;

    /** '1' (sí), '0' (no) o '' (sin definir): el valor del <select>. */
    public string $poliza_anticipo = '';

    public function editar(): void
    {
        $this->poliza_anticipo = $this->aSelectSiNo($this->oc->poliza_anticipo);
        $this->open = true;
    }

    /**
     * Guarda el sí/no de la póliza de anticipo. Cubierto por: el_micromodal_de_anticipo_guarda_el_si_no_y_rechaza_otros_valores.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate(['poliza_anticipo' => ['nullable', 'in:1,0']]);

        $this->oc->update(['poliza_anticipo' => $this->deSelectSiNo($this->poliza_anticipo)]);

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.poliza-anticipo');
    }
}
