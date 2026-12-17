<?php

namespace App\Livewire\GestionRiesgos\RevisionInicial;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Services\GestionRiesgos\RevisionInicial\DetectorInconsistencias;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Revisión inicial en la ficha de un elemento (D-048, D-049, D-093): un aviso de
 * una línea con el estado y un checklist en un panel lateral, que deja la ficha
 * a la vista. Cada inconsistencia de DetectorInconsistencias es un ítem con su
 * estado vivo (falta / propuesto en borrador / enviado a comité / listo), qué es
 * y por qué importa, y el botón que abre el bloque de la ficha donde se arregla
 * (evento `revision-arreglar`) o lleva a Recalcular. Al pie, "Marcar revisado" y
 * "Firmar" ("Validar y firmar" si hay cambios en borrador) para quien la Policy
 * deja, y "Proponer eliminación", la otra salida (D-058). Un <style> marca en
 * rojo o ámbar los bloques con algo abierto. Firmado, se reduce a una línea.
 * Se refresca con el evento "{tipo}-actualizado" que emiten los bloques, y lo
 * emite al validar cambios para que los bloques se refresquen.
 * Tests: RevisionInicialFichaTest.
 */
class PendientesFicha extends Component
{
    /**
     * Cada inconsistencia como ítem del checklist: [bloque de la ficha donde se
     * arregla (id de ancla, y el que escucha `revision-arreglar`), texto del botón,
     * qué es y por qué importa, título corto del ítem].
     *
     * @var array<string, array<string, array{0: string, 1: string, 2: string, 3: string}>>
     */
    private const PASOS = [
        'riesgo' => [
            'sin_fundamento' => ['ficha', 'Completar fundamento', 'Aceptar o compartir un riesgo es una decisión que hay que justificar. Escribí el fundamento en la ficha, o cambiá la respuesta.', 'Fundamento de la respuesta'],
            'sin_objetivo' => ['objetivos', 'Asociar objetivos', 'Todo riesgo amenaza algún objetivo de la empresa. Asociá al menos uno.', 'Objetivos'],
            'mitigar_sin_plan' => ['planes', 'Asociar un plan', 'Si la respuesta es Reducir / Mitigar, tiene que haber un plan de acción que lo haga. Asociá uno, o cambiá la respuesta en la ficha.', 'Plan de acción'],
            'sin_controles' => ['controles', 'Asociar controles', 'Sin controles, el valor residual queda igual al inherente. Si de verdad no tiene ninguno, se completa igual con un comentario.', 'Controles'],
            'sin_evaluacion' => ['valor', 'Recalcular', 'El valor que vino de la carga inicial no sale del cuestionario vigente. Hay que contestarlo para tener impacto y probabilidad actuales.', 'Evaluación vigente'],
        ],
        'control' => [
            'sin_cuestionario' => ['valor', 'Contestar el cuestionario', 'El valor del control sale del cuestionario. Sin contestarlo conserva su número anterior, pero no se puede enviar a comité ni aprobar.', 'Cuestionario del control'],
            'sin_eje' => ['ficha', 'Definir el eje', 'Indica si el control baja la probabilidad, el impacto o ambos: de eso depende cómo descuenta del riesgo.', 'Eje que mitiga'],
            'sin_riesgos' => ['riesgos', 'Asociar riesgos', 'Un control que no mitiga ningún riesgo no aporta a la matriz. Asociale los riesgos que cubre.', 'Riesgos que mitiga'],
        ],
        'objetivo' => [
            'sin_riesgos' => ['riesgos', 'Asociar riesgos', 'Cada objetivo tiene que tener identificados los riesgos que lo amenazan.', 'Riesgos asociados'],
        ],
        'plan' => [
            'sin_riesgos' => ['riesgos', 'Asociar riesgos', 'Un plan existe para bajar algún riesgo. Asociale los riesgos que trata.', 'Riesgos que trata'],
            'sin_tareas' => ['tareas', 'Crear una tarea', 'El avance del plan es el promedio de sus tareas: sin tareas no hay forma de seguirlo.', 'Tareas'],
            'sin_valor' => ['valor', 'Cargar el valor', 'Sin el valor estimado, el plan no descuenta nada del riesgo gestionado.', 'Valor estimado'],
            'tareas_sin_fecha' => ['tareas', 'Ver tareas', 'Sin fecha no se sabe si la tarea está al día. Cargala en cada una:', 'Fechas de las tareas'],
            'tareas_vencidas' => ['tareas', 'Ver tareas', 'Si ya se terminaron, cargá el avance; si se reprogramaron, actualizá la fecha:', 'Tareas vencidas'],
        ],
    ];

