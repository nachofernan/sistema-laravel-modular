<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Póliza de garantía de fondo de reparo" (OC de servicios), con su modal de edición.
 */
class PolizaReparo extends Component
{
    use EditaOrdenCompra;

    /** '1' (sí), '0' (no) o '' (sin definir): el valor del <select>. */
    public string $poliza_reparo = '';

    public ?string $poliza_reparo_numero = null;

    public ?string $poliza_reparo_fecha = null;

    public ?string $poliza_reparo_fecha_devolucion = null;

    public ?string $poliza_reparo_devolucion_ok_proveedor = null;

    public ?string $poliza_reparo_observaciones = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

        $this->poliza_reparo = $this->aSelectSiNo($this->oc->poliza_reparo);
        $this->poliza_reparo_numero = $this->oc->poliza_reparo_numero;
        $this->poliza_reparo_fecha = $this->aFechaDeInput($this->oc->poliza_reparo_fecha);
        $this->poliza_reparo_fecha_devolucion = $this->aFechaDeInput($this->oc->poliza_reparo_fecha_devolucion);
        $this->poliza_reparo_devolucion_ok_proveedor = $this->aFechaDeInput($this->oc->poliza_reparo_devolucion_ok_proveedor);
        $this->poliza_reparo_observaciones = $this->oc->poliza_reparo_observaciones;

        $this->open = true;
    }

    /**
     * Guarda la póliza de fondo de reparo. Cubierto por: el_modal_de_poliza_de_reparo_guarda_y_deja_el_cambio_en_el_historial.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate([
            'poliza_reparo' => ['nullable', 'in:1,0'],
            'poliza_reparo_numero' => ['nullable', 'string', 'max:50'],
            'poliza_reparo_fecha' => ['nullable', 'date'],
            'poliza_reparo_fecha_devolucion' => ['nullable', 'date'],
            'poliza_reparo_devolucion_ok_proveedor' => ['nullable', 'date'],
            'poliza_reparo_observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->oc->update([
            'poliza_reparo' => $this->deSelectSiNo($this->poliza_reparo),
            'poliza_reparo_numero' => $this->poliza_reparo_numero ?: null,
            'poliza_reparo_fecha' => $this->poliza_reparo_fecha ?: null,
            'poliza_reparo_fecha_devolucion' => $this->poliza_reparo_fecha_devolucion ?: null,
            'poliza_reparo_devolucion_ok_proveedor' => $this->poliza_reparo_devolucion_ok_proveedor ?: null,
            'poliza_reparo_observaciones' => $this->poliza_reparo_observaciones ?: null,
        ]);

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.poliza-reparo');
    }
}
