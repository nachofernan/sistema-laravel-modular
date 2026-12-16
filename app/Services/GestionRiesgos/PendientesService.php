<?php

namespace App\Services\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Arma lo que hay pendiente de decidir: lo que el usuario tiene que validar
 * (entidades/Actualizaciones en borrador de su área) o aprobar (en validado, sin
 * restricción de área). Las condiciones espejan literalmente las de
 * RiesgoPolicy/ActualizacionPolicy (y análogas) en vez de reinventarlas, para no
 * desincronizarse de quién puede hacer qué.
 *
 * Lo usan la pantalla Pendientes (PendienteController) y el orden del día de la
 * próxima reunión de comité (ReunionComiteController, D-070), que es la cola de
 * aprobar vista en solo lectura.
 */
class PendientesService
{
    /** @var array<string, array{modelo: class-string, label: string, singular: string, prefijo: string}> */
    public const TIPOS = [
        'riesgo' => ['modelo' => Riesgo::class,     'label' => 'Riesgos',         'singular' => 'Riesgo',         'prefijo' => 'gestionriesgos.riesgos'],
        'control' => ['modelo' => Control::class,    'label' => 'Controles',       'singular' => 'Control',        'prefijo' => 'gestionriesgos.controles'],
        'objetivo' => ['modelo' => Objetivo::class,   'label' => 'Objetivos',       'singular' => 'Objetivo',       'prefijo' => 'gestionriesgos.objetivos'],
        'plan' => ['modelo' => PlanAccion::class, 'label' => 'Planes de Acción', 'singular' => 'Plan de acción', 'prefijo' => 'gestionriesgos.planes'],
        'tarea' => ['modelo' => Tarea::class,      'label' => 'Tareas',          'singular' => 'Tarea',          'prefijo' => 'gestionriesgos.tareas'],
    ];

    /** @var array<string, true> "{morphClass}#{id}" de los elementos firmados en la revisión inicial con arreglos esperando. */
    private array $firmasConArreglos = [];

    /**
     * Pendientes del usuario según sus roles: validar como gerente, aprobar como comité.
     * Además de las filas armadas, devuelve las colecciones crudas (paraValidar,
     * paraAprobar, actualizacionesPara*), que la vista recibe igual que antes.
     *
     * @return array{tipos: array, detalles: array<string, array>, colas: array, paraValidar: array, paraAprobar: array}
     */
    public function paraUsuario(User $user): array
    {
        $datos = $this->datosPendientes($user, $user->esResponsablePrimario(), $user->esComite());
        $detalles = $this->detalles($user, $datos);

        return $datos + [
            'tipos' => self::TIPOS,
            'detalles' => $detalles,
            'colas' => $this->colas($detalles, $user->esResponsablePrimario(), $user->esComite()),
        ];
    }

    /**
     * Cuántas filas tendría la pantalla Pendientes del usuario, sin armarlas: lo que valida como
     * gerente más lo que aprueba como comité. Lo usa el contador del menú (ContadoresMenu).
     * Test: el_contador_de_pendientes_cuenta_lo_mismo_que_la_pantalla.
     */
    public function contar(User $user): int
    {
        $datos = $this->datosPendientes($user, $user->esResponsablePrimario(), $user->esComite());

        return collect([...$datos['paraValidar'], ...$datos['paraAprobar']])->sum(fn ($items) => $items->count())
            + $datos['actualizacionesParaValidar']->count()
            + $datos['actualizacionesParaAprobar']->count();
    }

    /**
     * Orden del día de una reunión de comité (D-070): la cola de aprobar, la misma
     * para cualquiera que la mire. En la próxima va en solo lectura (sin botones:
     * sólo `puede_ver` depende del usuario); en la reunión en curso ($conAcciones,
     * D-084) lleva los permisos de quien mira, como en Pendientes.
     * Tests: la_proxima_reunion_muestra_el_orden_del_dia_de_pendientes,
     * la_reunion_en_curso_muestra_el_orden_del_dia_con_acciones.
     *
     * @return array{tipos: array, detalles: array<string, array>, colas: array<'alta'|'cambio'|'baja', list<string>>}
     */
    public function ordenDelDia(User $user, bool $conAcciones = false): array
    {
        $datos = $this->datosPendientes($user, false, true);
        $detalles = $conAcciones
            ? $this->detalles($user, $datos)
            : array_map(
                fn (array $d) => ['puede_accion' => false, 'puede_rechazar' => false] + $d,
                $this->detalles($user, $datos, conAcciones: false),
            );

        return [
            'tipos' => self::TIPOS,
            'detalles' => $detalles,
            'colas' => $this->colas($detalles, false, true)['aprobar'],
        ];
    }

