<?php

namespace App\Livewire\GestionRiesgos\Control\Show;

use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\BuscaEnModal;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\CambiaControlesDelRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Testeo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Bloque "Riesgos que mitiga" de control/show: los riesgos asociados que el
 * usuario puede ver, con lo que este control mitiga en cada uno, su evidencia de
 * cumplimiento con el último testeo y su total → residual (accessors de Riesgo).
 * Lo único que se edita por relación es la evidencia, con el testeo del auditor
 * (Testeo::registrar(), D-040), y hay un modal para el historial de testeos. El
 * control mitiga su propio valor en cada riesgo (D-051). Desde acá también se
 * asocian y quitan riesgos (D-082, espejo de RiesgosPlan/D-071): cada alta o baja
 * es un cambio **del riesgo**, pide `proponer` sobre ese riesgo y sigue el mismo
 * camino que el bloque Controles del riesgo (CambiaControlesDelRiesgo). Las acciones
 * son de a una: agregar() / quitar() preparan el riesgo destino y pedirGuardar()
 * termina en guardar(). Se refresca con 'control-actualizado' porque cambiar el
 * valor del control mueve los números.
 * Tests: RiesgosControlTest.
 */
class RiesgosControl extends Component
{
    use BuscaEnModal;
    use CambiaControlesDelRiesgo;
    use PropuestasEnBloque;
    use WithFileUploads;

    #[Locked]
    public int $controlId;

    /** Riesgo sobre el que se va a guardar la asociación en curso (lo usa PropuestasEnBloque). */
    #[Locked]
    public ?int $riesgoId = null;

    /** 'agrega' | 'quita': la acción en curso sobre $riesgoId. */
    #[Locked]
    public ?string $operacion = null;

    /** Estado del riesgo destino: lo consumen modoCambio() y EligeRol. */
    public string $estadoModelo = 'borrador';

    public bool $modalAbierto = false;

    public string $error = '';

    /** Relación que se está testeando (null = modal cerrado) y los datos del testeo. */
    public ?int $testeoRiesgoId = null;

    public ?int $efectividad = null;

    public string $fecha = '';

    public string $comentario = '';

    /** Adjuntos temporales de Livewire para el testeo que se está cargando. */
    public array $archivos = [];

    /** Relación cuyo historial de testeos se muestra (null = modal cerrado). */
    public ?int $historialRiesgoId = null;

    /** Atajo «Arreglarlo» del wizard de la revisión inicial (D-093): si el bloque es éste y el usuario puede, lo abre. */
    #[On('revision-arreglar')]
    public function arreglarDesdeRevision(string $bloque, string $codigo = ''): void
    {
        if ($bloque !== 'riesgos') {
            return;
        }

        $this->abrirModal();
    }

    public function mount(Control $control): void
    {
        $this->controlId = $control->id;
    }

    #[On('control-actualizado')]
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
        $this->authorize('proponer', $riesgo);

