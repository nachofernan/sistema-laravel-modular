<?php

namespace App\Livewire\GestionRiesgos;

use App\Livewire\GestionRiesgos\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cambio de área (y con ella de gerencia) de un elemento fuera de borrador (D-064, D-066). Es
 * una propuesta de campos más (`area_id` y, salvo en el riesgo, `user_id`) por
 * Actualizacion::registrarCambioCampos(): la valida el responsable primario del área de
 * origen —la vigente— o, si va a otra gerencia, el de destino (D-068), y la aprueba el comité.
 * Destino (D-066): cualquier área de la gerencia donde está, o el tope de otra gerencia —no sus
 * sectores: una vez allí, esa gerencia decide a qué área va—. Al pasar a otra gerencia el
 * responsable pasa a ser su gerente (gerenteDe()); dentro de la misma se elige entre los que
 * pueden serlo del área. En el riesgo `user_id` es quien lo registró, así que sólo se cambia el
 * área. En borrador el área se edita con el formulario completo.
 * Tests: CambioAreaTest.
 */
class CambioArea extends Component
{
    use PropuestasEnBloque;

    private const MODELOS = [
        'riesgo' => Riesgo::class,
        'control' => Control::class,
        'objetivo' => Objetivo::class,
        'plan' => PlanAccion::class,
        'tarea' => Tarea::class,
    ];

    #[Locked]
    public string $modelType;

    #[Locked]
    public int $modelId;

    public string $estadoModelo = 'borrador';

    public bool $abierto = false;

    /** Área y responsable elegidos, como strings del select ('' = sin elegir). */
    public string $areaId = '';

    public string $responsableId = '';

    public string $mensaje = '';

    #[On('{modelType}-actualizado')]
    public function refrescar(): void {}

    public function mount(string $modelType, int $modelId): void
    {
        abort_unless(isset(self::MODELOS[$modelType]), 404);
        $this->modelType = $modelType;
        $this->modelId = $modelId;
    }

    private function entidad(): Model
    {
        return (self::MODELOS[$this->modelType])::with(['estado', 'area', 'user'])->findOrFail($this->modelId);
    }

    private function cambiaResponsable(): bool
    {
        return $this->modelType !== 'riesgo';
    }

    public function abrir(): void
    {
        $entidad = $this->entidad();
        $this->authorize('update', $entidad);

        $this->areaId = (string) $entidad->area_id;
        $this->responsableId = $this->cambiaResponsable() ? (string) $entidad->user_id : '';
        $this->mensaje = '';
        $this->resetValidation();
        $this->abierto = true;
    }

    public function cerrar(): void
    {
        $this->abierto = false;
        $this->reset(['areaId', 'responsableId', 'mensaje']);
        $this->resetValidation();
    }

    /** Al cambiar el área, el responsable elegido se borra si no puede serlo de la nueva. */
    public function updatedAreaId(): void
    {
        if (! in_array((int) $this->responsableId, $this->responsablesPermitidos($this->entidad()), true)) {
            $this->responsableId = '';
        }
    }

    /** Ids de las áreas de la gerencia donde está hoy el elemento (vacío si no tiene gerencia). */
    private function idsGerenciaActual(Model $entidad): array
    {
        return $entidad->area?->gerencia()?->obtenerIdsSubarbol() ?? [];
    }

    /** Destinos posibles: las áreas de su gerencia o el tope de otra gerencia (D-066). */
    private function areasDestino(Model $entidad): array
    {
        return array_values(array_unique([...$this->idsGerenciaActual($entidad), ...Gerencia::pluck('area_id')->all()]));
    }

    private function vaAOtraGerencia(Model $entidad): bool
    {
        return $this->areaId !== '' && Actualizacion::esOtraGerencia($entidad, $this->areaId);
    }

    /**
     * Pisa el de EligeRol: un cambio a otra gerencia lo valida el destino (D-068), así que el
     * modo («directo» o «propuesta») depende también del área elegida.
     */
    private function estadoParaActualizacion(): int
    {
        $entidad = $this->entidad();
        $destino = $this->vaAOtraGerencia($entidad) ? (int) $this->areaId : null;

        return Actualizacion::estadoInicialParaCambio(Auth::user(), $this->estadoModelo, $this->areaModelo, $this->comoComite, $destino);
    }

    /**
     * El gerente de una gerencia: el responsable del área en el organigrama o, si no está
     * cargado, el único responsable primario de esa área. Si no se puede saber, null (queda sin
     * asignar y lo define la gerencia destino).
     * Test: al_pasar_a_otra_gerencia_el_responsable_es_su_gerente.
     */
    public static function gerenteDe(Area $gerencia): ?User
    {
        if ($gerencia->responsable_id) {
            return User::find($gerencia->responsable_id);
        }
        $responsables = User::role(User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO)->where('area_id', $gerencia->id)->get();

        return $responsables->count() === 1 ? $responsables->first() : null;
    }

    /**
     * Los responsables posibles del área elegida y, si el área no cambia, el actual aunque
     * quede fuera de la regla (como en la edición: abrir y guardar no lo pierde).
     *
     * @return list<int>
     */
    private function responsablesPermitidos(Model $entidad): array
    {
        $ids = $this->idsResponsables();
        if ((int) $this->areaId === (int) $entidad->area_id && $entidad->user_id) {
            $ids[] = $entidad->user_id;
        }

        return $ids;
    }

    /** @return list<int> */
    private function idsResponsables(): array
    {
        $area = $this->areaId !== '' ? Area::find($this->areaId) : null;

        return $area ? User::whereIn('area_id', $area->idsAreasDeResponsables())->pluck('id')->all() : [];
    }

