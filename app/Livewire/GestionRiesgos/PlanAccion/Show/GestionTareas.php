<?php

namespace App\Livewire\GestionRiesgos\PlanAccion\Show;

use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Gestión de las Tareas asociadas a un Plan de Acción: patrón $seleccionados en
 * memoria → guardar(). Mismo modelo que los bloques de riesgo/show (D-016): en
 * borrador o en modo directo sincroniza; si el cambio queda como propuesta, cada
 * alta o baja es su propia Actualizacion ('agregar' / 'detach'), que se valida o
 * rechaza por separado, y una tarea con una propuesta pendiente no se puede volver
 * a tocar hasta resolverla. Como el avance del plan sale de sus tareas, una
 * propuesta no mueve ni el avance ni la mitigación hasta aplicarse.
 * También permite crear una tarea nueva, de cualquier área, desde un modal
 * (guardarNuevaTarea(), D-030): queda asociada en el acto y sigue su propio ciclo.
 * Dispatcha 'plan-actualizado' al persistir un cambio real, para que InfoPlan y
 * GestionActualizaciones (bloques hermanos en la misma pantalla) se refresquen solos.
 */
class GestionTareas extends Component
{
    use PropuestasEnBloque;

    public int $planId;

    public bool $modalAbierto = false;

    public bool $editando = false;

    public bool $esBorrador = true;

    /** Gobierna la visibilidad de los botones de mutar (Editar / Proponer cambio) en la vista. */
    public bool $puedeActualizar = false;

    /** Ver PlanAccionPolicy::crearTarea(): quien gestiona el plan, salvo el auditor. */
    public bool $puedeCrearTarea = false;

    public string $estadoModelo = 'borrador';

    public string $busqueda = '';

    /** Modal de tarea nueva abierto. */
    public bool $creandoTarea = false;

    /** @var array{nombre:string, descripcion:string, fecha:string, porcentaje_avance:int, area_id:string, user_id:string, interno:bool} */
    public array $nueva = [];

    /** @var array<int, array{id:int, nombre:string, porcentaje_avance:int, fecha:string|null}> */
    public array $seleccionados = [];

    /**
     * IDs de tareas asociadas en estado "borrado" (rechazadas): no se muestran ni se
     * listan, pero se preservan en el pivot al guardar para no detacharlas ni
     * generar una propuesta de cambio espuria. No hay listado de Tareas (D-078):
     * se llega a ellas por su URL, Pendientes o Vencimientos.
     *
     * @var array<int, int>
     */
    public array $ocultosIds = [];

    /** Atajo «Arreglarlo» del wizard de la revisión inicial (D-093): si el bloque es éste y el usuario puede, lo abre. */
    #[On('revision-arreglar')]
    public function arreglarDesdeRevision(string $bloque, string $codigo = ''): void
    {
        if ($bloque !== 'tareas' || $codigo !== 'sin_tareas' || ! $this->puedeCrearTarea) {
            return;
        }

        $this->abrirFormNuevaTarea();
    }

    public function mount(PlanAccion $plan): void
    {
        $this->planId = $plan->id;
        $this->puedeActualizar = Auth::user()->can('proponer', $plan);
        $this->puedeCrearTarea = Auth::user()->can('crearTarea', $plan);
        $this->resetFormNuevaTarea();
        $this->cargar();
    }

    /**
     * Otro bloque (o el historial) cambió el plan: se recarga lo vigente, salvo
     * que el usuario esté editando, para no pisarle lo que tiene a medio armar.
     */
    #[On('plan-actualizado')]
    public function refrescar(): void
    {
        if (! $this->editando) {
            $this->cargar();
        }
    }

    /**
     * Una tarea cambió desde su modal (DetalleTarea embebe FichaTarea): se
     * recarga la lista y se avisa al resto del plan (avance, revisión inicial).
     */
    #[On('tarea-actualizado')]
    public function tareaActualizada(): void
    {
        $this->refrescar();
        $this->dispatch('plan-actualizado');
    }

