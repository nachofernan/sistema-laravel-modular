<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show;

use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Tarjeta de "Valor" de riesgo/show, en tres escalones (D-088): inherente
 * (impacto + probabilidad), residual (menos los controles) y gestionado (menos
 * los planes), con la cuenta por eje (Riesgo::desgloseEjes()). Se refresca sola con
 * 'riesgo-actualizado' (lo emiten el resto de los bloques al persistir) y,
 * mientras se editan Controles o Planes, muestra el residual y el gestionado que
 * esos bloques emiten con 'residual-actualizado' (Alpine, sin tocar la DB).
 * Los datos descriptivos del riesgo viven en FichaRiesgo.
 */
class InfoRiesgo extends Component
{
    public int $riesgoId;

    public function mount(Riesgo $riesgo): void
    {
        $this->riesgoId = $riesgo->id;
    }

    #[On('riesgo-actualizado')]
    public function refrescar(): void
    {
        // Sin cuerpo: cualquier acción de un componente Livewire dispara su
        // render() de nuevo, así que sólo hace falta que el evento llegue acá.
    }

    public function render()
    {
        $riesgo = Riesgo::with([
            'controles.estado',
            'planesAccion.estado',
            'planesAccion.tareas.estado',
            'tipoRiesgo',
            'area',
            'user',
            'estado',
        ])->findOrFail($this->riesgoId);

        // Propuestas pendientes que moverían el valor (impacto/probabilidad), para avisarlo acá.
        $propuestasValor = $riesgo->actualizaciones()->propuestasPendientes('campos')->get()
            ->filter(fn ($p) => isset($p->data['diff']['campos']['impacto']) || isset($p->data['diff']['campos']['probabilidad']));

        $puedeActualizar = Auth::user()->can('proponer', $riesgo);

        return view('livewire.gestionriesgos.riesgo.show.info-riesgo', [
            'riesgo' => $riesgo,
            'puedeRecalcular' => $puedeActualizar && $riesgo->motivoBloqueoRecalculo(Auth::user()) === null,
            'propuestasValor' => $propuestasValor,
        ]);
    }
}