    /**
     * Valida en el borde y registra la propuesta sólo con lo que cambió. Se aplica en el acto
     * cuando lo hace quien igual la validaría o aprobaría (mismo criterio que la ficha).
     * Tests: un_colaborador_propone_mover_un_control_a_otra_gerencia_y_queda_en_borrador,
     * el_responsable_primario_de_origen_valida_y_el_comite_aprueba_el_cambio_de_area,
     * el_responsable_tiene_que_poder_serlo_del_area_de_destino,
     * a_otra_gerencia_se_manda_a_la_gerencia_y_no_a_sus_sectores,
     * quien_no_opera_en_el_area_de_origen_no_puede_proponer_el_cambio.
     */
    public function guardar(): void
    {
        $entidad = $this->entidad();
        $this->authorize('update', $entidad);
        abort_if($entidad->estado?->nombre === 'borrador', 403);

        $campos = $this->camposAGuardar($entidad);
        if ($campos === null) {
            return;
        }

        $actualizacion = Actualizacion::registrarCambioCampos($entidad, Auth::user(), $this->mensaje, $campos, $this->comiteElegido());

        $this->dispatch("{$this->modelType}-actualizado");
        $this->cerrar();
        session()->flash('ok', isset($actualizacion->data['activated_by']) ? 'Área actualizada.' : 'Propuesta de cambio de área registrada. Pendiente de validación.');
    }

    protected function validarAntesDeGuardar(): bool
    {
        return $this->camposAGuardar($this->entidad()) !== null;
    }

    /**
     * Valida en el borde y arma área y responsable si cambiaron. null si hay una propuesta de
     * área pendiente o no hay cambios (deja el error en el formulario). Lo usan guardar() y,
     * antes de preguntar el rol, validarAntesDeGuardar().
     */
    private function camposAGuardar(Model $entidad): ?array
    {

        $otraGerencia = $this->vaAOtraGerencia($entidad);

        $this->validate([
            'areaId' => ['required', Rule::in(array_map('strval', $this->areasDestino($entidad)))],
            // Hacia otra gerencia el responsable no se elige: pasa a ser su gerente.
            'responsableId' => $otraGerencia ? [] : ['nullable', Rule::in(array_map('strval', $this->responsablesPermitidos($entidad)))],
            'mensaje' => 'required|string|min:3',
        ], [
            'areaId.required' => 'Elegí el área de destino.',
            'areaId.in' => 'A otra gerencia se manda a la gerencia misma; después ella define el área.',
            'responsableId.in' => 'El responsable tiene que pertenecer al área elegida, a una de sus sub-áreas o a un área superior de su gerencia.',
            'mensaje.required' => 'Contá brevemente por qué se cambia.',
        ]);

        if ($this->camposConPropuesta($entidad) !== []) {
            $this->addError('areaId', 'Ya hay una propuesta de cambio de área pendiente.');

            return null;
        }

        $campos = [];
        if ((int) $this->areaId !== (int) $entidad->area_id) {
            $campos['area_id'] = (int) $this->areaId;
        }
        if ($this->cambiaResponsable()) {
            $responsable = $otraGerencia
                ? self::gerenteDe(Area::find($this->areaId))?->id
                : ($this->responsableId !== '' ? (int) $this->responsableId : null);
            if ($responsable !== $entidad->user_id) {
                $campos['user_id'] = $responsable;
            }
        }
        if ($campos === []) {
            $this->addError('areaId', 'No hay cambios para guardar.');

            return null;
        }

        return $campos;
    }

    /** Campos de área/responsable con una propuesta pendiente: mientras tanto no se propone otra. */
    private function camposConPropuesta(Model $entidad): array
    {
        return $this->propuestasDeArea($entidad)
            ->flatMap(fn ($p) => array_keys($p->data['diff']['campos'] ?? []))
            ->intersect(['area_id', 'user_id'])->unique()->values()->all();
    }

    private function propuestasDeArea(Model $entidad)
    {
        return $this->propuestasDe($entidad, 'campos')
            ->filter(fn ($p) => array_intersect(array_keys($p->data['diff']['campos'] ?? []), ['area_id', 'user_id']) !== [])
            ->values();
    }

    public function render()
    {
        $entidad = $this->entidad();
        $this->estadoModelo = $entidad->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($entidad);
        $propuestas = $this->propuestasDeArea($entidad);

        return view('livewire.gestionriesgos.cambio-area', [
            'entidad' => $entidad,
            'gerencia' => $entidad->area?->gerencia(),
            'puedeCambiar' => $this->estadoModelo !== 'borrador' && $this->estadoModelo !== 'borrado'
                && Auth::user()->can('update', $entidad) && $propuestas->isEmpty(),
            'modo' => $this->modoCambio(),
            'propuestas' => $propuestas,
            'cambiaResponsable' => $this->cambiaResponsable(),
            'areasPropias' => $this->abierto ? Area::whereIn('id', $this->idsGerenciaActual($entidad))->orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'otrasGerencias' => $this->abierto
                ? Area::whereIn('id', array_diff($this->areasDestino($entidad), $this->idsGerenciaActual($entidad)))->orderBy('nombre')->get(['id', 'nombre'])
                : collect(),
            'otraGerencia' => $this->abierto && $this->vaAOtraGerencia($entidad),
            'gerenteDestino' => $this->abierto && $this->vaAOtraGerencia($entidad) ? self::gerenteDe(Area::find($this->areaId)) : null,
            'responsables' => $this->abierto
                ? User::whereIn('id', $this->responsablesPermitidos($entidad))->orderBy('realname')->get(['id', 'realname'])
                : collect(),
        ]);
    }
}