    /**
     * Si una fila de Pendientes / orden del día es de la gerencia cuyos ids se pasan (D-096): una
     * propuesta cuenta para el área que la mandó (área de envío), una entidad para la suya.
     * Test: una_propuesta_de_cambio_de_area_cuenta_para_la_gerencia_que_la_envio.
     *
     * @param  list<int>  $idsGerencia
     */
    public static function deGerencia(array $detalle, array $idsGerencia): bool
    {
        return in_array($detalle['area_envio_id'] ?? $detalle['area_id'], $idsGerencia);
    }

    /**
     * Las filas de la pantalla ordenadas en colas (validar con rol de gerente,
     * aprobar con rol de comité: con doble rol no se mezclan, D-052) y, dentro de
     * cada cola, por naturaleza: alta, cambio o baja (D-059). Cada fila es la clave
     * de su payload en $detalles. Las bajas que acompañan la de un riesgo quedan
     * justo debajo de ella.
     * Test: una_propuesta_de_eliminacion_aparece_como_baja_y_no_como_cambio.
     *
     * @return array<'validar'|'aprobar', array<'alta'|'cambio'|'baja', list<string>>>
     */
    private function colas(array $detalles, bool $validar, bool $aprobar): array
    {
        $colas = [];
        if ($validar) {
            $colas['validar'] = ['alta' => [], 'cambio' => [], 'baja' => []];
        }
        if ($aprobar) {
            $colas['aprobar'] = ['alta' => [], 'cambio' => [], 'baja' => []];
        }

        foreach ($detalles as $clave => $detalle) {
            $colas[$detalle['accion']][$detalle['naturaleza']][] = $clave;
        }

        foreach ($colas as $accion => $porNaturaleza) {
            $colas[$accion]['baja'] = collect($porNaturaleza['baja'])
                ->groupBy(fn ($clave) => $detalles[$clave]['grupo'], preserveKeys: false)
                ->map(fn ($claves) => $claves->sortBy(fn ($clave) => $detalles[$clave]['junto_con'] ? 1 : 0))
                ->flatten()->values()->all();
        }

        return $colas;
    }

    private function datosPendientes(User $user, bool $validar, bool $aprobar): array
    {
        // null = sin restricción de área (GestionRiesgos/Admin). Lo que aprueba el comité
        // no se acota a su área: con doble rol (D-052) valida en su subárbol y
        // aprueba en todas.
        $areaIds = $validar && ! $user->esAdminGestionRiesgos() ? $user->idsSubarbolPropio() : null;

        $paraValidar = [];
        $paraAprobar = [];

        foreach (self::TIPOS as $tipo => $cfg) {
            if ($validar) {
                $paraValidar[$tipo] = $this->buscar($cfg['modelo'], 'borrador', $areaIds);
            }
            if ($aprobar) {
                $paraAprobar[$tipo] = $this->buscar($cfg['modelo'], 'validado', null);
            }
        }

        $morphClases = array_column(self::TIPOS, 'modelo');

        return [
            'paraValidar' => $paraValidar,
            'paraAprobar' => $paraAprobar,
            'actualizacionesParaValidar' => $validar ? $this->buscarActualizaciones('borrador', $morphClases, $areaIds) : collect(),
            'actualizacionesParaAprobar' => $aprobar ? $this->buscarActualizaciones('validado', $morphClases, null) : collect(),
        ];
    }

    private function buscar(string $modelo, string $estadoNombre, ?array $areaIds)
    {
        // Un borrador interno es gestión propia del área, no un pendiente (D-044).
        $query = $modelo::whereHas('estado', fn ($q) => $q->where('nombre', $estadoNombre))
            ->where('interno', false)
            ->with(['area', 'user', 'estado']);

        if ($areaIds !== null) {
            $query->whereIn('area_id', $areaIds);
        }

        return $query->latest('created_at')->get();
    }

    private function buscarActualizaciones(string $estadoNombre, array $morphClases, ?array $areaIds)
    {
        // Sólo propuestas; un cambio a otra gerencia le aparece al destino (D-068).
        // Tests: los_registros_de_historial_no_aparecen_como_cambios_propuestos_ni_antes_ni_despues_de_validar,
        // el_cambio_a_otra_gerencia_aparece_en_pendientes_del_destino.
        return Actualizacion::propuestasEn($estadoNombre, $morphClases, $areaIds);
    }

