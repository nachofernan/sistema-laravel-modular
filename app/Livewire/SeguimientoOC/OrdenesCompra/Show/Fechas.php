<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use Livewire\Component;

/**
 * Tarjeta "Fechas" del detalle de una OC de servicios, con su modal de edición: inicio y fin según la OC, e inicio y fin reales.
 * El semáforo de los OK mira el inicio según la OC; el Acta Inicio (inicio real) es un dato de registro.
 * La fecha de OC suscripta es de la ficha principal y se edita en /edit.
 */
class Fechas extends Component
{
    use EditaOrdenCompra;

    private const CAMPOS = ['fecha_inicio_obra', 'fecha_inicio_real_obra', 'fecha_fin_obra', 'fecha_fin_real_obra'];

    public ?string $fecha_inicio_obra = null;

    public ?string $fecha_inicio_real_obra = null;

    public ?string $fecha_fin_obra = null;

    public ?string $fecha_fin_real_obra = null;

    protected array $messages = [
        'fecha_inicio_obra.date' => 'La fecha de inicio de obra no es válida.',
        'fecha_inicio_real_obra.date' => 'La fecha del Acta Inicio no es válida.',
        'fecha_fin_obra.date' => 'La fecha de fin de obra no es válida.',
        'fecha_fin_real_obra.date' => 'La fecha de fin real de obra no es válida.',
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
     * Guarda las fechas de obra. Cubierto por: el_modal_de_fechas_guarda_y_deja_el_cambio_en_el_historial.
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
        return view('livewire.seguimientooc.ordenes-compra.show.fechas');
    }
}