    /** Los de todos los tipos: el área y el responsable se cambian en el bloque CambioArea (D-064). */
    private const PASOS_COMUNES = [
        'sin_area' => ['area', 'Asignar área', 'Sin área, ninguna gerencia lo tiene a cargo, y nadie puede completar su revisión.', 'Área'],
        'sin_responsable' => ['area', 'Asignar responsable', 'Sin responsable no hay a quién pedirle el seguimiento.', 'Responsable'],
    ];

    /** Estado de un ítem del checklist, de lo que falta a lo resuelto. */
    private const ORDEN_ESTADOS = ['error' => 0, 'advertencia' => 1, 'borrador' => 2, 'en_curso' => 3, 'listo' => 4, 'eliminacion' => 5];

    public string $tipo;

    public int $modeloId;

    /** Acción abierta al pie del checklist: null | 'revisar' | 'firmar'. */
    public ?string $accion = null;

    public string $comentario = '';

    public ?string $mensaje = null;

    /** Panel lateral del checklist abierto. */
    public bool $panelAbierto = false;

    /**
     * Códigos vistos desde que se abrió el panel: los que ya no aparecen se
     * muestran tachados como "listo", para que se vea el avance.
     *
     * @var list<string>
     */
    public array $vistos = [];

    public function mount(string $tipo, int $modeloId): void
    {
        $this->tipo = $tipo;
        $this->modeloId = $modeloId;
    }

    protected function getListeners(): array
    {
        return ["{$this->tipo}-actualizado" => '$refresh'];
    }

    public function abrirPanel(): void
    {
        $this->panelAbierto = true;
        $this->vistos = [];
        $this->mensaje = null;
        // Corre el contenido para que el panel no tape la ficha (pantallas anchas).
        $this->js("document.getElementById('main-content-container')?.classList.add('lg:pr-[24rem]')");
    }

    public function cerrarPanel(): void
    {
        $this->panelAbierto = false;
        $this->cancelar();
        $this->js("document.getElementById('main-content-container')?.classList.remove('lg:pr-[24rem]')");
    }

    /**
     * Botón de un ítem: lleva la ficha al bloque y le pide que se abra (cada
     * bloque escucha `revision-arreglar` y decide si es el suyo y si el usuario
     * puede). El panel queda abierto: cuando el bloque guarde, el ítem cambia.
     * Test: arreglar_le_pide_al_bloque_que_se_abra_y_el_panel_sigue_abierto.
     */
    public function arreglar(string $codigo): void
    {
        $bloque = $this->pasoDe($codigo)[0];

        $this->dispatch('revision-arreglar', bloque: $bloque, codigo: $codigo);
        $this->js("document.getElementById('{$bloque}')?.scrollIntoView({behavior: 'smooth', block: 'start'})");
    }

    /** Una tarea del plan sin fecha o vencida: abre su modal editando (D-092). */
    public function abrirTarea(int $id): void
    {
        $this->dispatch('ver-tarea', id: $id, foco: 'editar');
    }

    /** @return array{0: string, 1: string, 2: string, 3: string} */
    private function pasoDe(string $codigo): array
    {
        return self::PASOS[$this->tipo][$codigo] ?? self::PASOS_COMUNES[$codigo] ?? ['ficha', 'Ver ficha', '', $codigo];
    }

    public function abrir(string $accion): void
    {
        $this->resetErrorBag();
        $this->accion = in_array($accion, ['revisar', 'firmar']) ? $accion : null;
        $this->comentario = '';
    }

    public function cancelar(): void
    {
        $this->resetErrorBag();
        $this->accion = null;
    }