    public function activarEdicion(): void
    {
        $this->authorize('proponer', PlanAccion::findOrFail($this->planId));
        $this->editando = true;
    }

    public function cancelarEdicion(): void
    {
        $this->cargar();
        $this->editando = false;
        $this->busqueda = '';
        $this->modalAbierto = false;
    }

    public function abrirModal(): void
    {
        $this->busqueda = '';
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->busqueda = '';
        $this->modalAbierto = false;
    }

    public function abrirFormNuevaTarea(): void
    {
        $this->authorize('crearTarea', PlanAccion::findOrFail($this->planId));
        $this->resetFormNuevaTarea();
        $this->resetValidation();
        $this->modalAbierto = false;
        $this->creandoTarea = true;
    }

    public function cerrarFormNuevaTarea(): void
    {
        $this->creandoTarea = false;
        $this->resetFormNuevaTarea();
        $this->resetValidation();
    }

    /** Arranca con el área del usuario como sugerencia; se puede elegir cualquiera (D-030). */
    private function resetFormNuevaTarea(): void
    {
        $this->nueva = [
            'nombre' => '',
            'descripcion' => '',
            'fecha' => '',
            'porcentaje_avance' => 0,
            'area_id' => (string) (Auth::user()->area_id ?? ''),
            'user_id' => '',
            'interno' => false,
        ];
    }

    /** Al cambiar el área, el responsable elegido deja de valer si no corresponde a la nueva. */
    public function updatedNueva(mixed $valor, string $clave): void
    {
        if ($clave === 'area_id' && ! in_array((int) $this->nueva['user_id'], $this->idsResponsables($valor))) {
            $this->nueva['user_id'] = '';
        }
    }

    /** Usuarios que pueden ser responsables de una tarea del área (Area::idsAreasDeResponsables()). */
    private function idsResponsables(mixed $areaId): array
    {
        $area = $areaId ? Area::find($areaId) : null;

        return $area
            ? User::whereIn('area_id', $area->idsAreasDeResponsables())->pluck('id')->all()
            : [];
    }

