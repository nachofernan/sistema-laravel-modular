<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show;

use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\BuscaEnModal;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\CambiaControlesDelRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Gestión de los Controles de mitigación asociados a un Riesgo (patrón
 * $seleccionados en memoria → guardar()). Cada control mitiga su propio valor,
 * regulado por la evidencia de su relación con el riesgo (D-051).
 * Si el riesgo está en borrador, sincroniza directo; si no, la asociación queda
 * como una Actualizacion (propuesta de cambio) que se aplica de inmediato sólo si
 * el estado resultante lo amerita (ver estadoParaActualizacion()). Emite
 * 'residual-actualizado' cada vez que cambia la selección para que la vista
 * recalcule el valor residual del riesgo sin esperar a guardar (preview en
 * memoria, vía Alpine, no toca DB). Al persistir de verdad, además dispatcha
 * 'riesgo-actualizado' para que InfoRiesgo y GestionActualizaciones (bloques
 * hermanos) se refresquen con datos frescos — son dos eventos distintos a
 * propósito: uno es preview efímero, el otro es "esto ya se guardó".
 */
class GestionControles extends Component
{
    use BuscaEnModal;
    use CambiaControlesDelRiesgo;
    use PropuestasEnBloque;

    public int $riesgoId;

    public int $valorTotal = 0;

    public bool $modalAbierto = false;

    public bool $editando = false;

    public bool $esBorrador = true;

    /** Gobierna la visibilidad de los botones de mutar (Editar / Proponer cambio) en la vista. */
    public bool $puedeActualizar = false;

    public string $estadoModelo = 'borrador';

    /**
     * Lo que reducen los planes ya asociados en cada eje (aprobados, según su
     * avance, sin topear): base fija del preview del gestionado. El tope depende
     * de lo que dejen los controles seleccionados (D-088), así que se aplica en el preview.
     *
     * @var list<array{impacto:int, probabilidad:int}>
     */
    public array $reduccionesPlanes = [];

    /** @var array<int, array{id:int, nombre:string, mitigacion_default:int, eje:?string, efectividad:int}> */
    public array $seleccionados = [];

    /**
     * IDs de controles asociados que no se listan: los "borrado" (rechazados,
     * quedan en limbo — ver CLAUDE.md) y los que el usuario actual no puede ver
     * (borrador/validado de un área que no gestiona). Se preservan en el pivot al
     * guardar para no detacharlos silenciosamente (mismo patrón que
     * GestionTareas::$ocultosIds).
     *
     * @var array<int, int>
     */
    public array $ocultosIds = [];

    /** snapshot para cancelar edición */
    private array $snapshot = [];

    /** Atajo «Arreglarlo» del wizard de la revisión inicial (D-093): si el bloque es éste y el usuario puede, lo abre. */
    #[On('revision-arreglar')]
    public function arreglarDesdeRevision(string $bloque, string $codigo = ''): void
    {
        if ($bloque !== 'controles' || ! $this->puedeActualizar) {
            return;
        }

        $this->activarEdicion();
        $this->abrirModal();
    }

    public function mount(Riesgo $riesgo): void
    {
        $this->riesgoId = $riesgo->id;
        $this->valorTotal = $riesgo->valor_total;
        $this->puedeActualizar = Auth::user()->can('proponer', $riesgo);
        $this->cargar();
    }

    /**
     * Otro bloque (o el historial) cambió el riesgo: se recarga lo vigente, salvo
     * que el usuario esté editando, para no pisarle lo que tiene a medio armar.
     */
    #[On('riesgo-actualizado')]
    public function refrescar(): void
    {
        if (! $this->editando) {
            $this->cargar();
        }
    }

    public function activarEdicion(): void
    {
        $this->editando = true;
    }

    public function cancelarEdicion(): void
    {
        $this->cargar();
        $this->editando = false;
        $this->busqueda = '';
        $this->modalAbierto = false;
        $this->dispatch('residual-actualizado', ...$this->residualActual());
    }