    /**
     * Marca revisado ante la gerencia del elemento (RevisionInicialPolicy::revisar).
     * Tests: desde_la_ficha_el_coordinador_marca_revisado, quien_no_firma_recibe_403_desde_la_ficha.
     */
    public function marcarRevisado(): void
    {
        [$elemento, $gerencia] = $this->resolver();
        $this->authorize('revisar', [RevisionInicial::class, $elemento, $gerencia]);

        RevisionInicial::registrarRevisado($elemento, $gerencia, Auth::user(), $this->comentario);

        $this->cerrar('Quedó revisado.');
    }

    /**
     * Firma del gerente (RevisionInicialPolicy::firmar). Con cambios en borrador
     * que puede validar, los valida y firma todo junto
     * (RevisionInicial::validarYFirmar()); si no, firma a secas. Las
     * inconsistencias se recalculan acá, no se confía en las que mostró la card.
     * Tests: desde_la_ficha_el_gerente_firma, desde_la_ficha_el_gerente_valida_y_firma,
     * desde_la_ficha_no_se_firma_con_errores, quien_no_firma_recibe_403_desde_la_ficha.
     */
    public function firmar(): void
    {
        [$elemento, $gerencia] = $this->resolver();
        $this->authorize('firmar', [RevisionInicial::class, $elemento, $gerencia]);

        $validados = RevisionInicial::validarYFirmar($elemento, $gerencia, Auth::user(), $this->comentario);

        if ($validados > 0) {
            $this->dispatch("{$this->tipo}-actualizado");
        }

        $this->cerrar($validados > 0 ? "{$validados} cambio(s) enviado(s) a comité y revisión completa." : 'Revisión completa.');

        // Completa, el checklist desaparece: se devuelve el espacio a la ficha.
        $this->panelAbierto = false;
        $this->js("document.getElementById('main-content-container')?.classList.remove('lg:pr-[24rem]')");
    }

    private function cerrar(string $mensaje): void
    {
        $this->accion = null;
        $this->comentario = '';
        $this->mensaje = $mensaje;
    }

    /** @return array{0: Model, 1: Area} */
    private function resolver(): array
    {
        $this->resetErrorBag();
        $this->mensaje = null;
        $elemento = $this->cargar();
        abort_unless($elemento, 404);
        $gerencia = RevisionInicial::gerenciasDe($elemento)->first();
        abort_unless($gerencia, 403);

        return [$elemento, $gerencia];
    }

    /**
     * El elemento con los conteos del detector, o null si la revisión está apagada,
     * no es de la carga inicial (D-102) o está borrado.
     * Test: un_elemento_creado_en_el_sistema_no_muestra_la_revision_inicial.
     */
    private function cargar(): ?Model
    {
        if (! config('gestionriesgos.revision_inicial.activa')) {
            return null;
        }

        return DetectorInconsistencias::consulta(Index::TIPOS[$this->tipo]['modelo'])
            ->with(['area', 'user', 'revisionesIniciales.revisadoPor', 'revisionesIniciales.firmadoPor'])
            ->where('carga_inicial', true)
            ->where('estado_id', '!=', Estado::borrado()?->id)
            ->find($this->modeloId);
    }

