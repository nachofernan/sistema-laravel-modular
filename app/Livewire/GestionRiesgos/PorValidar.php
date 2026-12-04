<?php

namespace App\Livewire\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Services\GestionRiesgos\ValidacionMasivaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Card «Por validar» del lateral de las fichas, arriba de Actividad (D-073): junta lo que
 * el usuario puede mandar al comité desde esta ficha y no se renderiza si no hay nada.
 * - Entidad en borrador que puede validar: la leyenda y lo que va con ella; el botón
 *   abre la validación en cascada de siempre (ValidacionCascadaModal).
 * - Entidad validada o aprobada: sus propuestas en borrador que puede validar y los
 *   elementos nuevos en borrador que esas propuestas vinculan (un control recién creado),
 *   de a uno o todo junto.
 * Tests: PorValidarTest.
 */
class PorValidar extends Component
{
    /** Relación del diff → modelo de los elementos que una propuesta puede vincular. */
    private const RELACIONES = [
        'objetivos' => Objetivo::class,
        'controles' => Control::class,
        'planesAccion' => PlanAccion::class,
        'tareas' => Tarea::class,
    ];

    private const TIPOS = [
        Objetivo::class => 'objetivo',
        Control::class => 'control',
        PlanAccion::class => 'plan',
        Tarea::class => 'tarea',
    ];

    #[Locked]
    public string $modelType;

    #[Locked]
    public int $modelId;

    public ?string $aviso = null;

    #[On('{modelType}-actualizado')]
    public function refrescar(): void {}

    public function mount(string $modelType, int $modelId): void
    {
        $this->modelType = $modelType;
        $this->modelId = $modelId;
    }

    public function validarPropuesta(int $id): void
    {
        $propuesta = $this->propuestaDeLaFicha($id);
        $this->authorize('validar', $propuesta);

        $propuesta->marcarValidada(Auth::user());
        $this->terminar('Propuesta enviada a comité.');
    }

    public function validarElemento(string $tipo, int $id): void
    {
        $elemento = $this->elementosNuevos($this->propuestas($this->entidad()))
            ->first(fn (array $e) => $e['tipo'] === $tipo && $e['modelo']->id === $id);
        abort_unless($elemento && $elemento['motivo'] === null, 403);

        app(ValidacionMasivaService::class)->validarUno($elemento['modelo'], Auth::user());
        $this->terminar("«{$elemento['modelo']->nombre}» enviado a comité.");
    }

    /**
     * Valida de una todo lo que lista la card: primero los elementos nuevos (así la
     * propuesta que los vincula no llega al comité apuntando a un borrador) y después
     * cada propuesta. Lo que tiene un motivo para no validarse queda afuera y sigue
     * en la card, igual que los opcionales de la cascada.
     * Test: validar_todo_valida_las_propuestas_y_los_elementos_nuevos_y_quedan_esperando_al_comite.
     */
    public function validarTodo(): void
    {
        $usuario = Auth::user();
        $propuestas = $this->propuestas($this->entidad());
        abort_if($propuestas->isEmpty(), 403);
        $servicio = app(ValidacionMasivaService::class);

        [$validables, $trabados] = $this->elementosNuevos($propuestas)->partition(fn (array $e) => $e['motivo'] === null);
        // La propuesta que vincula un elemento que no se pudo validar se queda con él en la card.
        $claveTrabada = $trabados->map(fn (array $e) => $e['modelo']::class.':'.$e['modelo']->id);
        [$aValidar, $quedan] = $propuestas->partition(
            fn (Actualizacion $p) => $this->clavesQueAgrega($p)->intersect($claveTrabada)->isEmpty()
        );

        DB::connection('gestionriesgos')->transaction(function () use ($validables, $aValidar, $servicio, $usuario) {
            foreach ($validables as $elemento) {
                $servicio->validarUno($elemento['modelo'], $usuario);
            }
            foreach ($aValidar as $propuesta) {
                $this->authorize('validar', $propuesta);
                $propuesta->marcarValidada($usuario);
            }
        });

        $this->terminar($quedan->isEmpty()
            ? 'Cambios enviados: quedan a la vista del comité.'
            : 'Se envió a comité lo que estaba listo. Lo que sigue en la card necesita que antes se resuelva su motivo.');
    }

