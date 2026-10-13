<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Anticipo financiero" de una OC de materiales: sí/no y, si lleva, la fecha de pago (micromodal).
 * Con anticipo y sin fecha de pago, está pendiente de pago.
 */
class AnticipoFinanciero extends Component
{
    use EditaOrdenCompra;

    /** '1' (sí) o '0' (no): el valor del <select>. */
    public string $anticipo_financiero = '0';

    public ?string $anticipo_fecha_pago = null;

    protected array $messages = [
        'anticipo_fecha_pago.date' => 'La fecha de pago no es válida.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

        $this->anticipo_financiero = $this->oc->anticipo_financiero ? '1' : '0';
        $this->anticipo_fecha_pago = $this->aFechaDeInput($this->oc->anticipo_fecha_pago);
        $this->open = true;
    }

    /**
     * Guarda el sí/no del anticipo y su fecha de pago; sin anticipo no queda fecha.
     * Cubierto por: el_micromodal_de_anticipo_guarda_el_si_no_y_la_fecha_de_pago.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate([
            'anticipo_financiero' => ['required', 'in:1,0'],
            'anticipo_fecha_pago' => ['nullable', 'date'],
        ]);

        $lleva = $this->anticipo_financiero === '1';

        $this->oc->update([
            'anticipo_financiero' => $lleva,
            'anticipo_fecha_pago' => $lleva ? ($this->anticipo_fecha_pago ?: null) : null,
        ]);

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.anticipo-financiero');
    }
}
