<?php

namespace App\Livewire\GestionRiesgos\Modal;

use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal de resumen rápido de un Control, abierto vía el evento global 'ver-control'
 * (ej. desde una fila de listado o un modal de otra entidad relacionada).
 */
class DetalleControl extends Component
{
    public bool $abierto = false;

    public ?Control $control = null;

    /** riesgos filtrados por visibilidad (axioma 1 + scopeVisiblePara), ver DetalleObjetivo::abrir(). */
    #[On('ver-control')]
    public function abrir(int $id): void
    {
        $this->control = Control::with([
            'estado', 'area', 'user',
            'riesgos' => fn ($q) => $q->visiblePara(Auth::user()),
            'riesgos.estado', 'riesgos.tipoRiesgo',
            // Lo que necesita el accessor valor_gestionado que muestra el modal (D-089).
            'riesgos.controles.estado', 'riesgos.planesAccion.estado', 'riesgos.planesAccion.tareas.estado',
        ])->find($id);

        if ($this->control) {
            $this->control->setRelation('riesgos', Estado::ordenarColeccion($this->control->riesgos));
        }

        $this->abierto = (bool) $this->control;
    }

    public function cerrar(): void
    {
        $this->abierto = false;
        $this->control = null;
    }

    public function render()
    {
        return view('livewire.gestionriesgos.modal.detalle-control');
    }
}
