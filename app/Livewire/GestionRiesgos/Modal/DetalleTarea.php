<?php

namespace App\Livewire\GestionRiesgos\Modal;

use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Tarea;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal de trabajo de una Tarea (D-092), abierto con el evento global 'ver-tarea'
 * (desde la lista de tareas del plan, o un modal de otra entidad relacionada):
 * encabezado con sus datos y la FichaTarea compacta embebida (aviso de fecha,
 * propuestas con sus acciones y edición). Notas, área e historial siguen en la
 * página de la tarea. Con foco 'editar' abre la ficha editando.
 * Tests: el_modal_de_la_tarea_embebe_la_ficha_compacta, el_foco_editar_abre_la_ficha_editando.
 */
class DetalleTarea extends Component
{
    public bool $abierto = false;

    public ?Tarea $tarea = null;

    /** null | 'editar'. */
    public ?string $foco = null;

    /** Cuenta las aperturas: va en la clave de los componentes embebidos para remontarlos. */
    public int $apertura = 0;

    /**
     * planesAccion.riesgos filtrados por visibilidad: los riesgos cuelgan del plan,
     * no de la tarea (axioma 1 + scopeVisiblePara), ver DetalleObjetivo::abrir().
     */
    #[On('ver-tarea')]
    public function abrir(int $id, ?string $foco = null): void
    {
        $this->foco = $foco === 'editar' ? $foco : null;
        $this->apertura++;
        $this->cargar($id);
    }

    /**
     * Un cambio guardado en la ficha embebida, o una propuesta resuelta por el
     * GestionActualizaciones de la página de fondo: se refresca el encabezado.
     */
    #[On('tarea-actualizado')]
    #[On('plan-actualizado')]
    #[On('riesgo-actualizado')]
    #[On('objetivo-actualizado')]
    public function refrescar(): void
    {
        if ($this->abierto && $this->tarea) {
            $this->cargar($this->tarea->id);
        }
    }

    private function cargar(int $id): void
    {
        $this->tarea = Tarea::with([
            'estado', 'area', 'user', 'planesAccion.estado',
            'planesAccion.riesgos' => fn ($q) => $q->visiblePara(Auth::user()),
            'planesAccion.riesgos.estado', 'planesAccion.riesgos.tipoRiesgo',
        ])->find($id);

        if ($this->tarea) {
            $planes = Estado::ordenarColeccion($this->tarea->planesAccion);
            $planes->each(fn ($p) => $p->setRelation('riesgos', Estado::ordenarColeccion($p->riesgos)));
            $this->tarea->setRelation('planesAccion', $planes);
        }

        $this->abierto = (bool) $this->tarea;
    }

    public function cerrar(): void
    {
        $this->abierto = false;
        $this->tarea = null;
        $this->foco = null;
    }

    public function render()
    {
        return view('livewire.gestionriesgos.modal.detalle-tarea');
    }
}
