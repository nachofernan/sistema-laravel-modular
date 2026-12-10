<?php

namespace App\Livewire\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use App\Services\GestionRiesgos\Reportes\FiltrosReporte;
use App\Services\GestionRiesgos\Reportes\ReporteEvolucion;
use App\Services\GestionRiesgos\Reportes\ReportePlanes;
use App\Services\GestionRiesgos\Reportes\ReportePorGerencia;
use App\Services\GestionRiesgos\Reportes\ReportePorTipo;
use App\Services\GestionRiesgos\Reportes\ReporteTablero;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Panel de Riesgos: hub de situación y reportes (D-033), en pestañas internas.
 * "Resumen" muestra los KPIs, los accesos a Pendientes y Vencimientos y la matriz
 * de calor; "Tablero" es el visualizador con gráficos (D-087, ReporteTablero); las otras cuatro son los reportes de app/Services/GestionRiesgos/Reportes,
 * que también se descargan en Excel (ReporteController) con los mismos filtros.
 * Es de sólo lectura: la autorización es el recorte de visibilidad.
 *
 * El alcance lo elige el usuario (D-086, FiltrosReporte::idsAreas): su área, su
 * gerencia (por defecto) o toda la empresa, opcionalmente acotada a una gerencia;
 * el comité arranca en toda la empresa. Nunca se muestran borradores ni
 * borrados. Pendientes y Vencimientos del Resumen no siguen el alcance: son lo
 * que le toca hacer al usuario. El toggle "solo aprobados" (por defecto encendido) acota a lo
 * aprobado; apagado suma también lo validado.
 */
class PanelRiesgos extends Component
{
    public const PESTANAS = [
        'resumen' => 'Resumen',
        'tablero' => 'Tablero',
        'gerencia' => 'Por gerencia',
        'tipo' => 'Por tipo',
        'evolucion' => 'Evolución',
        'planes' => 'Planes y tareas',
    ];

    /** Días de anticipación con los que una tarea se considera "por vencer". */
    private const DIAS_POR_VENCER = 30;

    #[Url]
    public string $pestana = 'resumen';

    public bool $soloAprobados = true;

    /**
     * Filtros por tipo (id de TipoRiesgo) y respuesta (valor del enum). String
     * sin tipar a propósito: el <select> de "Todos" manda "" y un property tipado
     * revienta el hydrate de Livewire con esa cadena vacía. "" = sin filtro.
     */
    public string $filtroTipo = '';

    public string $filtroRespuesta = '';

    /** Rango de la pestaña Evolución, como Y-m-d (lo que manda el input date). */
    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    /** Clave de FiltrosReporte::ALCANCES; arranca en el de defecto del usuario. */
    #[Url]
    public string $alcance = '';

    /** area_id de una gerencia, sólo con alcance "empresa". "" = toda la empresa. */
    #[Url]
    public string $gerencia = '';

    public function mount(): void
    {
        if (! array_key_exists($this->pestana, self::PESTANAS)) {
            $this->pestana = 'resumen';
        }
        // Normaliza lo que venga por URL: alcance desconocido o gerencia inválida caen al defecto.
        $validos = FiltrosReporte::desdeArray(['alcance' => $this->alcance, 'gerencia' => $this->gerencia]);
        $this->alcance = $validos->alcancePara(auth()->user());
        $this->gerencia = $validos->gerenciaId && $this->alcance === 'empresa' ? (string) $validos->gerenciaId : '';
        $filtros = new FiltrosReporte;
        $this->desde = $this->desde ?: $filtros->desde->toDateString();
        $this->hasta = $this->hasta ?: $filtros->hasta->toDateString();
    }

    /** Cambiar de alcance suelta la gerencia elegida (sólo tiene sentido en "empresa"). */
    public function updatedAlcance(): void
    {
        $this->gerencia = '';
    }

    /** Elegir una gerencia (select o clic en un gráfico) es mirar la empresa acotada a ella. */
    public function updatedGerencia(): void
    {
        if ($this->gerencia !== '') {
            $this->alcance = 'empresa';
        }
    }

    public function limpiarFiltros(): void
    {
        $this->filtroTipo = '';
        $this->filtroRespuesta = '';
    }

