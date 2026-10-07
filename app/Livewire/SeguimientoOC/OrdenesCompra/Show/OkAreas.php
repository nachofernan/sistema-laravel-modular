<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Documentación y OK de las áreas" (OC de servicios): el pedido de documentación al proveedor y, por cada área
 * (RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería y Legales), si su OK se necesita y la fecha en que lo dio.
 * Fecha vacía = pendiente. Un OK que no se necesita se muestra como «No aplica» y no genera alerta.
 */
class OkAreas extends Component
{
    use EditaOrdenCompra;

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
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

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

        $this->validate($reglas);

        $this->oc->update($datos);

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.ok-areas');
    }
}