    public function render()
    {
        $entidad = $this->entidad();
        $estado = $entidad->estado?->nombre;
        $user = Auth::user();

        $datos = ['modo' => null, 'sustantivo' => $this->sustantivo(), 'femenino' => $this->modelType === 'tarea'];

        if ($estado === 'borrador') {
            if ($user->can('validar', $entidad)) {
                $analisis = app(ValidacionMasivaService::class)->analizar($entidad, 'validar', $user);
                $datos = [
                    'modo' => 'entidad',
                    'acompanan' => collect([...$analisis['bloqueantes'], ...$analisis['opcionales']])
                        ->where('estado', 'borrador')->where('interno', '!=', true)->values(),
                    'impedimentos' => $analisis['impedimentos'],
                ] + $datos;
            }
        } else {
            $propuestas = $this->propuestas($entidad);
            if ($propuestas->isNotEmpty()) {
                $datos = [
                    'modo' => 'propuestas',
                    'propuestas' => $propuestas,
                    'elementos' => $this->elementosNuevos($propuestas),
                    'aprobada' => $estado === 'aprobado',
                ] + $datos;
            }
        }

        return view('livewire.gestionriesgos.por-validar', $datos);
    }

    private function terminar(string $aviso): void
    {
        $this->aviso = $aviso;
        $this->dispatch("{$this->modelType}-actualizado");
    }

    private function entidad(): Model
    {
        return match ($this->modelType) {
            'riesgo' => Riesgo::with('estado')->findOrFail($this->modelId),
            'control' => Control::with('estado')->findOrFail($this->modelId),
            'objetivo' => Objetivo::with('estado')->findOrFail($this->modelId),
            'plan' => PlanAccion::with('estado')->findOrFail($this->modelId),
            'tarea' => Tarea::with('estado')->findOrFail($this->modelId),
        };
    }

    private function sustantivo(): string
    {
        return match ($this->modelType) {
            'riesgo' => 'el riesgo',
            'control' => 'el control',
            'objetivo' => 'el objetivo',
            'plan' => 'el plan',
            'tarea' => 'la tarea',
        };
    }

    /** Propuestas en borrador de esta ficha que el usuario puede validar, en el orden en que se hicieron. */
    private function propuestas(Model $entidad): Collection
    {
        return $entidad->actualizaciones()
            ->propuestasPendientes()
            ->where('estado_id', Estado::borrador()->id)
            ->with(['user', 'estado', 'actualizable'])
            ->reorder('id')
            ->get()
            ->filter(fn (Actualizacion $p) => Auth::user()->can('validar', $p))
            ->values();
    }

    private function propuestaDeLaFicha(int $id): Actualizacion
    {
        $propuesta = $this->propuestas($this->entidad())->firstWhere('id', $id);
        abort_unless($propuesta, 403);

        return $propuesta;
    }

    /** "Clase:id" de cada elemento que la propuesta agrega a una relación. */
    private function clavesQueAgrega(Actualizacion $propuesta): Collection
    {
        return collect(self::RELACIONES)->flatMap(fn (string $clase, string $relacion) => collect($propuesta->data['diff']['relaciones'][$relacion]['agrega'] ?? [])
            ->map(fn (array $item) => $clase.':'.$item['id']));
    }

    /**
     * Elementos que las propuestas agregan y que siguen en borrador (no internos, D-044),
     * cada uno con el motivo por el que el usuario no lo puede validar (null si puede).
     *
     * @return Collection<int, array{tipo: string, modelo: Model, motivo: ?string}>
     */
    private function elementosNuevos(Collection $propuestas): Collection
    {
        $ids = [];
        foreach ($propuestas->flatMap(fn (Actualizacion $p) => $this->clavesQueAgrega($p)) as $clave) {
            [$clase, $id] = explode(':', $clave);
            $ids[$clase][] = (int) $id;
        }

        $servicio = app(ValidacionMasivaService::class);

        return collect($ids)
            ->flatMap(fn (array $lista, string $clase) => $clase::with('estado')->whereIn('id', array_unique($lista))->get())
            ->filter(fn (Model $m) => $m->estado?->nombre === 'borrador' && ! $m->interno)
            ->map(fn (Model $m) => [
                'tipo' => self::TIPOS[$m::class],
                'modelo' => $m,
                'motivo' => $servicio->motivoParaNoValidar($m, Auth::user()),
            ])
            ->values();
    }
}