    /**
     * Payload de cada fila, indexado por "{tipo}-{id}" (entidades) o
     * "actualizacion-{id}" (propuestas). La vista de Pendientes lo embebe con @js
     * y el modal (Alpine) lo pinta sin volver al servidor. Los permisos
     * (puede_ver, puede_accion, puede_rechazar) se resuelven acá contra las
     * policies; los botones del modal sólo disparan los mismos flujos de la fila,
     * que vuelven a autorizar al mutar. Sin $conAcciones (orden del día) no se
     * resuelven los de acción.
     * Test: el_modal_de_una_propuesta_trae_el_diff_legible_y_los_permisos.
     */
    private function detalles(User $user, array $datos, bool $conAcciones = true): array
    {
        $detalles = [];
        $this->firmasConArreglos = $this->firmasConArreglos();

        foreach (['validar' => $datos['paraValidar'], 'aprobar' => $datos['paraAprobar']] as $accion => $porTipo) {
            foreach ($porTipo as $tipo => $items) {
                $items->loadMissing(match ($tipo) {
                    'riesgo' => ['controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'],
                    'plan' => ['tareas.estado'],
                    'tarea' => ['planesAccion'],
                    default => [],
                });

                foreach ($items as $item) {
                    $detalles["{$tipo}-{$item->id}"] = $this->detalleEntidad($user, $tipo, $item, $accion, $conAcciones);
                }
            }
        }

        foreach (['validar' => $datos['actualizacionesParaValidar'], 'aprobar' => $datos['actualizacionesParaAprobar']] as $accion => $actualizaciones) {
            foreach ($actualizaciones as $actualizacion) {
                $detalles["actualizacion-{$actualizacion->id}"] = $this->detallePropuesta($user, $actualizacion, $accion, $conAcciones);
            }
        }

        return $detalles;
    }

    /**
     * Elementos firmados en la revisión inicial apoyándose en propuestas que
     * todavía esperan (arreglos_pendientes, D-058): lo que el comité decide sobre
     * ellos cierra o reabre esa firma. Una sola query para toda la pantalla.
     */
    private function firmasConArreglos(): array
    {
        if (! config('gestionriesgos.revision_inicial.activa')) {
            return [];
        }

        return RevisionInicial::whereNotNull('firmado_en')->whereNotNull('arreglos_pendientes')
            ->get(['revisable_type', 'revisable_id'])
            ->mapWithKeys(fn (RevisionInicial $r) => ["{$r->revisable_type}#{$r->revisable_id}" => true])
            ->all();
    }

    private function deRevisionInicial(?Model $elemento): bool
    {
        return $elemento !== null && isset($this->firmasConArreglos[$elemento->getMorphClass().'#'.$elemento->id]);
    }

    private function detalleEntidad(User $user, string $tipo, $item, string $accion, bool $conAcciones): array
    {
        $cfg = self::TIPOS[$tipo];

        return [
            'modo' => 'entidad',
            'naturaleza' => 'alta',
            'grupo' => "{$tipo}-{$item->id}",
            'junto_con' => null,
            'revision_inicial' => $this->deRevisionInicial($item),
            'clave' => "{$tipo}-{$item->id}",
            'tipo' => $tipo,
            'id' => $item->id,
            'tipo_label' => $cfg['singular'],
            'nombre' => $item->nombre,
            'peis' => $tipo === 'objetivo' && $item->es_peis,
            'descripcion' => $item->descripcion,
            'area_id' => $item->area_id,
            'area' => $item->area?->nombre ?? 'Sin área',
            // El responsable del riesgo es el gerente de su gerencia (D-077), no quien lo registró.
            'propietario' => $item instanceof Riesgo ? $item->responsable()?->realname : $item->user?->realname,
            'estado_nombre' => Estado::etiquetaDe($item->estado?->nombre),
            'estado_color' => $item->estado?->color ?? 'gray',
            'datos' => $this->datosEntidad($tipo, $item),
            'url' => route($cfg['prefijo'].'.show', $item),
            'url_rechazar' => route($cfg['prefijo'].'.rechazar', $item),
            'puede_ver' => $user->can('view', $item),
            'accion' => $accion,
        ] + ($conAcciones ? [
            'puede_accion' => $user->can($accion, $item),
            'puede_rechazar' => $user->can('rechazar', $item),
        ] : []);
    }

