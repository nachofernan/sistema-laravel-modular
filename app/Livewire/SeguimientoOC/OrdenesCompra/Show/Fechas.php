<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use Livewire\Component;

/**
 * Tarjeta "Fechas" del detalle de una OC, con su modal de edición (inicio, fin y fin real de obra).
 * La fecha de OC suscripta se muestra acá pero se edita en la ficha principal.
 */
class Fechas extends Component
{
    public OrdenCompra $oc;

    public bool $open = false;

    public ?string $fecha_inicio_obra = null;

    public ?string $fecha_fin_obra = null;

    public ?string $fecha_fin_real_obra = null;

    protected array $messages = [
        'fecha_inicio_obra.date' => 'La fecha de inicio de obra no es válida.',
        'fecha_fin_obra.date' => 'La fecha de fin de obra no es válida.',
        'fecha_fin_real_obra.date' => 'La fecha de fin real de obra no es válida.',
    ];

    public function mount(OrdenCompra $oc): void
    {
        $this->oc = $this->ordenVisible($oc);
    }

    public function editar(): void
    {
        $this->abrirConLosDatosActuales();
    }

    /**
     * Guarda las fechas de obra. Cubierto por: el_modal_de_fechas_guarda_y_deja_el_cambio_en_el_historial.
     */
    public function guardar(): void
    {
        // El @can de la vista no protege al componente: el chequeo va también acá.
        abort_unless(auth()->user()->can('SeguimientoOC/OC/Editar'), 403);
        $this->oc = $this->ordenVisible($this->oc);

        $this->validate([
            'fecha_inicio_obra' => ['nullable', 'date'],
            'fecha_fin_obra' => ['nullable', 'date'],
            'fecha_fin_real_obra' => ['nullable', 'date'],
        ]);

        $this->oc->update([
            'fecha_inicio_obra' => $this->fecha_inicio_obra ?: null,
            'fecha_fin_obra' => $this->fecha_fin_obra ?: null,
            'fecha_fin_real_obra' => $this->fecha_fin_real_obra ?: null,
        ]);

        $this->open = false;
        $this->dispatch('oc-actualizada');
        $this->dispatch('fechas-guardadas');
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.fechas');
    }

    private function abrirConLosDatosActuales(): void
    {
        $this->resetErrorBag();
        $this->fecha_inicio_obra = $this->oc->fecha_inicio_obra?->format('Y-m-d');
        $this->fecha_fin_obra = $this->oc->fecha_fin_obra?->format('Y-m-d');
        $this->fecha_fin_real_obra = $this->oc->fecha_fin_real_obra?->format('Y-m-d');
        $this->open = true;
    }

    /**
     * La OC solo si el usuario la puede ver (su área o subáreas); si no, 404.
     */
    private function ordenVisible(OrdenCompra $oc): OrdenCompra
    {
        return OrdenCompra::visiblesPara(auth()->user())->findOrFail($oc->id);
    }
}
