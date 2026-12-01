<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tarjeta "Póliza de garantía de fondo de reparo" (OC de servicios), con su modal de edición. La fecha en que se debe
 * devolver no se carga: es el fin real de obra más un año, y la tarjeta avisa cuando se acerca (OrdenCompra::alertaDeReparo).
 * La devolución confirmada por el proveedor puede llevar el PDF del correo.
 */
class PolizaReparo extends Component
{
    use EditaOrdenCompra;
    use WithFileUploads;

    private const COLECCION_DEL_CORREO = 'poliza_reparo_devolucion';

    /** '1' (sí), '0' (no) o '' (sin definir): el valor del <select>. */
    public string $poliza_reparo = '';

    public ?string $poliza_reparo_numero = null;

    public ?string $poliza_reparo_fecha = null;

    public ?string $poliza_reparo_devolucion_ok_proveedor = null;

    public ?string $poliza_reparo_observaciones = null;

    /** PDF del correo de devolución elegido en el modal, a guardar junto con el resto. */
    public $pdf = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
        'pdf.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();
        $this->reset('pdf');

        $this->poliza_reparo = $this->aSelectSiNo($this->oc->poliza_reparo);
        $this->poliza_reparo_numero = $this->oc->poliza_reparo_numero;
        $this->poliza_reparo_fecha = $this->aFechaDeInput($this->oc->poliza_reparo_fecha);
        $this->poliza_reparo_devolucion_ok_proveedor = $this->aFechaDeInput($this->oc->poliza_reparo_devolucion_ok_proveedor);
        $this->poliza_reparo_observaciones = $this->oc->poliza_reparo_observaciones;

        $this->open = true;
    }

    /**
     * Guarda la póliza de fondo de reparo y, si se eligió, el PDF del correo de devolución.
     * Cubierto por: el_modal_de_poliza_de_reparo_guarda_y_deja_el_cambio_en_el_historial y
     * el_correo_de_devolucion_de_la_poliza_de_reparo_se_sube_y_se_quita_desde_el_modal.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate([
            'poliza_reparo' => ['nullable', 'in:1,0'],
            'poliza_reparo_numero' => ['nullable', 'string', 'max:50'],
            'poliza_reparo_fecha' => ['nullable', 'date'],
            'poliza_reparo_devolucion_ok_proveedor' => ['nullable', 'date'],
            'poliza_reparo_observaciones' => ['nullable', 'string', 'max:1000'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $this->oc->update([
            'poliza_reparo' => $this->deSelectSiNo($this->poliza_reparo),
            'poliza_reparo_numero' => $this->poliza_reparo_numero ?: null,
            'poliza_reparo_fecha' => $this->poliza_reparo_fecha ?: null,
            'poliza_reparo_devolucion_ok_proveedor' => $this->poliza_reparo_devolucion_ok_proveedor ?: null,
            'poliza_reparo_observaciones' => $this->poliza_reparo_observaciones ?: null,
        ]);

        if ($this->pdf) {
            $this->oc->subirVersion(self::COLECCION_DEL_CORREO, $this->pdf);
        }

        $this->reset('pdf');
        $this->cerrarYAvisar();
    }

    /**
     * Quita la versión actual del PDF del correo de devolución.
     * Cubierto por: el_correo_de_devolucion_de_la_poliza_de_reparo_se_sube_y_se_quita_desde_el_modal.
     */
    public function quitarPdf(): void
    {
        $this->exigirEdicion();

        $this->oc->quitarVersionActual(self::COLECCION_DEL_CORREO);

        $this->dispatch('oc-actualizada');
    }

    #[On('oc-actualizada')]
    public function refrescar(): void
    {
        // Solo vuelve a dibujar: la fecha de devolución depende del fin real de obra, que se edita en la tarjeta de fechas.
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.poliza-reparo');
    }
}