    /**
     * Crea una tarea desde el plan, para cualquier área, y la asocia al plan en el
     * acto (D-030): el vínculo no es una propuesta sobre el plan, sigue el destino
     * de la tarea (si la rechazan queda "borrado" y se oculta; el avance sólo cuenta
     * las aprobadas). Nace siempre en borrador, también si la crea el responsable
     * primario (D-072), y la valida el responsable primario de esa área.
     * El Unidad de Integridad en un plan ajeno de un riesgo de integridad (D-069) no
     * gestiona el plan: la tarea nace en borrador y el vínculo queda como propuesta
     * «agregar» que valida el dueño del plan.
     * Tests: la_unidad_crea_una_tarea_en_un_plan_ajeno_y_el_vinculo_queda_propuesto,
     * TareaDesdePlanTest (un_empleado_crea_desde_su_plan_una_tarea_de_otra_area,
     * un_gerente_crea_una_tarea_de_su_linea_y_nace_en_borrador,
     * un_gerente_que_crea_para_otra_area_la_deja_en_borrador) y BorradorInternoTest
     * (una_tarea_interna_creada_por_el_gerente_nace_en_borrador).
     */
    public function guardarNuevaTarea(): void
    {
        $plan = PlanAccion::findOrFail($this->planId);
        $this->authorize('crearTarea', $plan);

        $this->validate([
            'nueva.nombre' => 'required|string|max:2000',
            'nueva.descripcion' => 'nullable|string',
            'nueva.fecha' => 'required|date',
            'nueva.porcentaje_avance' => 'required|integer|min:0|max:100',
            'nueva.area_id' => 'required|exists:usuarios.areas,id',
            'nueva.user_id' => ['nullable', Rule::in($this->idsResponsables($this->nueva['area_id'] ?? null))],
            'nueva.interno' => 'boolean',
        ], [
            'nueva.nombre.required' => 'El nombre de la tarea es obligatorio.',
            'nueva.fecha.required' => 'La fecha de la tarea es obligatoria.',
            'nueva.area_id.required' => 'Debe elegir un área.',
            'nueva.user_id.in' => 'El responsable tiene que pertenecer al área elegida, a una de sus sub-áreas o a un área superior de su gerencia.',
        ]);

        $user = Auth::user();
        $areaId = (int) $this->nueva['area_id'];
        $interno = (bool) ($this->nueva['interno'] ?? false);
        $estado = Estado::borrador();
        $soloPropone = ! $user->can('update', $plan);

        $tarea = DB::connection('gestionriesgos')->transaction(function () use ($plan, $user, $areaId, $estado, $interno, $soloPropone) {
            $tarea = Tarea::create([
                'nombre' => $this->nueva['nombre'],
                'descripcion' => $this->nueva['descripcion'] ?: null,
                'fecha' => $this->nueva['fecha'],
                'porcentaje_avance' => (int) $this->nueva['porcentaje_avance'],
                'area_id' => $areaId,
                'user_id' => $this->nueva['user_id'] ?: null,
                'estado_id' => $estado->id,
                'interno' => $interno,
            ]);
            $tarea->actualizaciones()->create([
                'user_id' => $user->id,
                'mensaje' => "Tarea creada desde el plan «{$plan->nombre}»",
                'estado_id' => $estado->id,
                'data' => ['tipo' => 'creacion', 'campos' => [
                    'nombre' => $tarea->nombre,
                    'descripcion' => $tarea->descripcion,
                    'porcentaje_avance' => $tarea->porcentaje_avance,
                    'fecha' => $tarea->fecha?->format('Y-m-d'),
                    'interno' => $interno,
                ]],
            ]);

            if ($soloPropone) {
                $this->proponerPorElemento($plan, 'tareas', ['agrega' => [['id' => $tarea->id, 'nombre' => $tarea->nombre]]], Estado::borrador()->id, 'tarea');

                return $tarea;
            }

            $plan->tareas()->attach($tarea->id);
            $plan->actualizaciones()->create([
                'user_id' => $user->id,
                'mensaje' => "Tarea «{$tarea->nombre}» creada desde el plan",
                'estado_id' => $estado->id,
                // Registro de algo ya hecho, no una propuesta: el vínculo sigue a la tarea.
                // tarea_creada: la actividad muestra al lado el estado actual de la tarea (D-031).
                'data' => ['tipo' => 'edicion', 'activated_by' => $user->realname, 'tarea_creada' => $tarea->id, 'diff' => ['relaciones' => ['tareas' => [
                    'agrega' => [['id' => $tarea->id, 'nombre' => $tarea->nombre]],
                ]]]],
            ]);

            return $tarea;
        });

        $this->cerrarFormNuevaTarea();
        if ($soloPropone) {
            $this->cargar();
            $this->dispatch('plan-actualizado');
            session()->flash('ok', 'Tarea creada en borrador. Su incorporación al plan queda propuesta, pendiente de envío a comité.');

            return;
        }
        if (! $this->editando) {
            $this->cargar();
        } else {
            // A mitad de una edición: se suma a lo que está armando, ya asociada.
            $this->agregar($tarea->id);
        }
        $this->dispatch('plan-actualizado');
        session()->flash('ok', $estado->nombre === 'validado'
            ? 'Tarea creada y agregada al plan.'
            : 'Tarea creada en borrador y agregada al plan. La envía a comité el responsable primario de su área.');
    }

