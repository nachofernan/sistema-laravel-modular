<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tarjeta "Archivo" del detalle: el PDF de la OC (uno solo). Ve y baja el PDF quien puede ver la OC;
 * sube, reemplaza y quita quien puede editar.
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
     * Sube el PDF (reemplaza al anterior). Cubierto por: subir_un_pdf_lo_guarda_reemplaza_al_anterior_y_queda_en_el_historial.
     */
    public function subir(): void
    {
        $this->exigirEdicion();

        $this->validate(['pdf' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $this->oc->reemplazarArchivo($this->pdf);

        $this->reset('pdf');
        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    /**
     * Quita el PDF. Cubierto por: quitar_el_pdf_lo_borra_y_queda_en_el_historial.
     */
    public function quitar(): void
    {
        $this->exigirEdicion();

        $this->oc->quitarArchivo();

        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.archivo', ['archivo' => $this->oc->archivo()]);
    }
}