        $this->riesgoId = $riesgo->id;
        $this->operacion = $operacion;
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);
        $this->error = '';

        $this->pedirGuardar();
    }

    /**
     * Aplica la acción preparada sobre el riesgo destino. Revalida del lado servidor el
     * permiso y que no haya ya una propuesta pendiente de este control en el riesgo. El
     * sync lleva todos los controles del riesgo (también los que el usuario no ve) sin
     * atributos de pivot, así no detacha ninguno ni pierde la evidencia de cada relación.
     * Tests: un_control_agrega_un_riesgo_en_borrador, un_control_propone_agregar_un_riesgo_validado,
     * un_control_quita_un_riesgo_y_conserva_los_otros_controles,
     * no_se_asocia_un_riesgo_de_otra_gerencia_desde_el_control.
     */
    public function guardar(): void
    {
        if (! $this->riesgoId || ! in_array($this->operacion, ['agrega', 'quita'], true)) {
            return;
        }

        $control = Control::with('estado')->findOrFail($this->controlId);
        $riesgo = Riesgo::with(['estado', 'controles'])->findOrFail($this->riesgoId);
        $this->authorize('proponer', $riesgo);
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);

        if ($error = $this->motivoBloqueo($control, $riesgo)) {
            $this->error = $error;
            $this->reiniciarAccion();

            return;
        }

        $actuales = $riesgo->controles->pluck('id');
        $ids = ($this->operacion === 'agrega' ? $actuales->push($control->id) : $actuales->reject(fn ($id) => $id === $control->id))
            ->unique()->values();
        $sync = $ids->mapWithKeys(fn ($id) => [(string) $id => []])->all();
        $diffRel = [$this->operacion => [['id' => $control->id, 'nombre' => $control->nombre]]];

        $resultado = $this->registrarCambioControles($riesgo, $sync, $diffRel);
        $agrega = $this->operacion === 'agrega';
        $this->reiniciarAccion();
        $this->cerrarModal();

        if ($resultado === 'propuesta') {
            session()->flash('ok', 'Propuesta registrada en el riesgo. Pendiente de envío a comité.');

            return;
        }

        // El cambio ya es vigente: se recarga la pantalla para que se recalculen los números.
        session()->flash('ok', $agrega ? 'Riesgo asociado.' : 'Riesgo quitado.');
        $this->redirectRoute('gestionriesgos.controles.show', $control->id);
    }

    /** Por qué no se puede hacer la acción preparada (null si se puede). */
    private function motivoBloqueo(Control $control, Riesgo $riesgo): ?string
    {
        if ($control->estado?->nombre === 'borrado' || $riesgo->estado?->nombre === 'borrado') {
            return 'No se pueden asociar elementos rechazados.';
        }

        if (in_array($riesgo->id, $this->riesgosConPropuesta($this->propuestasDelControl()), true)) {
            return "El riesgo «{$riesgo->nombre}» ya tiene una propuesta pendiente con este control.";
        }

        $asociado = $riesgo->controles->contains('id', $control->id);

        if ($this->operacion === 'agrega') {
            return $asociado ? 'El riesgo ya está asociado a este control.' : null;
        }

        return $asociado ? null : 'El riesgo no está asociado a este control.';
    }

    private function reiniciarAccion(): void
    {
        $this->riesgoId = null;
        $this->operacion = null;
        $this->estadoModelo = 'borrador';
        $this->areaModelo = null;
    }

    /**
     * Propuestas pendientes de los riesgos que agregan o quitan este control.
     * Viven en el historial de cada riesgo; acá se listan sólo las de riesgos visibles.
     */
    private function propuestasDelControl(): Collection
    {
        $user = Auth::user();

        return Actualizacion::query()
            ->where('actualizable_type', (new Riesgo)->getMorphClass())
            ->propuestasPendientes('controles')
            ->with(['actualizable.estado', 'user', 'estado'])
            ->latest('created_at')
            ->get()
            ->filter(fn ($p) => $p->actualizable && $user->can('view', $p->actualizable)
                && collect($p->data['diff']['relaciones']['controles'] ?? [])
                    ->flatten(1)->contains(fn ($item) => (int) ($item['id'] ?? 0) === $this->controlId))
            ->values();
    }

    /** @return array<int, int> */
    private function riesgosConPropuesta(Collection $propuestas): array
    {
        return $propuestas->pluck('actualizable_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    public function abrirTesteo(int $riesgoId): void
    {
        [$control, $riesgo] = $this->relacion($riesgoId);
        $this->authorize('testear', [$control, $riesgo]);

        $this->testeoRiesgoId = $riesgoId;
        $this->efectividad = (int) $riesgo->pivot->efectividad;
        $this->fecha = now()->toDateString();
        $this->reset(['comentario', 'archivos']);
        $this->resetValidation();
    }

    public function cerrarTesteo(): void
    {
        $this->reset(['testeoRiesgoId', 'efectividad', 'fecha', 'comentario', 'archivos']);
        $this->resetValidation();
    }

    public function quitarArchivo(int $indice): void
    {
        unset($this->archivos[$indice]);
        $this->archivos = array_values($this->archivos);
    }

    /**
     * Registra el testeo de la relación abierta. Autoriza ControlPolicy::testear()
     * con el riesgo, valida en el borde y deja los adjuntos en el testeo.
     * Tests: un_auditor_registra_un_testeo_y_se_aplica_en_el_acto,
     * nadie_mas_que_el_auditor_registra_un_testeo,
     * la_fecha_del_testeo_no_puede_ser_futura, un_testeo_guarda_sus_adjuntos.
     */
    public function guardarTesteo(): void
    {
        if ($this->testeoRiesgoId === null) {
            return;
        }

        [$control, $riesgo] = $this->relacion($this->testeoRiesgoId);
        $this->authorize('testear', [$control, $riesgo]);

        $this->validate([
            'efectividad' => 'required|integer|min:0|max:100',
            'fecha' => 'required|date|before_or_equal:today',
            'comentario' => 'required|string|min:3',
            'archivos.*' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
        ], [
            'comentario.required' => 'Contá brevemente el resultado del testeo.',
            'fecha.before_or_equal' => 'La fecha del testeo no puede ser futura.',
        ]);

        $testeo = Testeo::registrar($control->load('estado'), $riesgo, Auth::user(), (int) $this->efectividad, Carbon::parse($this->fecha), $this->comentario);

        // Los medios van después de crear el testeo (mueven archivos en disco).
        foreach ($this->archivos as $archivo) {
            $testeo->addMedia($archivo->getRealPath())
                ->usingFileName($archivo->getClientOriginalName())
                ->toMediaCollection('adjuntos');
        }

        $this->cerrarTesteo();
        $this->dispatch('control-actualizado');
        session()->flash('ok', 'Testeo registrado.');
    }

    public function verTesteos(int $riesgoId): void
    {
        $this->relacion($riesgoId);
        $this->historialRiesgoId = $riesgoId;
    }

    public function cerrarTesteos(): void
    {
        $this->historialRiesgoId = null;
    }

    /** El control y el riesgo de la relación, con el pivot cargado. */
    private function relacion(int $riesgoId): array
    {
        $control = Control::with('estado')->findOrFail($this->controlId);
        $riesgo = $control->riesgos()->with('estado')->findOrFail($riesgoId);

        return [$control, $riesgo];
    }

    public function render()
    {
        $control = Control::with('estado')->findOrFail($this->controlId);
        $user = Auth::user();

        $riesgos = $control->riesgos()
            ->visiblePara($user)
            ->with(['estado', 'tipoRiesgo', 'area', 'controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])
            ->get();

        $editable = $control->estado?->nombre !== 'borrado';
        $propuestas = $this->propuestasDelControl();
        $conPropuesta = $this->riesgosConPropuesta($propuestas);

        // Qué filas se pueden testear o quitar, y cuáles esperan un cambio ya propuesto en el riesgo.
        $pendientes = [];
        $puedeTestear = [];
        $puedeQuitar = [];
        foreach ($riesgos as $riesgo) {
            $pendientes[$riesgo->id] = in_array($riesgo->id, $conPropuesta, true);
            $puedeTestear[$riesgo->id] = $user->can('testear', [$control, $riesgo]);
            $puedeQuitar[$riesgo->id] = $editable && ! $pendientes[$riesgo->id]
                && $riesgo->estado?->nombre !== 'borrado' && $user->can('proponer', $riesgo);
        }

        $resultados = $this->modalAbierto && $editable
            ? Riesgo::query()
                ->with(['estado', 'area', 'tipoRiesgo'])
                ->visiblePara($user)
                ->whereNot('riesgos.estado_id', Estado::borrado()->id)
                ->tap(fn ($q) => $this->aplicarFiltrosModal($q, 'riesgos'))
                ->when($this->busqueda, fn ($q) => $q->where('riesgos.nombre', 'like', '%'.$this->busqueda.'%'))
                ->whereNotIn('riesgos.id', $control->riesgos()->pluck('riesgos.id')->merge($conPropuesta))
                ->join('estados', 'estados.id', '=', 'riesgos.estado_id')
                ->select('riesgos.*')
                ->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('riesgos.nombre')
                ->limit(40)
                ->get()
                // Sólo los riesgos sobre los que el usuario puede proponer: el cambio es del riesgo.
                ->filter(fn ($r) => $user->can('proponer', $r))
                ->take(20)
                ->values()
            : collect();

        // Testeos de las relaciones visibles: de entrada se muestra sólo el último de cada una.
        $testeos = Testeo::where('control_id', $control->id)
            ->whereIn('riesgo_id', $riesgos->pluck('id'))
            ->with(['user', 'media'])
            ->latest('fecha')->latest('id')
            ->get()
            ->groupBy('riesgo_id');

        return view('livewire.gestionriesgos.control.show.riesgos-control', [
            'control' => $control,
            'riesgos' => Estado::ordenarColeccion($riesgos),
            'ocultos' => $control->riesgos()->count() - $riesgos->count(),
            'mitiga' => $control->mitiga(),
            'pendientes' => $pendientes,
            'puedeTestear' => $puedeTestear,
            'puedeQuitar' => $puedeQuitar,
            'editable' => $editable,
            'propuestas' => $propuestas,
            'resultados' => $resultados,
            'testeos' => $testeos,
            'enTesteo' => $this->testeoRiesgoId ? $riesgos->firstWhere('id', $this->testeoRiesgoId) : null,
            'enHistorial' => $this->historialRiesgoId ? $riesgos->firstWhere('id', $this->historialRiesgoId) : null,
            ...$this->opcionesFiltrosModal(),
        ]);
    }
}