    /** Filtros actuales, en la forma que consumen los reportes y la descarga. */
    public function filtros(): FiltrosReporte
    {
        return FiltrosReporte::desdeArray([
            'soloAprobados' => $this->soloAprobados,
            'tipo' => $this->filtroTipo,
            'respuesta' => $this->filtroRespuesta,
            'desde' => $this->desde,
            'hasta' => $this->hasta,
            'alcance' => $this->alcance,
            'gerencia' => $this->alcance === 'empresa' ? $this->gerencia : '',
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        $filtros = $this->filtros();

        $datos = match ($this->pestana) {
            'gerencia' => ['reporte' => (new ReportePorGerencia($user, $filtros))->datos()],
            'tipo' => ['reporte' => (new ReportePorTipo($user, $filtros))->datos()],
            'evolucion' => ['reporte' => (new ReporteEvolucion($user, $filtros))->datos()],
            'planes' => ['reporte' => (new ReportePlanes($user, $filtros))->datos()],
            'tablero' => $this->datosTablero($user, $filtros),
            default => $this->datosResumen($user, $filtros),
        };

        return view('livewire.gestionriesgos.panel-riesgos', $datos + [
            'pestanas' => self::PESTANAS,
            // Resumen y Tablero no tienen Excel propio: cada corte ya lo tiene en su pestaña.
            'urlExcel' => in_array($this->pestana, ['resumen', 'tablero'])
                ? null
                : route('gestionriesgos.panel.reporte', ['reporte' => $this->pestana] + $filtros->aArray()),
            'tipos' => TipoRiesgo::orderBy('nombre')->get(),
            'respuestas' => RespuestaRiesgo::cases(),
            'alcances' => FiltrosReporte::ALCANCES,
            'gerencias' => Area::whereIn('id', Gerencia::pluck('area_id'))->whereNotNull('area_id')->orderBy('nombre')->pluck('nombre', 'id'),
            'descripcionAlcance' => $this->descripcionAlcance($user, $filtros),
        ]);
    }

    /**
     * KPIs (los totales del reporte por gerencia: misma fuente que el resto), la
     * matriz de calor y los accesos a Pendientes y Vencimientos.
     */
    private function datosResumen(User $user, FiltrosReporte $filtros): array
    {
        $riesgos = $this->riesgosDelPanel($user, $filtros);

        return [
            'total' => $riesgos->count(),
            'kpis' => (new ReportePorGerencia($user, $filtros))->datos()['totales'],
            'celdas' => $this->celdasMatriz($riesgos),
            'celdasResidual' => $this->celdasMatrizResidual($riesgos),
            'pendientes' => $this->resumenPendientes($user),
            'vencimientos' => $this->resumenVencimientos($user),
        ];
    }

    /** Los gráficos del Tablero más la misma matriz de calor del Resumen. */
    private function datosTablero(User $user, FiltrosReporte $filtros): array
    {
        $riesgos = $this->riesgosDelPanel($user, $filtros);

        return [
            'tablero' => (new ReporteTablero($user, $filtros))->datos(),
            'celdas' => $this->celdasMatriz($riesgos),
            'celdasResidual' => $this->celdasMatrizResidual($riesgos),
        ];
    }

    /** Qué se está mirando, en palabras: "Gerencia de Administración", "Toda la empresa"... */
    private function descripcionAlcance(User $user, FiltrosReporte $filtros): string
    {
        return match ($filtros->alcancePara($user)) {
            'area' => $user->areaGestionRiesgos?->nombre ?? 'Sin área asignada',
            'gerencia' => $user->areaGerencia()?->nombre ?? 'Sin gerencia asignada',
            default => $filtros->gerenciaId ? (Area::find($filtros->gerenciaId)?->nombre ?? 'Toda la empresa') : 'Toda la empresa',
        };
    }

    /**
     * Los riesgos que entran a la matriz según el alcance, con lo que necesita el
     * accessor valor_residual eager-loaded.
     */
    private function riesgosDelPanel(User $user, FiltrosReporte $filtros)
    {
        $estados = $this->soloAprobados ? ['aprobado'] : ['aprobado', 'validado'];
        $ids = $filtros->idsAreas($user);

        return Riesgo::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('area_id', $ids))
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', $estados))
            ->when($this->filtroTipo !== '', fn ($q) => $q->where('tipo_riesgo_id', (int) $this->filtroTipo))
            ->when($this->filtroRespuesta !== '', fn ($q) => $q->where('respuesta', $this->filtroRespuesta))
            ->with(['estado', 'tipoRiesgo', 'controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])
            ->get();
    }

    /**
     * Conteo de riesgos por celda de la matriz, indexado "impacto-probabilidad".
     * La posición es siempre el riesgo inherente (impacto/probabilidad crudos).
     */
    private function celdasMatriz($riesgos): array
    {
        return $riesgos
            ->groupBy(fn ($r) => $r->impacto.'-'.$r->probabilidad)
            ->map->count()
            ->all();
    }

    /**
     * Conteo de riesgos por celda, ubicados según un reparto proporcional de la
     * mitigación entre impacto y probabilidad. Sólo una simulación visual: ver
     * repartoProporcional().
     */
    private function celdasMatrizResidual($riesgos): array
    {
        return $riesgos
            ->groupBy(function ($r) {
                [$impacto, $probabilidad] = $this->repartoProporcional($r);

                return $impacto.'-'.$probabilidad;
            })
            ->map->count()
            ->all();
    }

    /**
     * Reparte la mitigación total (valor_total - valor_residual) proporcionalmente
     * entre impacto y probabilidad, para ubicar el riesgo "después de mitigar" en
     * la misma grilla que el inherente. Si el redondeo no suma exacto el
     * valor_residual, el ajuste se absorbe en el eje de mayor peso. Puramente
     * visual: el cálculo de negocio sigue siendo Riesgo::getValorResidualAttribute.
     */
    private function repartoProporcional(Riesgo $r): array
    {
        $total = $r->valor_total;

        if ($total === 0) {
            return [0, 0];
        }

        $residual = $r->valor_residual;
        $impacto = (int) round($r->impacto * $residual / $total);
        $probabilidad = (int) round($r->probabilidad * $residual / $total);

        $ajuste = $residual - ($impacto + $probabilidad);
        if ($ajuste !== 0) {
            if ($r->impacto >= $r->probabilidad) {
                $impacto += $ajuste;
            } else {
                $probabilidad += $ajuste;
            }
        }

        return [max(0, $impacto), max(0, $probabilidad)];
    }

    /**
     * Cuántas entidades y actualizaciones tiene el usuario para validar (gerente,
     * sobre borradores de su cascada) o aprobar (comité, sobre validados). Espeja
     * las condiciones de PendienteController. Empleado no lo ve.
     */
    private function resumenPendientes(User $user): array
    {
        if (! ($user->esResponsablePrimario() || $user->esComite())) {
            return ['mostrar' => false];
        }

        $modelos = [Riesgo::class, Control::class, Objetivo::class, PlanAccion::class, Tarea::class];
        $contar = function (string $estado, ?array $areaIds) use ($modelos): int {
            $entidades = 0;
            foreach ($modelos as $modelo) {
                // Los borradores internos no son pendientes (D-044), ver PendienteController::buscar().
                $query = $modelo::whereHas('estado', fn ($q) => $q->where('nombre', $estado))->where('interno', false);
                if ($areaIds !== null) {
                    $query->whereIn('area_id', $areaIds);
                }
                $entidades += $query->count();
            }

            // Las mismas propuestas que lista Pendientes (D-068: a otra gerencia, las del destino).
            return $entidades + Actualizacion::propuestasEn($estado, $modelos, $areaIds)->count();
        };

        // Con doble rol (D-052) suma lo que valida como gerente y lo que aprueba como comité.
        $areaIds = $user->veTodasLasAreas() ? null : $user->idsSubarbolPropio();
        $total = ($user->esResponsablePrimario() ? $contar('borrador', $areaIds) : 0)
            + ($user->esComite() ? $contar('validado', null) : 0);

        return [
            'mostrar' => true,
            'accion' => match (true) {
                $user->esComite() && $user->esResponsablePrimario() => 'enviar a comité o aprobar',
                $user->esComite() => 'aprobar',
                default => 'enviar a comité',
            },
            'total' => $total,
        ];
    }

    /**
     * Tareas comprometidas (validado/aprobado, < 100%, con fecha) de la cascada
     * del usuario: vencidas y por vencer. Misma consulta que VencimientoController.
     */
    private function resumenVencimientos(User $user): array
    {
        $hoy = today();
        $limite = $hoy->copy()->addDays(self::DIAS_POR_VENCER);

        $fechas = Tarea::query()
            ->when(! $user->veTodasLasAreas(), fn ($q) => $q->whereIn('area_id', $user->idsAreasGestionables()))
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', ['validado', 'aprobado']))
            ->where('porcentaje_avance', '<', 100)
            ->whereNotNull('fecha')
            ->pluck('fecha');

        return [
            'vencidas' => $fechas->filter(fn ($f) => $f->lt($hoy))->count(),
            'porVencer' => $fechas->filter(fn ($f) => $f->gte($hoy) && $f->lte($limite))->count(),
        ];
    }
}
