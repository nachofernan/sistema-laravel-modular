<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tarjeta "Archivo" del detalle: el PDF de la OC, con sus versiones (subir uno nuevo no borra el anterior). Ve y baja
 * los PDF quien puede ver la OC; sube versiones nuevas y quita la actual quien puede editar.
 */
class Archivo extends Component
{
    use EditaOrdenCompra;
    use WithFileUploads;

    public $pdf;

    protected array $messages = [
        'pdf.required' => 'Elegí un archivo PDF.',
        'pdf.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
    ];

    /**
     * Sube una versión nueva del PDF (la anterior se conserva).
     * Cubierto por: subir_una_segunda_version_conserva_la_anterior_y_la_actual_es_la_ultima.
     */
    public function subir(): void
    {
        $this->exigirEdicion();

        $this->validate(['pdf' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $this->oc->subirVersion('archivo', $this->pdf);

        $this->reset('pdf');
        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    /**
     * Quita la versión actual del PDF (la anterior vuelve a ser la actual).
     * Cubierto por: quitar_la_version_actual_deja_como_actual_la_anterior_y_queda_en_el_historial.
     */
    public function quitar(): void
    {
        $this->exigirEdicion();

        $this->oc->quitarVersionActual('archivo');

        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.archivo', ['archivo' => $this->oc->archivo()]);
    }
}
