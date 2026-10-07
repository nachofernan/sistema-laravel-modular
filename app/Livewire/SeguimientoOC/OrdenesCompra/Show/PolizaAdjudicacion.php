<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Póliza de garantía de adjudicación" (OC de servicios), con su modal de edición.
 */
class PolizaAdjudicacion extends Component
{
    use EditaOrdenCompra;

    /** '1' (sí), '0' (no) o '' (sin definir): el valor del <select>. */
    public string $poliza_adjudicacion = '';

    public ?string $poliza_adjudicacion_numero = null;

    public ?string $poliza_adjudicacion_fecha = null;

    public ?string $poliza_adjudicacion_vencimiento = null;

    public ?string $poliza_adjudicacion_observaciones = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

        $this->poliza_adjudicacion = $this->aSelectSiNo($this->oc->poliza_adjudicacion);
        $this->poliza_adjudicacion_numero = $this->oc->poliza_adjudicacion_numero;
        $this->poliza_adjudicacion_fecha = $this->aFechaDeInput($this->oc->poliza_adjudicacion_fecha);
        $this->poliza_adjudicacion_vencimiento = $this->aFechaDeInput($this->oc->poliza_adjudicacion_vencimiento);
        $this->poliza_adjudicacion_observaciones = $this->oc->poliza_adjudicacion_observaciones;

        $this->open = true;
    }

    /**
     * Guarda la póliza de adjudicación. Cubierto por: el_modal_de_poliza_de_adjudicacion_guarda_y_convierte_el_si_no.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate([
            'poliza_adjudicacion' => ['nullable', 'in:1,0'],
            'poliza_adjudicacion_numero' => ['nullable', 'string', 'max:50'],
            'poliza_adjudicacion_fecha' => ['nullable', 'date'],
            'poliza_adjudicacion_vencimiento' => ['nullable', 'date'],
            'poliza_adjudicacion_observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->oc->update([
            'poliza_adjudicacion' => $this->deSelectSiNo($this->poliza_adjudicacion),
            'poliza_adjudicacion_numero' => $this->poliza_adjudicacion_numero ?: null,
            'poliza_adjudicacion_fecha' => $this->poliza_adjudicacion_fecha ?: null,
            'poliza_adjudicacion_vencimiento' => $this->poliza_adjudicacion_vencimiento ?: null,
            'poliza_adjudicacion_observaciones' => $this->poliza_adjudicacion_observaciones ?: null,
        ]);

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.poliza-adjudicacion');
    }
}