    /**
     * Filas [etiqueta, valor, color?] con lo que hace falta para decidir según el
     * tipo. Los valores del riesgo salen de sus accessors (valor_total /
     * valor_gestionado: inherente → gestionado, D-089), nunca recalculados acá.
     */
    private function datosEntidad(string $tipo, $item): array
    {
        $color = fn (array $clasificacion) => ['verde' => 'green', 'amarillo' => 'amber', 'rojo' => 'red'][$clasificacion['color']] ?? null;

        return match ($tipo) {
            'riesgo' => [
                ['etiqueta' => 'Impacto', 'valor' => $item->impacto],
                ['etiqueta' => 'Probabilidad', 'valor' => $item->probabilidad],
                ['etiqueta' => 'Valor inherente', 'valor' => $item->valor_total.' · '.$item->clasificacion_total['etiqueta'], 'color' => $color($item->clasificacion_total)],
                ['etiqueta' => 'Valor gestionado', 'valor' => $item->valor_gestionado.' · '.$item->clasificacion_gestionado['etiqueta'], 'color' => $color($item->clasificacion_gestionado)],
                ['etiqueta' => 'Respuesta', 'valor' => $item->respuesta?->label() ?? '—'],
                ['etiqueta' => 'Controles', 'valor' => $item->controles->count()],
                ['etiqueta' => 'Planes de acción', 'valor' => $item->planesAccion->count()],
            ],
            'control' => [
                ['etiqueta' => 'Valor del control', 'valor' => $item->evaluacion === null
                    ? $item->mitigacion_default.' · sin cuestionario'
                    : $item->puntaje.' · '.$item->clasificacion()['etiqueta'].($item->mitigacion_default < $item->puntaje ? ' (mitiga 0)' : ''), 'color' => $color($item->clasificacion())],
            ],
            'objetivo' => [
                ['etiqueta' => 'PEIS', 'valor' => $item->es_peis ? 'Sí' : 'No'],
                ['etiqueta' => 'Fecha objetivo', 'valor' => $item->fecha_objetivo?->format('d/m/Y') ?? '—'],
            ],
            'plan' => [
                ['etiqueta' => 'Avance', 'valor' => $item->avance !== null ? $item->avance.'%' : 'Sin tareas aprobadas'],
            ],
            'tarea' => [
                ['etiqueta' => 'Fecha límite', 'valor' => $item->fecha?->format('d/m/Y') ?? '—'],
                ['etiqueta' => 'Plan de acción', 'valor' => $item->planesAccion->pluck('nombre')->join(', ') ?: '—'],
            ],
        };
    }

    private function detallePropuesta(User $user, Actualizacion $actualizacion, string $accion, bool $conAcciones): array
    {
        $entidad = $actualizacion->actualizable;
        $tipo = $entidad ? collect(self::TIPOS)->search(fn ($cfg) => $entidad instanceof $cfg['modelo']) : null;
        $tipo = $tipo ?: null;
        $esBaja = $actualizacion->esEliminacion();
        $juntoConId = $actualizacion->data['junto_con_riesgo_id'] ?? null;

        return [
            'modo' => 'propuesta',
            'naturaleza' => $esBaja ? 'baja' : 'cambio',
            // Las bajas de los controles y planes que se proponen junto con la de
            // un riesgo se muestran agrupadas bajo la de ese riesgo.
            'grupo' => match (true) {
                $juntoConId !== null => "riesgo-{$juntoConId}",
                $tipo !== null && $entidad !== null => "{$tipo}-{$entidad->id}",
                default => "actualizacion-{$actualizacion->id}",
            },
            'junto_con' => $juntoConId ? (Riesgo::withTrashed()->find($juntoConId)?->nombre ?? 'un riesgo') : null,
            'revision_inicial' => $this->deRevisionInicial($entidad),
            'lineas' => $actualizacion->lineasDeCambio(),
            'clave' => "actualizacion-{$actualizacion->id}",
            'id' => $actualizacion->id,
            'tipo' => $tipo,
            'tipo_label' => $tipo ? self::TIPOS[$tipo]['singular'] : 'Elemento',
            'nombre' => $entidad?->nombre ?? '(elemento eliminado)',
            'area_id' => $entidad?->area_id,
            // La gerencia que la mandó al comité: la de destino si la lleva a otra (D-068, D-096).
            'area_envio_id' => $actualizacion->areaQueValida(),
            'area' => $entidad?->area?->nombre ?? 'Sin área',
            'propietario' => $actualizacion->user?->realname,
            'fecha' => $actualizacion->created_at?->diffForHumans(),
            'fecha_completa' => $actualizacion->created_at?->format('d/m/Y H:i'),
            'situacion' => $actualizacion->estado?->nombre === 'validado' ? 'Espera al comité' : 'Espera envío a comité',
            'mensaje' => $actualizacion->mensaje,
            'diff' => $actualizacion->diffLegible(),
            'url' => $tipo ? route(self::TIPOS[$tipo]['prefijo'].'.show', $entidad) : null,
            'puede_ver' => $entidad !== null && $user->can('view', $entidad),
            'accion' => $accion,
        ] + ($conAcciones ? [
            'puede_accion' => $user->can($accion, $actualizacion),
            'puede_rechazar' => $user->can('rechazar', $actualizacion),
        ] : []);
    }
}
