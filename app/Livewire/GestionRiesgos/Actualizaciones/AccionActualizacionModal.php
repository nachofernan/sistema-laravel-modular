<?php

namespace App\Livewire\GestionRiesgos\Actualizaciones;

use App\Models\GestionRiesgos\Actualizacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal liviano para validar/aprobar/rechazar una Actualizacion puntual desde la
 * pantalla de Pendientes, sin abrir el historial completo de la entidad
 * (GestionActualizaciones) ni pasar por el análisis de cascada de
 * ValidacionCascadaModal (una Actualizacion no tiene prerequisitos como sí
 * tienen Riesgo/Control/Objetivo/PlanAccion/Tarea). Al confirmar no redirige:
 * cierra y avisa por evento de navegador para que la fila de Pendientes se
 * marque como resuelta, dejando el resto del listado intacto.
 */
class AccionActualizacionModal extends Component
{
    public bool $abierto = false;

    public ?int $actualizacionId = null;

    public string $accion = '';

    public string $mensaje = '';

    public string $entidadNombre = '';

    public array $diff = [];

    public ?string $error = null;

    /** Propuesta de eliminación (D-047): sólo cambia cómo se nombra la acción. */
    public bool $esBaja = false;

    /** Obligatorio al rechazar (D-031). */
    public string $motivo = '';

    /** Comité que dictamina la aprobación (D-039, opcional) o el rechazo de lo validado (D-083, obligatorio). */
    public array $comite = ['reunion_id' => null];

    /** Rechazo del comité (D-083): 'borrador' o 'borrado'. */
    public string $destino = '';

    /** Si el rechazo lo dictamina el comité (la propuesta espera al comité). */
    public bool $rechazoDeComite = false;

    #[On('abrir-accion-actualizacion')]
    public function abrir(int $actualizacionId, string $accion, ?int $reunionId = null): void
    {
        $this->reset();
        // Desde la reunión en curso (D-084) llega preseleccionada.
        $this->comite['reunion_id'] = $reunionId;

        $actualizacion = Actualizacion::with('actualizable')->find($actualizacionId);
        if (! $actualizacion || ! Gate::forUser(Auth::user())->allows($accion, $actualizacion)) {
            return;
        }

        $this->actualizacionId = $actualizacion->id;
        $this->accion = $accion;
        $this->mensaje = $actualizacion->mensaje;
        $this->entidadNombre = $actualizacion->actualizable?->nombre ?? '';
        $this->esBaja = $actualizacion->esEliminacion();
        $this->rechazoDeComite = $accion === 'rechazar' && $actualizacion->estado?->nombre === 'validado';
        // Filas ya formateadas (etiqueta, antes, después): mismo texto que el resto de las pantallas.
        $this->diff = $actualizacion->diffLegible()['campos'];
        $this->abierto = true;
    }

    public function confirmar(): void
    {
        $actualizacion = Actualizacion::find($this->actualizacionId);
        if (! $actualizacion || ! Gate::forUser(Auth::user())->allows($this->accion, $actualizacion)) {
            $this->error = 'Ya no es posible realizar esta acción.';

            return;
        }

        if ($this->accion === 'rechazar') {
            $this->validate(['motivo' => 'required|string|min:3|max:2000'], [
                'motivo.required' => 'Contá por qué se rechaza.',
                'motivo.min' => 'Contá por qué se rechaza.',
            ]);
            if ($this->rechazoDeComite) {
                $this->validate(Actualizacion::reglasRechazoComite(), Actualizacion::mensajesRechazoComite());
            }
        }

        if ($this->accion === 'aprobar') {
            $this->validate(Actualizacion::reglasComite(), Actualizacion::mensajesComite());
        }

        try {
            match ($this->accion) {
                'validar' => $actualizacion->marcarValidada(Auth::user()),
                'aprobar' => $actualizacion->marcarAprobada(Auth::user(), $this->comite),
                'rechazar' => $this->rechazoDeComite
                    ? $actualizacion->marcarRechazada(Auth::user(), trim($this->motivo), $this->comite, $this->destino)
                    : $actualizacion->marcarRechazada(Auth::user(), trim($this->motivo)),
            };
        } catch (ValidationException $e) {
            // Una eliminación que ya no procede (D-047): no se aplicó nada.
            $this->error = $e->validator->errors()->first();

            return;
        }

        $this->abierto = false;
        $this->dispatch('actualizacion-procesada', id: $actualizacion->id);
    }

    public function cancelar(): void
    {
        $this->reset();
    }

    public function render()
    {
        return view('livewire.gestionriesgos.actualizaciones.accion-actualizacion-modal');
    }
}
