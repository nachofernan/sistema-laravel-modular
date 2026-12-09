<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show\Concerns;

use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Support\Facades\Auth;

/**
 * Cómo se registra un cambio en los controles de un riesgo, venga del bloque
 * Controles del riesgo (GestionControles) o del bloque Riesgos del control
 * (RiesgosControl, D-082). Siempre es un cambio del riesgo: en borrador se
 * sincroniza y queda en su historial; fuera de borrador se aplica en el acto o
 * queda una propuesta por elemento, según modoCambio(). El sync va sin atributos
 * de pivot, así conserva la evidencia de las relaciones que ya existían. Requiere
 * PropuestasEnBloque, con `$estadoModelo` y `$areaModelo` del riesgo cargados.
 * Hermano de CambiaPlanesDelRiesgo.
 * Tests: un_control_agrega_un_riesgo_en_borrador, un_control_propone_agregar_un_riesgo_validado.
 */
trait CambiaControlesDelRiesgo
{
    /**
     * Sincroniza `$sync` (todos los controles que el riesgo tiene que quedar teniendo,
     * keyed por id, incluidos los ocultos) o deja la propuesta. `$diffRel` es el
     * agrega/quita que pinta el historial. Devuelve qué pasó: 'borrador',
     * 'directo' o 'propuesta'.
     */
    private function registrarCambioControles(Riesgo $riesgo, array $sync, array $diffRel): string
    {
        if ($this->estadoModelo === 'borrador') {
            $riesgo->controles()->sync($sync);

            // Rastro en el historial también en borrador, si la selección cambió.
            if (! empty($diffRel)) {
                $riesgo->actualizaciones()->create([
                    'user_id' => Auth::id(),
                    'mensaje' => 'Controles de mitigación asociados',
                    'estado_id' => Estado::borrador()->id,
                    'data' => ['tipo' => 'edicion', 'diff' => ['relaciones' => ['controles' => $diffRel]]],
                ]);
            }

            return 'borrador';
        }

        $estadoId = $this->estadoParaActualizacion();

        if ($this->modoCambio() === 'directo') {
            $data = ['tipo' => 'cambio', 'relaciones' => ['controles' => ['sync' => $sync]]];
            if (! empty($diffRel)) {
                $data['diff'] = ['relaciones' => ['controles' => $diffRel]];
            }
            // Se aplica en el acto: activated_by hace que el historial lo rotule
            // "Cambios aplicados" y no "Cambios propuestos".
            $data['activated_by'] = Auth::user()->realname;
            $riesgo->controles()->sync($sync);
            $riesgo->actualizaciones()->create([
                'user_id' => Auth::id(),
                'mensaje' => 'Controles de mitigación actualizados',
                'estado_id' => $estadoId,
                'data' => $data,
            ] + $this->columnasComiteElegido());

            return 'directo';
        }

        // Fuera del modo directo, cada alta/baja es su propia propuesta.
        $this->proponerPorElemento($riesgo, 'controles', $diffRel, $estadoId, 'control');

        return 'propuesta';
    }
}