    public function agregar(int $tareaId): void
    {
        if ($this->elementoConPropuesta('tareas', $tareaId)) {
            return;
        }

        if (collect($this->seleccionados)->contains('id', $tareaId)) {
            return;
        }

        $tarea = Tarea::with(['estado', 'area', 'user'])->find($tareaId);
        if (! $tarea) {
            return;
        }

        $this->seleccionados[] = [
            'id' => $tarea->id,
            'nombre' => $tarea->nombre,
            'descripcion' => $tarea->descripcion,
            'porcentaje_avance' => $tarea->porcentaje_avance,
            'fecha' => $tarea->fecha?->format('Y-m-d'),
            'estado' => $tarea->estado?->nombre ?? 'borrador',
            'estado_color' => $tarea->estado?->color ?? 'gray',
            'area' => $tarea->area?->nombre,
            'user' => $tarea->user?->realname,
            'puede_ver' => Auth::user()->can('view', $tarea),
            'puede_proponer' => Auth::user()->can('proponer', $tarea),
            'url' => route('gestionriesgos.tareas.show', $tarea->id),
        ];

        $this->cerrarModal();
    }

    public function quitar(int $tareaId): void
    {
        if ($this->elementoConPropuesta('tareas', $tareaId)) {
            return;
        }

        $this->seleccionados = array_values(
            array_filter($this->seleccionados, fn ($t) => $t['id'] !== $tareaId)
        );
    }

    /**
     * En borrador sincroniza y deja rastro en el historial. Fuera de borrador, en
     * modo directo sincroniza y registra el cambio ya aplicado; si no, arma una
     * propuesta por cada tarea agregada o quitada (proponerPorElemento()).
     * Tests: un_empleado_que_agrega_y_quita_tareas_genera_una_propuesta_por_elemento,
     * una_tarea_propuesta_no_mueve_el_avance_del_plan_hasta_aplicarse,
     * gestion_tareas_guardar_devuelve_403_para_gerente_de_otra_gerencia.
     */
    public function guardar(): void
    {
        $plan = PlanAccion::with('tareas.estado')->findOrFail($this->planId);
        $this->authorize('proponer', $plan);
        // Las tareas "borrado" ocultas se re-agregan al sync para no detacharlas.
        $ids = array_values(array_unique(array_merge(
            collect($this->seleccionados)->pluck('id')->toArray(),
            $this->ocultosIds
        )));
        $diffRel = $this->construirDiff($plan);
        // Lo que se quita y queda sin plan cae como huérfano (D-078).
        $quitadas = collect($diffRel['quita'] ?? [])->pluck('id');
        $huerfanas = fn () => Tarea::borrarHuerfanas($quitadas, Auth::user(), "Quitada del plan «{$plan->nombre}»: sin plan, queda borrada");

        if ($this->esBorrador) {
            $plan->tareas()->sync($ids);
            $huerfanas();
            if (! empty($diffRel)) {
                $plan->actualizaciones()->create([
                    'user_id' => Auth::id(),
                    'mensaje' => 'Tareas asociadas',
                    'estado_id' => Estado::borrador()->id,
                    'data' => ['tipo' => 'edicion', 'diff' => ['relaciones' => ['tareas' => $diffRel]]],
                ]);
            }
            $this->dispatch('plan-actualizado');
            $this->cancelarEdicion();
            session()->flash('ok', 'Tareas actualizadas.');

            return;
        }

        if (empty($diffRel)) {
            $this->cancelarEdicion();

            return;
        }

        $estadoId = $this->estadoParaActualizacion();

        if ($this->modoCambio() === 'directo') {
            // Se aplica en el acto: activated_by lo rotula "aplicado" en el historial.
            $plan->tareas()->sync($ids);
            $huerfanas();
            $plan->actualizaciones()->create([
                'user_id' => Auth::id(),
                'mensaje' => 'Tareas asociadas actualizadas',
                'estado_id' => $estadoId,
                'data' => [
                    'tipo' => 'cambio',
                    'relaciones' => ['tareas' => ['sync' => $ids]],
                    'diff' => ['relaciones' => ['tareas' => $diffRel]],
                    'activated_by' => Auth::user()->realname,
                ],
            ] + $this->columnasComiteElegido());
            session()->flash('ok', 'Tareas actualizadas.');
        } else {
            $this->proponerPorElemento($plan, 'tareas', $diffRel, $estadoId, 'tarea');
            session()->flash('ok', 'Propuesta registrada. Pendiente de envío a comité.');
        }

        $this->dispatch('plan-actualizado');
        $this->cancelarEdicion();
    }

