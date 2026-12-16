<?php

namespace App\Livewire\GestionRiesgos\PlanAccion\Show;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\BuscaEnModal;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\CambiaPlanesDelRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Bloque "Riesgos que mitiga" de planaccion/show: los riesgos asociados que el
 * usuario puede ver, con la mitigación que este plan aporta a cada uno y su total
 * → residual (accessors de Riesgo), con alta y baja de riesgos (D-071, espejo de
 * RiesgosObjetivo/D-055). Cada alta o baja es un cambio **del riesgo**: pide
 * `proponerPlanes` sobre ese riesgo y sigue el mismo camino que el bloque Planes
 * del riesgo (CambiaPlanesDelRiesgo). Las acciones son de a una: agregar() /
 * quitar() preparan el riesgo destino y pedirGuardar() termina en guardar().
 * Se refresca con 'plan-actualizado' porque un cambio en las tareas mueve el
 * avance del plan y, con él, el residual de sus riesgos.
 * Tests: RiesgosPlanTest.
 */
class RiesgosPlan extends Component
{
    use BuscaEnModal;
    use CambiaPlanesDelRiesgo;
    use PropuestasEnBloque;

    #[Locked]
    public int $planId;

    /** Riesgo sobre el que se va a guardar la acción en curso (lo usa PropuestasEnBloque). */
    #[Locked]
    public ?int $riesgoId = null;

    /** 'agrega' | 'quita': la acción en curso sobre $riesgoId. */
    #[Locked]
    public ?string $operacion = null;

    /** Estado del riesgo destino: lo consumen modoCambio() y EligeRol. */
    public string $estadoModelo = 'borrador';

    public bool $modalAbierto = false;

    public string $error = '';

    /** Atajo «Arreglarlo» del wizard de la revisión inicial (D-093): si el bloque es éste y el usuario puede, lo abre. */
    #[On('revision-arreglar')]
    public function arreglarDesdeRevision(string $bloque, string $codigo = ''): void
    {
        if ($bloque !== 'riesgos') {
            return;
        }

        $this->abrirModal();
    }

    public function mount(PlanAccion $plan): void
    {
        $this->planId = $plan->id;
    }

    #[On('plan-actualizado')]
    public function refrescar(): void {}

