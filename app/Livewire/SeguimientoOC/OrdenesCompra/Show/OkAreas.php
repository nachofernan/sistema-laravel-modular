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
 * Legales tiene además sus dos pasos previos, porque el proveedor nunca trata con Legales, y RRHH el límite de ingreso a planta. Fecha vacía = pendiente.
 * Un OK que no se necesita se muestra como «No aplica» y no genera alerta.
 * Los PDF (con su historial de versiones) se ven dentro del modal, en dos columnas: fechas y documentación. Quien solo puede
 * ver abre el mismo modal en modo lectura (abrir no cambia nada; guardar y quitar exigen el permiso de editar).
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

    /** Solo RRHH: hasta cuándo puede entrar a planta el personal contratado por la OC. */
    public ?string $fecha_limite_ingreso = null;

    /** Solo Legales: los dos pasos previos a su OK. */
    public ?string $fecha_proveedor_produccion = null;

    public ?string $fecha_produccion_legales = null;

    /** PDF elegido en el modal, a guardar junto con el resto. En Legales es el del tercer paso (el OK en sí). */
    public $pdf = null;

    /** Solo Legales: el PDF de los dos primeros pasos (el del tercero es $pdf). */
    public $pdf_proveedor_produccion = null;

    public $pdf_produccion_legales = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
        'pdf.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
        'pdf_proveedor_produccion.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf_proveedor_produccion.max' => 'El PDF no puede pesar más de 10 MB.',
        'pdf_produccion_legales.mimes' => 'El archivo tiene que ser un PDF.',
        'pdf_produccion_legales.max' => 'El PDF no puede pesar más de 10 MB.',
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
        $this->fecha_limite_ingreso = $this->aFechaDeInput($this->oc->fecha_limite_ingreso_planta);
        $this->fecha_proveedor_produccion = $this->aFechaDeInput($this->oc->fecha_legales_proveedor_produccion);
        $this->fecha_produccion_legales = $this->aFechaDeInput($this->oc->fecha_legales_produccion_legales);
    }

    /**
     * Guarda el bloque que está abierto en el modal: el pedido de documentación o el OK de un área, con su PDF si se eligió uno.
     * Cubierto por: el_modal_de_un_area_guarda_solo_su_ok_y_deja_el_cambio_en_el_historial,
     * el_modal_de_legales_guarda_sus_tres_fechas, el_modal_de_rrhh_guarda_el_limite_de_ingreso_y_queda_en_el_historial y el_modal_del_pedido_de_documentacion_guarda_la_fecha_y_el_pdf.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $esPedido = $this->enEdicion === self::PEDIDO;
        abort_unless($esPedido || isset(OrdenCompra::AREAS_OK[$this->enEdicion]), 422);

        $this->validate([
            'fecha' => ['nullable', 'date'],
            'requiere' => ['boolean'],
            'fecha_limite_ingreso' => ['nullable', 'date'],
            'fecha_proveedor_produccion' => ['nullable', 'date'],
            'fecha_produccion_legales' => ['nullable', 'date'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'pdf_proveedor_produccion' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'pdf_produccion_legales' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        if ($esPedido) {
            $this->oc->update(['fecha_pedido_documentacion' => $this->fecha ?: null]);
        } else {
            $datos = [
                "fecha_ok_{$this->enEdicion}" => $this->fecha ?: null,
                "requiere_ok_{$this->enEdicion}" => $this->requiere,
            ];

            if ($this->enEdicion === 'rrhh') {
                $datos['fecha_limite_ingreso_planta'] = $this->fecha_limite_ingreso ?: null;
            }

            if ($this->enEdicion === 'legales') {
                $datos['fecha_legales_proveedor_produccion'] = $this->fecha_proveedor_produccion ?: null;
                $datos['fecha_legales_produccion_legales'] = $this->fecha_produccion_legales ?: null;
            }

            $this->oc->update($datos);
        }

        if ($esPedido) {
            if ($this->pdf) {
                $this->oc->subirVersion('pedido_documentacion', $this->pdf);
            }
        } else {
            if ($this->enEdicion === 'legales') {
                if ($this->pdf_proveedor_produccion) {
                    $this->oc->subirVersion('legales_proveedor_produccion', $this->pdf_proveedor_produccion);
                }
                if ($this->pdf_produccion_legales) {
                    $this->oc->subirVersion('legales_produccion_legales', $this->pdf_produccion_legales);
                }
            }
            if ($this->pdf) {
                $this->oc->subirVersion("ok_{$this->enEdicion}", $this->pdf);
            }
        }

        $this->reset('pdf', 'pdf_proveedor_produccion', 'pdf_produccion_legales', 'enEdicion');
        $this->oc->unsetRelation('media');
        $this->cerrarYAvisar();
    }

    /**
     * Quita la versión actual del PDF del pedido de documentación, el de uno de los dos primeros pasos de Legales, o el del
     * OK de un área (el tercer paso de Legales incluido, que es su mismo OK); la anterior vuelve a ser la actual. Cubierto por: quitar_el_pdf_de_un_ok_lo_borra_y_queda_en_el_historial.
     */
    public function quitarPdf(string $bloque): void
    {
        $this->exigirEdicion();
        abort_unless(
            $bloque === self::PEDIDO || isset(OrdenCompra::AREAS_OK[$bloque]) || isset(OrdenCompra::ADJUNTOS[$bloque]),
            422,
        );

        $this->oc->quitarVersionActual(match (true) {
            $bloque === self::PEDIDO => 'pedido_documentacion',
            isset(OrdenCompra::ADJUNTOS[$bloque]) => $bloque,
            default => "ok_$bloque",
        });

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
        $this->reset('pdf', 'pdf_proveedor_produccion', 'pdf_produccion_legales', 'fecha', 'fecha_limite_ingreso', 'fecha_proveedor_produccion', 'fecha_produccion_legales');

        $this->enEdicion = $bloque;
        $this->open = true;
    }
}