    /**
     * Diff (agrega/quita) entre las tareas vigentes del plan y la selección en
     * memoria. Compara sólo contra las vigentes (no "borrado") para no proponer
     * quitar las ocultas, que se preservan. Vacío si nada cambió.
     */
    private function construirDiff(PlanAccion $plan): array
    {
        $antes = $plan->tareas
            ->reject(fn ($t) => $t->estado?->nombre === 'borrado')
            ->map(fn ($t) => ['id' => $t->id, 'nombre' => $t->nombre]);
        $antesIds = $antes->pluck('id');
        $despues = collect($this->seleccionados)->map(fn ($t) => ['id' => $t['id'], 'nombre' => $t['nombre']]);
        $despuesIds = $despues->pluck('id');

        return array_filter([
            'agrega' => $despues->reject(fn ($t) => $antesIds->contains($t['id']))->values()->toArray(),
            'quita' => $antes->reject(fn ($t) => $despuesIds->contains($t['id']))->values()->toArray(),
        ], fn ($a) => ! empty($a));
    }

    /**
     * Nombres de las tareas que se quitan en la edición en curso y quedarían sin ningún otro plan
     * vigente: al aplicarse el cambio se borran (D-078), y el botón de guardar lo avisa antes.
     * Test: quitar_la_unica_tarea_de_un_plan_avisa_que_queda_borrada.
     *
     * @return array<int, string>
     */
    private function quedanBorradas(array $diff): array
    {
        $quitadas = collect($diff['quita'] ?? [])->pluck('id');
        if ($quitadas->isEmpty()) {
            return [];
        }
        $borrado = Estado::borrado()->id;

        return Tarea::whereIn('id', $quitadas)
            ->where('estado_id', '!=', $borrado)
            ->whereDoesntHave('planesAccion', fn ($q) => $q
                ->where('planes_accion.estado_id', '!=', $borrado)
                ->where('planes_accion.id', '!=', $this->planId))
            ->orderBy('nombre')
            ->pluck('nombre')
            ->all();
    }

    /** Ver PropuestasEnBloque::elementoConPropuesta(). */
    private function entidadDelBloque(): Model
    {
        return PlanAccion::findOrFail($this->planId);
    }

    private function cargar(): void
    {
        $plan = PlanAccion::with(['tareas.estado', 'tareas.area', 'tareas.user', 'estado'])->findOrFail($this->planId);
        $this->estadoModelo = $plan->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($plan);
        $this->esBorrador = $this->estadoModelo === 'borrador';

        // Las tareas "borrado" quedan fuera de la lista visible pero se recuerdan
        // para preservarlas en el pivot al guardar (ver $ocultosIds y guardar()).
        $this->ocultosIds = $plan->tareas
            ->filter(fn ($t) => $t->estado?->nombre === 'borrado')
            ->pluck('id')->all();

        $user = Auth::user();
        $this->seleccionados = $plan->tareas
            ->reject(fn ($t) => $t->estado?->nombre === 'borrado')
            ->sortBy(fn ($t) => Estado::peso($t->estado))
            ->map(fn ($t) => [
                'id' => $t->id,
                'nombre' => $t->nombre,
                'descripcion' => $t->descripcion,
                'porcentaje_avance' => $t->porcentaje_avance,
                'fecha' => $t->fecha?->format('Y-m-d'),
                'estado' => $t->estado?->nombre ?? 'borrador',
                'estado_color' => $t->estado?->color ?? 'gray',
                'area' => $t->area?->nombre,
                'user' => $t->user?->realname,
                'puede_ver' => $user->can('view', $t),
                'puede_proponer' => $user->can('proponer', $t),
                'url' => route('gestionriesgos.tareas.show', $t->id),
            ])->values()->toArray();
    }

