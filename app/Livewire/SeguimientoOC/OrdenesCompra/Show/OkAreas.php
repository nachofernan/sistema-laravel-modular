<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tarjeta "Documentación y OK de las áreas" (OC de servicios): el pedido de documentación al proveedor y, por cada área
 * (RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería y Legales), si su OK se necesita, la fecha en que lo dio y,
 * opcionalmente, el PDF de su respuesta. Fecha vacía = pendiente. Un OK que no se necesita se muestra como «No aplica»
 * y no genera alerta.
 */
class OkAreas extends Component
{
    use EditaOrdenCompra;
    use WithFileUploads;

    /** PDF elegido por área (rrhh, seh, ...), a guardar junto con el resto del modal. */
    public array $pdfs = [];

    private const AREAS = ['rrhh', 'seh', 'ma', 'tesoreria', 'legales'];

    public ?string $fecha_pedido_documentacion = null;

    public ?string $fecha_ok_rrhh = null;

    public ?string $fecha_ok_seh = null;

    public ?string $fecha_ok_ma = null;

    public ?string $fecha_ok_tesoreria = null;

    public ?string $fecha_ok_legales = null;

    public bool $requiere_ok_rrhh = true;

    public bool $requiere_ok_seh = true;

    public bool $requiere_ok_ma = true;

    public bool $requiere_ok_tesoreria = true;

    public bool $requiere_ok_legales = true;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
        'pdfs.*.mimes' => 'El archivo tiene que ser un PDF.',
        'pdfs.*.max' => 'El PDF no puede pesar más de 10 MB.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();
        $this->reset('pdfs');

        $this->fecha_pedido_documentacion = $this->aFechaDeInput($this->oc->fecha_pedido_documentacion);

        foreach (self::AREAS as $area) {
            $this->{"fecha_ok_$area"} = $this->aFechaDeInput($this->oc->{"fecha_ok_$area"});
            $this->{"requiere_ok_$area"} = (bool) $this->oc->{"requiere_ok_$area"};
        }

        $this->open = true;
    }

    /**
     * Guarda el pedido de documentación, los OK y cuáles se necesitan.
     * Cubierto por: el_modal_de_ok_de_areas_guarda_y_deja_el_cambio_en_el_historial y
     * el_modal_de_ok_de_areas_permite_marcar_que_un_ok_no_se_necesita.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $reglas = ['fecha_pedido_documentacion' => ['nullable', 'date']];
        $datos = ['fecha_pedido_documentacion' => $this->fecha_pedido_documentacion ?: null];

        foreach (self::AREAS as $area) {
            $reglas["fecha_ok_$area"] = ['nullable', 'date'];
            $reglas["requiere_ok_$area"] = ['boolean'];
            $datos["fecha_ok_$area"] = $this->{"fecha_ok_$area"} ?: null;
            $datos["requiere_ok_$area"] = $this->{"requiere_ok_$area"};
        }

        $reglas['pdfs.*'] = ['nullable', 'file', 'mimes:pdf', 'max:10240'];

        $this->validate($reglas);

        $this->oc->update($datos);

        foreach (array_filter($this->pdfs) as $area => $pdf) {
            abort_unless(in_array($area, self::AREAS, true), 422);
            $this->oc->reemplazarOkArchivo($area, $pdf);
        }

        $this->reset('pdfs');
        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    /**
     * Quita el PDF adjunto al OK de un área. Cubierto por: quitar_el_pdf_de_un_ok_desde_el_modal.
     */
    public function quitarPdf(string $area): void
    {
        $this->exigirEdicion();
        abort_unless(in_array($area, self::AREAS, true), 422);

        $this->oc->quitarOkArchivo($area);

        $this->oc->unsetRelation('media');
        $this->dispatch('oc-actualizada');
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.ok-areas');
    }
}