    public function render()
    {
        $elemento = $this->cargar();

        if (! $elemento) {
            return view('livewire.gestionriesgos.revision-inicial.pendientes-ficha', ['visible' => false]);
        }

        $gerencia = RevisionInicial::gerenciasDe($elemento)->first();
        $revision = $gerencia ? $elemento->revisionesIniciales->firstWhere('gerencia_id', $gerencia->id) : null;

        if ($revision?->firmado_en) {
            return view('livewire.gestionriesgos.revision-inicial.pendientes-ficha', ['visible' => true, 'firma' => $revision]);
        }

        $detector = new DetectorInconsistencias;
        $detectorPrevio = new DetectorInconsistencias(contarBorradores: true);
        $hallazgos = collect($detector->detectar($elemento));

        // Lo que ya se propuso y espera en borrador: con la vista previa de "Validar y
        // firmar" sale en curso. En la revisión todavía no cuenta (D-024), pero el
        // checklist lo muestra como propuesto para que no parezca que no pasó nada.
        $previa = collect($detectorPrevio->detectar($elemento))
            ->where('severidad', DetectorInconsistencias::EN_CURSO)->pluck('codigo');

        // Con la eliminación propuesta los temas no se arreglaron: dejan de importar
        // porque el elemento se va. El checklist lo dice así, no como resueltos.
        $eliminacion = match (true) {
            $detector->tieneEliminacionPropuesta($elemento) => 'enviada',
            $detectorPrevio->tieneEliminacionPropuesta($elemento) => 'borrador',
            default => null,
        };

        $items = $hallazgos->map(fn ($h) => [
            ...$h,
            'estado' => match (true) {
                $eliminacion !== null => 'eliminacion',
                $h['severidad'] !== DetectorInconsistencias::EN_CURSO && $previa->contains($h['codigo']) => 'borrador',
                default => $h['severidad'],
            },
            'paso' => $this->pasoDe($h['codigo']),
        ]);

        // Lo que se vio con el panel abierto y ya no aparece: resuelto.
        if ($this->panelAbierto && $eliminacion === null) {
            $this->vistos = array_values(array_unique([...$this->vistos, ...$hallazgos->pluck('codigo')]));
            foreach (array_diff($this->vistos, $hallazgos->pluck('codigo')->all()) as $codigo) {
                $items->push(['codigo' => $codigo, 'severidad' => null, 'mensaje' => null, 'estado' => 'listo', 'paso' => $this->pasoDe($codigo)]);
            }
        }
        $items = $items->sortBy(fn ($i) => self::ORDEN_ESTADOS[$i['estado']])->values();

        $abiertos = $items->whereIn('estado', [DetectorInconsistencias::ERROR, DetectorInconsistencias::ADVERTENCIA]);

        // Marca de cada bloque con algo abierto: error si alguno lo es, si no advertencia.
        $marcas = $abiertos->groupBy(fn ($i) => $i['paso'][0])
            ->map(fn ($is) => $is->contains('estado', DetectorInconsistencias::ERROR) ? 'error' : 'advertencia');

        $user = Auth::user();
        $puedeFirmar = $gerencia && $user->can('firmar', [RevisionInicial::class, $elemento, $gerencia]);

        return view('livewire.gestionriesgos.revision-inicial.pendientes-ficha', [
            'visible' => true,
            'firma' => null,
            'revision' => $revision,
            'items' => $items,
            'eliminacion' => $eliminacion,
            // Por estado del checklist: lo propuesto en borrador no bloquea el botón, porque
            // "Enviar a comité y completar" lo valida primero (y firmar() vuelve a chequear).
            'errores' => $items->where('estado', DetectorInconsistencias::ERROR)->count(),
            'advertencias' => $items->where('estado', DetectorInconsistencias::ADVERTENCIA)->count(),
            'pendientes' => $abiertos->count(),
            'marcas' => $marcas,
            'faltaRecalcular' => $items->contains(fn ($i) => $i['codigo'] === 'sin_evaluacion' && $i['estado'] === DetectorInconsistencias::ERROR),
            'puedeRecalcular' => $elemento instanceof Riesgo
                && $user->can('proponer', $elemento)
                && $elemento->motivoBloqueoRecalculo($user) === null,
            'puedeArreglar' => $user->can('proponer', $elemento),
            'puedeRevisar' => $gerencia && ! $revision?->revisado_en && $user->can('revisar', [RevisionInicial::class, $elemento, $gerencia]),
            'puedeFirmar' => $puedeFirmar,
            // Sólo si queda algo abierto: con la eliminación ya propuesta, todo está en curso.
            'puedeProponerEliminacion' => $eliminacion === null && $hallazgos->contains(fn ($h) => $h['severidad'] !== DetectorInconsistencias::EN_CURSO)
                && $user->can($elemento instanceof Riesgo ? 'delete' : 'proponerEliminacion', $elemento),
            'cambiosAValidar' => $puedeFirmar ? RevisionInicial::cambiosAValidar($elemento, $user)->count() : 0,
            'elemento' => $elemento,
            // Plan: las tareas que nombran tareas_sin_fecha y tareas_vencidas, para abrirlas desde el ítem.
            'tareasDelPaso' => $elemento instanceof PlanAccion ? [
                'tareas_sin_fecha' => $elemento->tareas->filter(fn ($t) => ! $t->fecha)->values(),
                'tareas_vencidas' => $elemento->tareas->filter(fn ($t) => $t->fecha && $t->fecha->isPast() && ! $t->fecha->isToday() && $t->porcentaje_avance < 100)->values(),
            ] : [],
        ]);
    }
}
