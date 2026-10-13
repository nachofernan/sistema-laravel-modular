<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tarjeta "Documentación y OK de las áreas" (OC de servicios). Cada bloque se edita por separado, en su propio modal:
 * el pedido de documentación al proveedor (fecha y PDF del correo) y el OK de cada área (RRHH, Seguridad e Higiene, Medio
 * Ambiente, Tesorería y Legales): si se necesita, la fecha en que lo dio y, opcionalmente, el PDF de su respuesta.
 * Legales tiene además sus dos pasos previos, porque el proveedor nunca trata con Legales. Fecha vacía = pendiente.
 * Un OK que no se necesita se muestra como «No aplica» y no genera alerta.
 */
class OkAreas extends Component
{
    use EditaOrdenCompra;
    use WithFileUploads;

    /** El bloque que se está editando en el modal. */
    private const PEDIDO = 'pedido';

    /** PEDIDO o la clave de un área (OrdenCompra::AREAS_OK); null con el modal cerrado. */
    public ?string $enEdicion = null;

    /** La fecha del bloque: la del pedido de documentación o la del OK del área. */
    public ?string $fecha = null;

    public bool $requiere = true;

    /** Solo Legales: los dos pasos previos a su OK. */
    public ?string $fecha_proveedor_produccion = null;

    public ?string $fecha_produccion_legales = null;

    /** PDF elegido en el modal, a guardar junto con el resto. */
    public $pdf = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
        'pdf.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
    ];

    public function editarPedido(): void
    {
        $this->abrir(self::PEDIDO);

        $this->fecha = $this->aFechaDeInput($this->oc->fecha_pedido_documentacion);
    }

    public function editarArea(string $area): void
    {
        abort_unless(isset(OrdenCompra::AREAS_OK[$area]), 422);

        $this->abrir($area);

        $this->fecha = $this->aFechaDeInput($this->oc->{"fecha_ok_$area"});
        $this->requiere = (bool) $this->oc->{"requiere_ok_$area"};
        $this->fecha_proveedor_produccion = $this->aFechaDeInput($this->oc->fecha_legales_proveedor_produccion);
        $this->fecha_produccion_legales = $this->aFechaDeInput($this->oc->fecha_legales_produccion_legales);
    }

    /**
     * Guarda el bloque que está abierto en el modal: el pedido de documentación o el OK de un área, con su PDF si se eligió uno.
     * Cubierto por: el_modal_de_un_area_guarda_solo_su_ok_y_deja_el_cambio_en_el_historial,
     * el_modal_de_legales_guarda_sus_tres_fechas y el_modal_del_pedido_de_documentacion_guarda_la_fecha_y_el_pdf.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $esPedido = $this->enEdicion === self::PEDIDO;
        abort_unless($esPedido || isset(OrdenCompra::AREAS_OK[$this->enEdicion]), 422);

        $this->validate([
            'fecha' => ['nullable', 'date'],
            'requiere' => ['boolean'],
            'fecha_proveedor_produccion' => ['nullable', 'date'],
            'fecha_produccion_legales' => ['nullable', 'date'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        if ($esPedido) {
            $this->oc->update(['fecha_pedido_documentacion' => $this->fecha ?: null]);
        } else {
            $datos = [
                "fecha_ok_{$this->enEdicion}" => $this->fecha ?: null,
                "requiere_ok_{$this->enEdicion}" => $this->requiere,
            ];

            if ($this->enEdicion === 'legales') {
                $datos['fecha_legales_proveedor_produccion'] = $this->fecha_proveedor_produccion ?: null;
                $datos['fecha_legales_produccion_legales'] = $this->fecha_produccion_legales ?: null;
            }

            $this->oc->update($datos);
        }

        if ($this->pdf) {
            $esPedido
                ? $this->oc->reemplazarAdjunto('pedido_documentacion', $this->pdf)
                : $this->oc->reemplazarOkArchivo($this->enEdicion, $this->pdf);
        }

        $this->reset('pdf', 'enEdicion');
        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    /**
     * Quita el PDF del pedido de documentación o el del OK de un área.
     * Cubierto por: quitar_el_pdf_de_un_ok_lo_borra_y_queda_en_el_historial.
     */
    public function quitarPdf(string $bloque): void
    {
        $this->exigirEdicion();
        abort_unless($bloque === self::PEDIDO || isset(OrdenCompra::AREAS_OK[$bloque]), 422);

        $bloque === self::PEDIDO
            ? $this->oc->quitarAdjunto('pedido_documentacion')
            : $this->oc->quitarOkArchivo($bloque);

        $this->oc->unsetRelation('media');
        $this->dispatch('oc-actualizada');
    }

    #[On('oc-actualizada')]
    public function refrescar(): void
    {
        // Solo vuelve a dibujar: el aviso de alerta depende del inicio de obra, que se edita en la tarjeta de fechas.
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.ok-areas');
    }

    private function abrir(string $bloque): void
    {
        $this->resetErrorBag();
        $this->reset('pdf', 'fecha', 'fecha_proveedor_produccion', 'fecha_produccion_legales');

        $this->enEdicion = $bloque;
        $this->open = true;
    }
}
