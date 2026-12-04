<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show\Concerns;

use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Support\Facades\Auth;

/**
 * Cómo se registra un cambio en los planes de acción de un riesgo, venga del
 * bloque Planes del riesgo (GestionPlanes) o del bloque Riesgos del plan
 * (RiesgosPlan, D-071). Siempre es un cambio del riesgo: en borrador se
 * sincroniza y queda en su historial; fuera de borrador se aplica en el acto o
 * queda una propuesta por elemento, según modoCambio(). Requiere PropuestasEnBloque,
 * con `$estadoModelo` y `$areaModelo` del riesgo cargados.
 * Tests: un_plan_agrega_un_riesgo_en_borrador,
 * un_plan_propone_agregar_un_riesgo_validado.
 */
trait CambiaPlanesDelRiesgo
{
    /**
     * Sincroniza `$sync` (todos los planes que el riesgo tiene que quedar teniendo,
     * keyed por id, incluidos los ocultos) o deja la propuesta. `$diffRel` es el
     * agrega/quita que pinta el historial. Devuelve qué pasó: 'borrador',
     * 'directo' o 'propuesta'.
     */
    private function registrarCambioPlanes(Riesgo $riesgo, array $sync, array $diffRel): string
    {
        if ($this->estadoModelo === 'borrador') {
            $riesgo->planesAccion()->sync($sync);

            // Rastro en el historial también en borrador, si la selección cambió.
            if (! empty($diffRel)) {
                $riesgo->actualizaciones()->create([
                    'user_id' => Auth::id(),
                    'mensaje' => 'Planes de acción asociados',
                    'estado_id' => Estado::borrador()->id,
                    'data' => ['tipo' => 'edicion', 'diff' => ['relaciones' => ['planesAccion' => $diffRel]]],
                ]);
            }

            return 'borrador';
        }

        $estadoId = $this->estadoParaActualizacion();

        if ($this->modoCambio() === 'directo') {
            $data = ['tipo' => 'cambio', 'relaciones' => ['planesAccion' => ['sync' => $sync]]];
            if (! empty($diffRel)) {
                $data['diff'] = ['relaciones' => ['planesAccion' => $diffRel]];
            }
            // Se aplica en el acto: activated_by hace que el historial lo rotule
            // "Cambios aplicados" y no "Cambios propuestos".
            $data['activated_by'] = Auth::user()->realname;
            $riesgo->planesAccion()->sync($sync);
            $riesgo->actualizaciones()->create([
                'user_id' => Auth::id(),
                'mensaje' => 'Planes de acción asociados actualizados',
                'estado_id' => $estadoId,
                'data' => $data,
            ] + $this->columnasComiteElegido());

            return 'directo';
        }

        // Fuera del modo directo, cada alta/baja es su propia propuesta.
        $this->proponerPorElemento($riesgo, 'planesAccion', $diffRel, $estadoId, 'plan de acción');

        return 'propuesta';
    }
}
