<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Helpers\EmailHelper;
use App\Mail\SeguimientoOC\SolicitudOk;
use App\Models\SeguimientoOC\OrdenCompra;
use Livewire\Attributes\On;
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

    /** Modal «Solicitar OK»: el área a la que se le pide y el mail de destino (se escribe a mano). */
    public bool $solicitudAbierta = false;

    public ?string $solicitudArea = null;

    public string $solicitudEmail = '';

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

    public function abrirSolicitud(string $area): void
    {
        $this->exigirEdicion();
        abort_unless(in_array($area, self::AREAS, true), 422);

        $this->resetErrorBag();
        $this->solicitudArea = $area;
        $this->solicitudEmail = '';
        $this->solicitudAbierta = true;
    }

    /**
     * Manda el aviso «se solicita el OK» al mail escrito a mano. Va por la cola de mails con registro en email_logs
     * (EmailHelper) y queda anotado en el historial de la OC.
     * Cubierto por: solicitar_un_ok_encola_el_mail_y_queda_en_el_historial.
     */
    public function enviarSolicitud(): void
    {
        $this->exigirEdicion();
        abort_unless(in_array($this->solicitudArea, self::AREAS, true), 422);

        $this->validate(['solicitudEmail' => ['required', 'email', 'max:255']], [
            'solicitudEmail.required' => 'Escribí el mail de destino.',
            'solicitudEmail.email' => 'El mail no es válido.',
        ]);

        $nombreArea = OrdenCompra::AREAS_OK[$this->solicitudArea];

        EmailHelper::enviarPrioritario(
            $this->solicitudEmail,
            new SolicitudOk(
                $this->oc->numero_oc ?? 'sin número',
                $this->oc->proveedor?->razonsocial,
                $nombreArea,
                auth()->user()->name,
                $this->oc->fecha_pedido_documentacion?->format('d/m/Y'),
                route('seguimientooc.ordenes-compra.show', $this->oc->id),
            ),
            'seguimientooc_solicitud_ok',
            "OC {$this->oc->numero_oc} - solicitud de OK de {$nombreArea}",
            OrdenCompra::class,
            $this->oc->id,
        );

        $this->oc->registrarCambio("ok_{$this->solicitudArea}_solicitud", null, $this->solicitudEmail);

        $this->reset('solicitudAbierta', 'solicitudArea', 'solicitudEmail');
        $this->dispatch('oc-actualizada');
        $this->dispatch('tarjeta-guardada', componente: $this->getId());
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

    #[On('oc-actualizada')]
    public function refrescar(): void
    {
        // Solo vuelve a dibujar: el aviso de alerta depende del inicio de obra, que se edita en la tarjeta de fechas.
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.ok-areas');
    }
}
