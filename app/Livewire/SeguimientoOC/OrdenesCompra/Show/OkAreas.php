<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Documentación y OK de las áreas" (OC de servicios): pedido de documentación al proveedor y la fecha
 * de OK de RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería y Legales. Fecha vacía = pendiente.
 */
class OkAreas extends Component
{
    use EditaOrdenCompra;

    private const CAMPOS = [
        'fecha_pedido_documentacion',
        'fecha_ok_rrhh',
        'fecha_ok_seh',
        'fecha_ok_ma',
        'fecha_ok_tesoreria',
        'fecha_ok_legales',
    ];

    public ?string $fecha_pedido_documentacion = null;

    public ?string $fecha_ok_rrhh = null;

    public ?string $fecha_ok_seh = null;

    public ?string $fecha_ok_ma = null;

    public ?string $fecha_ok_tesoreria = null;

    public ?string $fecha_ok_legales = null;

    protected array $messages = [
        'date' => 'La fecha no es válida.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

        foreach (self::CAMPOS as $campo) {
            $this->$campo = $this->aFechaDeInput($this->oc->$campo);
        }

        $this->open = true;
    }

    /**
     * Guarda el pedido de documentación y los OK. Cubierto por: el_modal_de_ok_de_areas_guarda_y_deja_el_cambio_en_el_historial.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate(array_fill_keys(self::CAMPOS, ['nullable', 'date']));

        $this->oc->update(collect(self::CAMPOS)->mapWithKeys(fn ($campo) => [$campo => $this->$campo ?: null])->all());

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.ok-areas');
    }
}
