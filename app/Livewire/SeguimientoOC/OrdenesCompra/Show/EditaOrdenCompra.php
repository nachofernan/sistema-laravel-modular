<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use Illuminate\Support\Carbon;

/**
 * Lo común a las tarjetas del detalle con modal de edición: la OC, el modal abierto o cerrado,
 * y los chequeos de seguridad (el @can de la vista no protege a un componente Livewire).
 */
trait EditaOrdenCompra
{
    public OrdenCompra $oc;

    public bool $open = false;

    public function mount(OrdenCompra $oc): void
    {
        $this->oc = $this->ordenVisible($oc);
    }

    /**
     * Exige el permiso de editar y que la OC siga siendo visible para el usuario. Va al inicio de cada guardar().
     */
    protected function exigirEdicion(): void
    {
        abort_unless(auth()->user()->can('SeguimientoOC/OC/Editar'), 403);
        $this->oc = $this->ordenVisible($this->oc);
    }

    /**
     * Cierra el modal y avisa: a la tarjeta de historial (oc-actualizada) y al "Guardado" de esta tarjeta.
     */
    protected function cerrarYAvisar(): void
    {
        $this->open = false;
        $this->dispatch('oc-actualizada');
        $this->dispatch('tarjeta-guardada', componente: $this->getId());
    }

    /**
     * La OC solo si el usuario la puede ver (su área o subáreas); si no, 404.
     */
    private function ordenVisible(OrdenCompra $oc): OrdenCompra
    {
        return OrdenCompra::visiblesPara(auth()->user())->findOrFail($oc->id);
    }

    /** Fecha del modelo al formato del <input type="date">. */
    protected function aFechaDeInput(?Carbon $fecha): ?string
    {
        return $fecha?->format('Y-m-d');
    }

    /** Sí/no/sin definir del modelo al valor del <select>: '1', '0' o ''. */
    protected function aSelectSiNo(?bool $valor): string
    {
        return $valor === null ? '' : ($valor ? '1' : '0');
    }

    /** Valor del <select> sí/no/sin definir al del modelo: true, false o null. */
    protected function deSelectSiNo(?string $valor): ?bool
    {
        return $valor === null || $valor === '' ? null : $valor === '1';
    }
}
