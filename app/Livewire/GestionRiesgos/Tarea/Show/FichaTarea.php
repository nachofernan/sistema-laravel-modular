<?php

namespace App\Livewire\GestionRiesgos\Tarea\Show;

use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Tarea;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Ficha de tarea/show: nombre, descripción, fecha límite y porcentaje de avance,
 * con las propuestas pendientes sobre esos campos debajo. Mismo patrón que
 * FichaObjetivo: fuera de borrador se edita en el bloque y guardar() manda sólo lo
 * que cambió a Actualizacion::registrarCambioCampos(); en borrador se edita con el
 * formulario completo (TareaController::edit). El avance sigue el mismo ciclo que
 * cualquier campo: mientras sea propuesta no mueve el avance del plan
 * (PlanAccion::avance, promedio de las tareas aprobadas) ni su mitigación.
 */
class FichaTarea extends Component
{
    use PropuestasEnBloque;

    public int $tareaId;

    public string $estadoModelo = 'borrador';

    public bool $editando = false;

    /** @var array{nombre:string, descripcion:?string, fecha:?string, porcentaje_avance:int} */
    public array $form = [];

    /** Motivo del cambio: queda como mensaje de la Actualizacion. */
    public string $mensaje = '';

    private const CAMPOS = ['nombre', 'descripcion', 'fecha', 'porcentaje_avance'];

    /** Versión del modal de la tarea (D-092): sin el marco del bloque. */
    public bool $compacto = false;

    /**
     * También con los eventos de las páginas desde donde se abre el modal: ahí las
     * acciones de una propuesta las resuelve el GestionActualizaciones de esa
     * página, que avisa con su propio evento.
     */
    #[On('tarea-actualizado')]
    #[On('plan-actualizado')]
    #[On('riesgo-actualizado')]
    #[On('objetivo-actualizado')]
    public function refrescar(): void {}

    /**
     * Con $editar (el atajo "Cargar fecha" / "Actualizar avance" del modal de la
     * tarea, `?editar=1`) arranca con la edición abierta, si el usuario puede
     * proponer. Una tarea en borrador se edita en su propia pantalla, no acá.
     */
    public function mount(Tarea $tarea, bool $editar = false, bool $compacto = false): void
    {
        $this->tareaId = $tarea->id;
        $this->compacto = $compacto;

        if ($editar && $tarea->estado?->nombre !== 'borrador' && Auth::user()->can('proponer', $tarea)) {
            $this->activarEdicion();
        }
    }

    public function activarEdicion(): void
    {
        $tarea = Tarea::findOrFail($this->tareaId);
        $this->authorize('proponer', $tarea);

        $this->form = $this->valoresVigentes($tarea);
        $this->mensaje = '';
        $this->resetValidation();
        $this->editando = true;
    }

    public function cancelarEdicion(): void
    {
        $this->editando = false;
        $this->reset(['form', 'mensaje']);
        $this->resetValidation();
    }

    /**
     * Valida en el borde, arma los campos que cambiaron (sin los que tienen una
     * propuesta pendiente) y los registra.
     * Tests: un_empleado_propone_avance_y_no_cuenta_hasta_aplicarse,
     * la_ficha_de_la_tarea_devuelve_403_a_un_gerente_de_otra_gerencia.
     */
    public function guardar(): void
    {
        $tarea = Tarea::with('estado')->findOrFail($this->tareaId);
        $this->authorize('proponer', $tarea);
        $campos = $this->camposAGuardar($tarea);
        if ($campos === null) {
            return;
        }

        $actualizacion = Actualizacion::registrarCambioCampos($tarea, Auth::user(), $this->mensaje, $campos, $this->comiteElegido());

        $this->dispatch('tarea-actualizado');
        $this->cancelarEdicion();
        session()->flash('ok', isset($actualizacion->data['activated_by']) ? 'Datos actualizados.' : 'Propuesta registrada. Pendiente de envío a comité.');
    }

    protected function validarAntesDeGuardar(): bool
    {
        return $this->camposAGuardar(Tarea::with('estado')->findOrFail($this->tareaId)) !== null;
    }

    /**
     * Valida en el borde y arma los campos que cambiaron (sin los que tienen una propuesta
     * pendiente). null si no hay cambios (deja el error en el formulario). Lo usan guardar() y,
     * antes de preguntar el rol, validarAntesDeGuardar().
     */
    private function camposAGuardar(Tarea $tarea): ?array
    {

        $bloqueados = $this->camposConPropuesta($this->propuestasDe($tarea, 'campos'));

        $this->validate([
            'mensaje' => 'required|string|min:3',
            'form.nombre' => 'required|string|max:2000',
            'form.descripcion' => 'nullable|string',
            // Con una propuesta de fecha pendiente el campo no se edita (y no se exige).
            'form.fecha' => in_array('fecha', $bloqueados, true) ? 'nullable|date' : 'required|date',
            'form.porcentaje_avance' => 'required|integer|min:0|max:100',
        ], [
            'mensaje.required' => 'Contá brevemente por qué se cambia.',
            'form.fecha.required' => 'La fecha de la tarea es obligatoria.',
            'form.fecha.date' => 'Ingresá una fecha válida.',
        ]);

        $vigentes = $this->valoresVigentes($tarea);
        $campos = [];
        foreach (self::CAMPOS as $campo) {
            $nuevo = $this->form[$campo] ?? null;
            $nuevo = $nuevo === '' ? null : $nuevo;
            if (in_array($campo, $bloqueados, true) || (string) $vigentes[$campo] === (string) $nuevo) {
                continue;
            }
            $campos[$campo] = $nuevo;
        }

        if (empty($campos)) {
            $this->addError('form', 'No hay cambios para guardar.');

            return null;
        }

        return $campos;
    }

    /** Valores actuales en el formato del formulario (la fecha como Y-m-d, que es lo que manda el input). */
    private function valoresVigentes(Tarea $tarea): array
    {
        return [
            'nombre' => $tarea->nombre,
            'descripcion' => $tarea->descripcion,
            'fecha' => $tarea->fecha?->format('Y-m-d'),
            'porcentaje_avance' => (int) $tarea->porcentaje_avance,
        ];
    }

    /** Campos que ya tienen una propuesta pendiente: no se pueden volver a proponer. */
    private function camposConPropuesta(Collection $propuestas): array
    {
        return $propuestas
            ->flatMap(fn ($p) => array_keys($p->data['diff']['campos'] ?? []))
            ->unique()->values()->all();
    }

    public function render()
    {
        $tarea = Tarea::with(['estado'])->findOrFail($this->tareaId);
        $this->estadoModelo = $tarea->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($tarea);
        $propuestas = $this->propuestasDe($tarea, 'campos');

        return view('livewire.gestionriesgos.tarea.show.ficha-tarea', [
            'tarea' => $tarea,
            'puedeActualizar' => Auth::user()->can('proponer', $tarea),
            'modo' => $this->modoCambio(),
            'propuestas' => $propuestas,
            // Una propuesta pendiente de fecha o avance ya es el arreglo del aviso de fecha.
            'arreglando' => $propuestas->contains(fn ($p) => array_intersect(array_keys($p->data['diff']['campos'] ?? []), ['fecha', 'porcentaje_avance']) !== []),
            'bloqueados' => $this->camposConPropuesta($propuestas),
        ]);
    }
}