    public function abrirModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->modalAbierto = false;
    }

    public function agregar(int $controlId): void
    {
        if ($this->elementoConPropuesta('controles', $controlId)) {
            return;
        }

        if (collect($this->seleccionados)->contains('id', $controlId)) {
            return;
        }

        $control = Control::with(['estado', 'area'])->find($controlId);
        if (! $control) {
            return;
        }

        $this->seleccionados[] = [
            'id' => $control->id,
            'nombre' => $control->nombre,
            'descripcion' => $control->descripcion,
            'mitigacion_default' => $control->mitigacion_default,
            'eje' => $control->eje,
            // Si se quitó y se vuelve a agregar en la misma edición, el sync conserva la efectividad guardada.
            'efectividad' => (int) ($control->riesgos()->whereKey($this->riesgoId)->first()?->pivot->efectividad ?? 100),
            'estado' => $control->estado?->nombre ?? 'borrador',
            'estado_color' => $control->estado?->color ?? 'gray',
            'mitiga' => $control->mitiga(),
            'area' => $control->area?->nombre,
            'puede_ver' => Auth::user()->can('view', $control),
            'url' => route('gestionriesgos.controles.show', $control->id),
        ];

        $this->cerrarModal();
        $this->dispatch('residual-actualizado', ...$this->residualActual());
    }

    public function quitar(int $controlId): void
    {
        if ($this->elementoConPropuesta('controles', $controlId)) {
            return;
        }

        $this->seleccionados = array_values(
            array_filter($this->seleccionados, fn ($c) => $c['id'] !== $controlId)
        );
        $this->dispatch('residual-actualizado', ...$this->residualActual());
    }

    /**
     * Arma el sync (con los ocultos) y el diff (agrega/quita) y los registra como
     * cambio del riesgo (CambiaControlesDelRiesgo): en borrador sincroniza, en modo
     * directo aplica, y si no deja una propuesta por elemento.
     */
    public function guardar(): void
    {
        $riesgo = Riesgo::with('controles.estado')->findOrFail($this->riesgoId);
        $this->authorize('proponer', $riesgo);

        // Sin atributos de pivot: el sync conserva la evidencia de las relaciones
        // que ya existían. Los ocultos (borrado / no visibles) se re-agregan para
        // no detacharlos.
        $sync = [];
        foreach ([...collect($this->seleccionados)->pluck('id'), ...$this->ocultosIds] as $id) {
            $sync[(string) $id] = [];
        }

        $diffRel = $this->construirDiff($riesgo);

        $resultado = $this->registrarCambioControles($riesgo, $sync, $diffRel);

        if ($resultado === 'borrador') {
            if (! empty($diffRel)) {
                $this->dispatch('riesgo-actualizado');
            }
            $this->editando = false;
            $this->dispatch('residual-actualizado', ...$this->residualActual());
            session()->flash('ok', 'Controles actualizados.');

            return;
        }

        $this->dispatch('riesgo-actualizado');
        $this->cancelarEdicion();
        session()->flash('ok', $resultado === 'directo' ? 'Controles actualizados.' : 'Propuesta registrada. Pendiente de envío a comité.');
    }

    /**
     * Diff (agrega/quita) entre los controles actualmente
     * persistidos en el riesgo y la selección en memoria. Vacío si nada cambió.
     * Lo consumen ambas ramas de guardar() (borrador y propuesta de cambio) y lo
     * pinta el historial de actualizaciones vía data['diff']['relaciones'].
     * Compara sólo contra los controles vigentes (no ocultos, ver cargar()) para
     * que el diff no proponga "quitar" un oculto que en realidad se preserva.
     */
    private function construirDiff(Riesgo $riesgo): array
    {
        $user = Auth::user();
        $antesMap = $riesgo->controles
            ->reject(fn ($c) => $c->estado?->nombre === 'borrado' || ! $user->can('view', $c))
            ->mapWithKeys(fn ($c) => [$c->id => ['nombre' => $c->nombre]]);
        $antesIds = $antesMap->keys();
        $despuesIds = collect($this->seleccionados)->pluck('id');

        return array_filter([
            'agrega' => collect($this->seleccionados)
                ->filter(fn ($c) => ! $antesIds->contains($c['id']))
                ->map(fn ($c) => ['id' => $c['id'], 'nombre' => $c['nombre']])
                ->values()->toArray(),
            'quita' => $antesMap->filter(fn ($v, $k) => ! $despuesIds->contains($k))
                ->map(fn ($v, $k) => ['id' => $k, 'nombre' => $v['nombre']])
                ->values()->toArray(),
        ], fn ($a) => ! empty($a));
    }

    /**
     * Residual y gestionado con los controles seleccionados (no persiste, es sólo
     * feedback en vivo, D-088). Misma regla que Riesgo::valor_residual/valor_gestionado:
     * un control no aprobado no mitiga, y el que mitiga lo hace con su valor regulado
     * por el tramo de evidencia de su relación (D-051), sobre su eje
     * (Riesgo::reduccionControlesPorEje()); los planes ya asociados restan sobre lo
     * que dejan esos controles. Un control recién agregado nace al 100%.
     * Tests: la_preview_de_controles_emite_residual_y_gestionado,
     * la_preview_de_gestion_controles_cuadra_con_el_residual_del_modelo,
     * la_preview_de_gestion_controles_respeta_el_eje.
     *
     * @return array{residual:int, gestionado:int}
     */
    private function residualActual(): array
    {
        $controles = collect($this->seleccionados)
            ->filter(fn ($c) => $c['mitiga'] ?? false)
            ->map(fn ($c) => [
                'eje' => $c['eje'] ?? null,
                'valor' => Control::aplicarEvidencia((int) $c['mitigacion_default'], (int) ($c['efectividad'] ?? 100)),
            ]);

        $riesgo = Riesgo::findOrFail($this->riesgoId);
        $controlesPorEje = $riesgo->reduccionControlesPorEje($controles);
        $planes = array_sum($riesgo->reduccionPlanesPorEje($this->reduccionesPlanes, $controlesPorEje));

        return [
            'residual' => Riesgo::pisoResidual($this->valorTotal - array_sum($controlesPorEje)),
            'gestionado' => Riesgo::pisoResidual($this->valorTotal - array_sum($controlesPorEje) - $planes),
        ];
    }

    private function cargar(): void
    {
        $riesgo = Riesgo::with(['controles.estado', 'controles.area', 'planesAccion.estado', 'planesAccion.tareas.estado', 'estado'])->findOrFail($this->riesgoId);
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);
        $this->valorTotal = $riesgo->valor_total;
        $this->esBorrador = $this->estadoModelo === 'borrador';

        // Lo que reducen los planes, por eje (aprobados, en proporción a su avance, D-050).
        $this->reduccionesPlanes = $riesgo->planesAccion->filter(fn ($p) => $p->mitiga())
            ->map(fn ($p) => $p->reduccion_efectiva)->values()->all();

        $user = Auth::user();

        // Los controles "borrado" o no visibles para el usuario actual quedan fuera
        // de la lista pero se recuerdan para preservarlos en el pivot al guardar
        // (ver $ocultosIds y guardar()).
        $this->ocultosIds = $riesgo->controles
            ->filter(fn ($c) => $c->estado?->nombre === 'borrado' || ! $user->can('view', $c))
            ->pluck('id')->all();

        $this->seleccionados = $riesgo->controles
            ->reject(fn ($c) => $c->estado?->nombre === 'borrado' || ! $user->can('view', $c))
            ->sortBy(fn ($c) => Estado::peso($c->estado))
            ->map(fn ($c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'descripcion' => $c->descripcion,
                'mitigacion_default' => $c->mitigacion_default,
                'eje' => $c->eje,
                'efectividad' => (int) $c->pivot->efectividad,
                'estado' => $c->estado?->nombre ?? 'borrador',
                'estado_color' => $c->estado?->color ?? 'gray',
                'mitiga' => $c->mitiga(),
                'area' => $c->area?->nombre,
                'puede_ver' => true,
                'url' => route('gestionriesgos.controles.show', $c->id),
            ])->values()->toArray();
    }

    public function render()
    {
        $riesgoVista = Riesgo::with(['controles.estado'])->findOrFail($this->riesgoId);
        $propuestas = $this->propuestasDe($riesgoVista, 'controles');
        $bloqueados = $this->idsConPropuesta($propuestas, 'controles');
        $yaIds = collect($this->seleccionados)->pluck('id')->merge($bloqueados);

        $resultados = $this->modalAbierto
            ? Control::query()
                ->with(['estado', 'area'])
                ->visiblePara(Auth::user())
                ->whereNot('estado_id', Estado::borrado()->id)
                ->tap(fn ($q) => $this->aplicarFiltrosModal($q, 'controles'))
                ->when($this->busqueda, fn ($q) => $q->where('controles.nombre', 'like', '%'.$this->busqueda.'%'))
                ->whereNotIn('controles.id', $yaIds)
                ->join('estados', 'estados.id', '=', 'controles.estado_id')
                ->select('controles.*')
                ->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('controles.nombre')
                ->limit(20)
                ->get()
            : collect();

        return view('livewire.gestionriesgos.riesgo.show.gestion-controles', [
            'modo' => $this->modoCambio(),
            'bloqueados' => $bloqueados,
            'propuestas' => $propuestas,
            'marcas' => $this->marcasDe($propuestas, 'controles'),
            'diffEnCurso' => $this->editando ? $this->construirDiff($riesgoVista) : [],
            'residualEnEdicion' => $this->editando ? $this->residualActual() : null,
            'resultados' => $resultados,
            ...$this->opcionesFiltrosModal(),
        ]);
    }
}