    public function abrirModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->error = '';
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->modalAbierto = false;
    }

    public function agregar(int $riesgoId): void
    {
        $this->preparar($riesgoId, 'agrega');
    }

    public function quitar(int $riesgoId): void
    {
        $this->preparar($riesgoId, 'quita');
    }

    /** Fija el riesgo destino y su estado/área, y sigue por pedirGuardar() (que puede abrir el modal de rol). */
    private function preparar(int $riesgoId, string $operacion): void
    {
        $riesgo = Riesgo::with('estado')->findOrFail($riesgoId);
        $this->authorize('proponerPlanes', $riesgo);

        $this->riesgoId = $riesgo->id;
        $this->operacion = $operacion;
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);
        $this->error = '';

        $this->pedirGuardar();
    }

    /**
     * Aplica la acción preparada sobre el riesgo destino. Revalida todo del lado
     * servidor: permiso, que no tenga una propuesta pendiente con este plan y que
     * un riesgo a mitigar no se quede sin plan que respalde su estado. El sync
     * lleva todos los planes del riesgo (también los que el usuario no ve) para no
     * detacharlos.
     * Tests: un_plan_agrega_un_riesgo_en_borrador,
     * un_plan_propone_agregar_un_riesgo_validado,
     * no_se_asocia_un_riesgo_de_otra_gerencia_desde_el_plan,
     * no_se_quita_el_unico_plan_que_respalda_un_riesgo_a_mitigar,
     * quitar_preserva_los_planes_ocultos_del_riesgo.
     */
    public function guardar(): void
    {
        if (! $this->riesgoId || ! in_array($this->operacion, ['agrega', 'quita'], true)) {
            return;
        }

        $plan = PlanAccion::with('estado')->findOrFail($this->planId);
        $riesgo = Riesgo::with(['estado', 'planesAccion.estado'])->findOrFail($this->riesgoId);
        $this->authorize('proponerPlanes', $riesgo);
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);

        if ($error = $this->motivoBloqueo($plan, $riesgo)) {
            $this->error = $error;
            $this->reiniciarAccion();

            return;
        }

        $actuales = $riesgo->planesAccion->pluck('id');
        $ids = ($this->operacion === 'agrega' ? $actuales->push($plan->id) : $actuales->reject(fn ($id) => $id === $plan->id))
            ->unique()->values();
        $sync = $ids->mapWithKeys(fn ($id) => [(string) $id => []])->all();
        $diffRel = [$this->operacion => [['id' => $plan->id, 'nombre' => $plan->nombre]]];

        $resultado = $this->registrarCambioPlanes($riesgo, $sync, $diffRel);
        $agrega = $this->operacion === 'agrega';
        $this->reiniciarAccion();
        $this->cerrarModal();

        if ($resultado === 'propuesta') {
            session()->flash('ok', 'Propuesta registrada en el riesgo. Pendiente de envío a comité.');

            return;
        }

        // El cambio ya es vigente: se recarga la pantalla para que se recalculen
        // los números del plan y de sus riesgos.
        session()->flash('ok', $agrega ? 'Riesgo asociado.' : 'Riesgo quitado.');
        $this->redirectRoute('gestionriesgos.planes.show', $plan->id);
    }

    /** Por qué no se puede hacer la acción preparada (null si se puede). */
    private function motivoBloqueo(PlanAccion $plan, Riesgo $riesgo): ?string
    {
        if ($plan->estado?->nombre === 'borrado' || $riesgo->estado?->nombre === 'borrado') {
            return 'No se pueden asociar elementos rechazados.';
        }

        if (in_array($riesgo->id, $this->riesgosConPropuesta($this->propuestasDelPlan()), true)) {
            return "El riesgo «{$riesgo->nombre}» ya tiene una propuesta pendiente con este plan.";
        }

        $asociado = $riesgo->planesAccion->contains('id', $plan->id);

        if ($this->operacion === 'agrega') {
            return $asociado ? 'El riesgo ya está asociado a este plan.' : null;
        }

        if (! $asociado) {
            return 'El riesgo no está asociado a este plan.';
        }

        return $this->motivoBloqueoQuitar($plan, $riesgo);
    }

    /**
     * Un riesgo con respuesta "Reducir/Mitigar" ya validado/aprobado no puede
     * quedarse sin un plan que respalde su estado (validado: uno validado o
     * aprobado; aprobado: uno aprobado). Misma regla y mensaje que
     * GestionPlanes::quitar().
     */
    private function motivoBloqueoQuitar(PlanAccion $plan, Riesgo $riesgo): ?string
    {
        $estado = $riesgo->estado?->nombre ?? 'borrador';
        if ($riesgo->respuesta !== RespuestaRiesgo::Mitigar || ! in_array($estado, ['validado', 'aprobado'], true)) {
            return null;
        }

        $estadosQueRespaldan = $estado === 'aprobado' ? ['aprobado'] : ['validado', 'aprobado'];
        $respaldado = $riesgo->planesAccion
            ->reject(fn ($p) => $p->id === $plan->id)
            ->contains(fn ($p) => in_array($p->estado?->nombre, $estadosQueRespaldan, true));

        if ($respaldado) {
            return null;
        }

        return $estado === 'aprobado'
            ? 'Un riesgo aprobado con respuesta "Reducir/Mitigar" debe conservar al menos un plan de acción aprobado.'
            : 'Un riesgo enviado a comité con respuesta "Reducir/Mitigar" debe conservar al menos un plan de acción enviado a comité (o aprobado).';
    }

    private function reiniciarAccion(): void
    {
        $this->riesgoId = null;
        $this->operacion = null;
        $this->estadoModelo = 'borrador';
        $this->areaModelo = null;
    }

    /**
     * Propuestas pendientes de los riesgos que agregan o quitan este plan.
     * Viven en el historial de cada riesgo; acá se listan sólo las de riesgos visibles.
     */
    private function propuestasDelPlan(): Collection
    {
        $user = Auth::user();

        return Actualizacion::query()
            ->where('actualizable_type', (new Riesgo)->getMorphClass())
            ->propuestasPendientes('planesAccion')
            ->with(['actualizable.estado', 'user', 'estado'])
            ->latest('created_at')
            ->get()
            ->filter(fn ($p) => $p->actualizable && $user->can('view', $p->actualizable)
                && collect($p->data['diff']['relaciones']['planesAccion'] ?? [])
                    ->flatten(1)->contains(fn ($item) => (int) ($item['id'] ?? 0) === $this->planId))
            ->values();
    }

    /** @return array<int, int> */
    private function riesgosConPropuesta(Collection $propuestas): array
    {
        return $propuestas->pluck('actualizable_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    public function render()
    {
        $user = Auth::user();
        $plan = PlanAccion::with(['estado', 'tareas.estado'])->findOrFail($this->planId);
        $editable = $plan->estado?->nombre !== 'borrado';

        $riesgos = $plan->riesgos()
            ->visiblePara($user)
            ->with(['estado', 'tipoRiesgo', 'area', 'controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])
            ->get();

        $propuestas = $this->propuestasDelPlan();
        $conPropuesta = $this->riesgosConPropuesta($propuestas);

        $resultados = $this->modalAbierto && $editable
            ? Riesgo::query()
                ->with(['estado', 'area', 'tipoRiesgo'])
                ->visiblePara($user)
                ->whereNot('riesgos.estado_id', Estado::borrado()->id)
                ->tap(fn ($q) => $this->aplicarFiltrosModal($q, 'riesgos'))
                ->when($this->busqueda, fn ($q) => $q->where('riesgos.nombre', 'like', '%'.$this->busqueda.'%'))
                ->whereNotIn('riesgos.id', $plan->riesgos()->pluck('riesgos.id')->merge($conPropuesta))
                ->join('estados', 'estados.id', '=', 'riesgos.estado_id')
                ->select('riesgos.*')
                ->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('riesgos.nombre')
                ->limit(40)
                ->get()
                // Sólo los riesgos sobre los que el usuario puede proponer planes: el cambio es del riesgo.
                ->filter(fn ($r) => $user->can('proponerPlanes', $r))
                ->take(20)
                ->values()
            : collect();

        return view('livewire.gestionriesgos.plan-accion.show.riesgos-plan', [
            'riesgos' => Estado::ordenarColeccion($riesgos),
            'ocultos' => $plan->riesgos()->count() - $riesgos->count(),
            'plan' => $plan,
            'mitiga' => $plan->mitiga(),
            'editable' => $editable,
            'puedeQuitar' => $riesgos->mapWithKeys(fn ($r) => [$r->id => $editable
                && $r->estado?->nombre !== 'borrado'
                && $user->can('proponerPlanes', $r)
                && ! in_array($r->id, $conPropuesta, true),
            ]),
            'propuestas' => $propuestas,
            'resultados' => $resultados,
            ...$this->opcionesFiltrosModal(),
        ]);
    }
}