    public function render()
    {
        $plan = PlanAccion::with('tareas.estado')->findOrFail($this->planId);
        $propuestas = $this->propuestasDe($plan, 'tareas');
        $bloqueados = $this->idsConPropuesta($propuestas, 'tareas');
        $yaIds = collect($this->seleccionados)->pluck('id')->merge($bloqueados);

        $resultados = $this->modalAbierto
            ? Tarea::query()
                ->with(['estado', 'area'])
                ->visiblePara(Auth::user())
                ->whereNot('tareas.estado_id', Estado::borrado()->id)
                ->when($this->busqueda, fn ($q) => $q->where('tareas.nombre', 'like', '%'.$this->busqueda.'%'))
                ->whereNotIn('tareas.id', $yaIds)
                ->join('estados', 'estados.id', '=', 'tareas.estado_id')
                ->select('tareas.*')
                ->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('tareas.nombre')
                ->limit(20)
                ->get()
            : collect();

        $diffEnCurso = $this->editando ? $this->construirDiff($plan) : [];

        return view('livewire.gestionriesgos.plan-accion.show.gestion-tareas', [
            'modo' => $this->modoCambio(),
            'bloqueados' => $bloqueados,
            'propuestas' => $propuestas,
            'marcas' => $this->marcasDe($propuestas, 'tareas'),
            'detalles' => $this->detallesTareas(),
            'diffEnCurso' => $diffEnCurso,
            'quedanBorradas' => $this->quedanBorradas($diffEnCurso),
            'resultados' => $resultados,
            // Modal de tarea nueva: cualquier área (D-030), y los responsables de la elegida.
            'areasNueva' => $this->creandoTarea ? Area::orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'responsablesNueva' => $this->creandoTarea
                ? User::whereIn('id', $this->idsResponsables($this->nueva['area_id']))->orderBy('realname')->get(['id', 'realname'])
                : collect(),
        ]);
    }

    /**
     * Para cada tarea de la lista: sus propuestas de campos pendientes, ya en
     * texto («Avance 40% → 80%», y si está enviada a comité o sin enviar), y
     * la última actualización (nota, cambio o propuesta). Dos consultas para
     * toda la lista. Test: la_tarjeta_de_la_tarea_muestra_su_propuesta_y_su_ultima_novedad.
     *
     * @return array<int, array{propuestas: list<array{texto: string, enviada: bool}>, novedad: ?Actualizacion}>
     */
    private function detallesTareas(): array
    {
        $ids = collect($this->seleccionados)->pluck('id');
        if ($ids->isEmpty()) {
            return [];
        }

        $deLasTareas = fn () => Actualizacion::query()
            ->where('actualizable_type', (new Tarea)->getMorphClass())
            ->whereIn('actualizable_id', $ids);

        $pendientes = $deLasTareas()->propuestasPendientes('campos')->get()->groupBy('actualizable_id');
        $ultimas = Actualizacion::query()->with('user')
            ->whereIn('id', $deLasTareas()->selectRaw('max(id)')->groupBy('actualizable_id'))
            ->get()->keyBy('actualizable_id');
        $validado = Estado::validado()->id;

        return $ids->mapWithKeys(fn ($id) => [$id => [
            'propuestas' => collect($pendientes[$id] ?? [])
                ->flatMap(fn (Actualizacion $a) => collect($a->diffLegible()['campos'])->map(fn ($f) => [
                    'texto' => "{$f['etiqueta']} {$f['antes']} → {$f['despues']}",
                    'enviada' => $a->estado_id === $validado,
                ]))->values()->all(),
            'novedad' => $ultimas[$id] ?? null,
        ]])->all();
    }
}
