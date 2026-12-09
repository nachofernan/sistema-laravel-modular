<?php

namespace App\Http\Controllers\GestionRiesgos\Concerns;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Rechazo y cancelación de envío de un elemento (Riesgo, Control, Objetivo, PlanAccion,
 * Tarea). Lo usan sus *Controller::rechazar() y cancelarEnvio().
 * - Todo rechazo lleva motivo (D-031).
 * - El de algo que espera al comité (validado) lo dictamina el comité (D-083): pide la reunión
 *   y el destino, que puede ser volver a borrador o borrarse. El de un borrador lo borra, como
 *   siempre.
 * - Cancelar el envío devuelve a borrador algo que espera al comité, sin dictamen y con
 *   motivo opcional.
 * Tests: rechazar_un_elemento_sin_motivo_no_cambia_nada, RechazoComiteDestinoTest.
 */
trait RechazaElemento
{
    protected function motivoRechazo(Request $request): string
    {
        return $request->validate(
            ['motivo' => 'required|string|min:3|max:2000'],
            ['motivo.required' => 'Contá por qué se rechaza.', 'motivo.min' => 'Contá por qué se rechaza.'],
        )['motivo'];
    }

    /**
     * Motivo, y si $entidad espera al comité, la reunión y el destino del rechazo.
     *
     * @return array{motivo:string, comite:?array, destino:string}
     */
    protected function datosRechazo(Request $request, Model $entidad): array
    {
        $motivo = $this->motivoRechazo($request);

        if ($entidad->estado?->nombre !== 'validado') {
            return ['motivo' => $motivo, 'comite' => null, 'destino' => 'borrado'];
        }

        $datos = $request->validate(Actualizacion::reglasRechazoComite(), Actualizacion::mensajesRechazoComite());

        return ['motivo' => $motivo, 'comite' => $datos['comite'], 'destino' => $datos['destino']];
    }

    /**
     * Aplica el rechazo: borra la entidad, o la devuelve a borrador sin marcas de envío, y lo
     * registra en su historial con la reunión si la hay. $despues corre en la misma
     * transacción (la tarea lo deja en sus planes).
     */
    protected function aplicarRechazo(Model $entidad, array $rechazo, ?callable $despues = null): void
    {
        DB::connection('gestionriesgos')->transaction(function () use ($entidad, $rechazo, $despues) {
            $usuario = Auth::user();

            if ($rechazo['destino'] === 'borrador') {
                $entidad->update(['estado_id' => Estado::borrador()->id] + $this->sinMarcasDeEnvio($entidad));
            } else {
                $entidad->update(['estado_id' => Estado::borrado()->id] + $this->conMarcasDeRechazo($entidad));
            }
            Actualizacion::registrarRechazo($entidad, $usuario, $rechazo['motivo'], $rechazo['comite'], $rechazo['destino']);

            $despues && $despues($usuario, $rechazo);
        });
    }

    /**
     * Cancela el envío a comité de $entidad (validada): vuelve a borrador, sin dictamen, y queda
     * en su historial con el motivo si lo dieron. Quien llama ya autorizó cancelarEnvio.
     */
    protected function cancelarEnvioDe(Request $request, Model $entidad, ?callable $despues = null): void
    {
        $motivo = $request->validate(['motivo' => 'nullable|string|max:2000'])['motivo'] ?? null;
        $motivo = filled($motivo) ? trim($motivo) : null;

        DB::connection('gestionriesgos')->transaction(function () use ($entidad, $motivo, $despues) {
            $usuario = Auth::user();
            $entidad->update(['estado_id' => Estado::borrador()->id] + $this->sinMarcasDeEnvio($entidad));
            Actualizacion::registrarEnvioCancelado($entidad, $usuario, $motivo);

            $despues && $despues($usuario, $motivo);
        });
    }

    /** Mensaje del flash tras rechazar: "{Riesgo} rechazado" o "{Riesgo} devuelto a borrador". */
    protected function mensajeRechazo(array $rechazo, string $rechazado, string $devuelto): string
    {
        return $rechazo['destino'] === 'borrador' ? $devuelto : $rechazado;
    }

    /** Sólo algunas entidades guardan quién las envió a comité; las que sí, se limpian. */
    private function sinMarcasDeEnvio(Model $entidad): array
    {
        return in_array('validado_por_id', $entidad->getFillable(), true)
            ? ['validado_por_id' => null, 'validado_en' => null]
            : [];
    }

    private function conMarcasDeRechazo(Model $entidad): array
    {
        return in_array('rechazado_por_id', $entidad->getFillable(), true)
            ? ['rechazado_por_id' => Auth::id(), 'rechazado_en' => now()]
            : [];
    }
}
