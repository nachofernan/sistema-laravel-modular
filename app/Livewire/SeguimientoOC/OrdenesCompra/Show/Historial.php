<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Tarjeta "Historial de cambios" del detalle. Se vuelve a dibujar cuando un modal guarda (evento oc-actualizada).
 */
class Historial extends Component
{
    public OrdenCompra $oc;

    public function mount(OrdenCompra $oc): void
    {
        $this->oc = OrdenCompra::visiblesPara(auth()->user())->findOrFail($oc->id);
    }

    #[On('oc-actualizada')]
    public function refrescar(): void
    {
        // Solo vuelve a dibujar: render() trae el historial actualizado.
    }

    public function render()
    {
        $historial = $this->oc->historial()->latest('id')->limit(30)->get();

        return view('livewire.seguimientooc.ordenes-compra.show.historial', [
            'historial' => $historial,
            'usuarios' => User::whereIn('id', $historial->pluck('user_id')->filter())->get()->keyBy('id'),
        ]);
    }
}
