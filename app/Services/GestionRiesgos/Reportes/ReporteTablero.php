<?php

namespace App\Services\GestionRiesgos\Reportes;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Tablero del panel (D-087): la foto completa del alcance elegido, en KPIs con
 * porcentaje y en especificaciones de gráfico listas para <x-gestionriesgos.grafico>
 * (ver resources/js/graficos.js). Sólo lectura, mismo universo que los demás
 * reportes; no tiene Excel propio (cada corte ya lo tiene en su pestaña).
 * Tests: TableroTest.
 */
class ReporteTablero extends Reporte
{
    /** Colores de criticidad: los mismos de la matriz de calor (red-500, amber-400, green-500). */
    public const COLORES = ['critico' => '#ef4444', 'moderado' => '#fbbf24', 'bajo' => '#22c55e'];

    /**
     * Opacidad (sufijo hex del color) de cada escalón cuando se muestran juntos por
     * gerencia: el inherente tenue, el gestionado pleno.
     */
    private const OPACIDAD_ESCALON = ['inherente' => '55', 'residual' => '99', 'gestionado' => ''];

    private const COLORES_CONTROL = ['deficiente' => '#ef4444', 'moderado' => '#fbbf24', 'suficiente' => '#22c55e'];

    private const COLORES_PLAN = ['sin_plan' => '#9ca3af', 'vigente' => '#6366f1', 'vencido' => '#ef4444'];

    private const PRIMARIO = '#6366f1'; // indigo-500

    /** Meses hacia adelante del gráfico de tareas por vencer. */
    private const MESES_TAREAS = 6;

    public function datos(): array
    {
        $riesgos = $this->riesgos();
        $conteos = $this->conteos($riesgos);
        $porGerencia = $riesgos->groupBy(fn ($r) => $this->gerenciaIdDe($r->area_id) ?? 0)
            ->sortBy(fn ($grupo) => $this->nombreGerencia($grupo));
        $tareas = $this->tareasComprometidas();

        return [
            'kpis' => $this->kpis($riesgos, $conteos, $tareas),
            'riesgos' => [
                'inherente' => $this->dona(self::CRITICIDADES, $conteos['inherente'], self::COLORES),
                'residual' => $this->dona(self::CRITICIDADES, $conteos['residual'], self::COLORES),
                'gestionado' => $this->dona(self::CRITICIDADES, $conteos['gestionado'], self::COLORES),
                'porEscalon' => self::porEscalon($conteos),
                'porGerencia' => $this->criticidadPorGerencia($porGerencia),
                'porTipo' => $this->barras('Riesgos', $conteos['tipos']),
                'porDimension' => $this->barras('Riesgos', $conteos['dimensiones']),
                'porRespuesta' => $this->porRespuesta($riesgos),
            ],
            'controles' => $this->controles($riesgos, $porGerencia),
            'planes' => [
                'situacion' => $this->dona(self::SITUACIONES_PLAN, $conteos['plan'], self::COLORES_PLAN),
                'avancePorGerencia' => $this->avancePorGerencia(),
                'tareasPorMes' => $this->tareasPorMes($tareas),
            ],
            'evolucion' => $this->evolucion(),
            'comite' => $this->user->can('viewAny', ReunionComite::class) ? $this->comite() : null,
        ];
    }

    /** Porcentaje entero de una parte sobre un total; 0 si no hay total. */
    private function porcentaje(int|float $parte, int|float $total): int
    {
        return $total > 0 ? (int) round($parte * 100 / $total) : 0;
    }

    private function kpis(Collection $riesgos, array $conteos, Collection $tareas): array
    {
        $total = $riesgos->count();
        $valorInherente = $riesgos->sum('valor_total');
        $valorResidual = $riesgos->sum('valor_residual');
        $valorGestionado = $riesgos->sum('valor_gestionado');

        return [
            'total' => $total,
            'criticosInherente' => $conteos['inherente']['critico'],
            'criticosResidual' => $conteos['residual']['critico'],
            'criticosGestionado' => $conteos['gestionado']['critico'],
            'pctCriticosInherente' => $this->porcentaje($conteos['inherente']['critico'], $total),
            'pctCriticosResidual' => $this->porcentaje($conteos['residual']['critico'], $total),
            'pctCriticosGestionado' => $this->porcentaje($conteos['gestionado']['critico'], $total),
            // Cuánto del valor inherente total se lleva la mitigación (D-089): toda, la de los
            // controles (inherente → residual) y la de los planes (residual → gestionado).
            // Por el piso de 1 las partes pueden no sumar exacto el total.
            'pctReduccion' => $this->porcentaje($valorInherente - $valorGestionado, $valorInherente),
            'pctReduccionControles' => $this->porcentaje($valorInherente - $valorResidual, $valorInherente),
            'pctReduccionPlanes' => $this->porcentaje($valorResidual - $valorGestionado, $valorInherente),
            'pctConControl' => $this->porcentaje($riesgos->filter(fn ($r) => $r->controles->contains(fn ($c) => $c->mitiga()))->count(), $total),
            'pctConPlan' => $this->porcentaje($total - $conteos['plan']['sin_plan'], $total),
            'pctPlanVencido' => $this->porcentaje($conteos['plan']['vencido'], $total),
            'tareasVencidas' => $tareas->filter(fn ($t) => $t->fecha->lt(today()))->count(),
        ];
    }

    /** Especificación de una dona a partir de etiquetas [clave => texto] y conteos [clave => n]. */
    private function dona(array $etiquetas, array $valores, array $colores): array
    {
        return [
            'tipo' => 'doughnut',
            'etiquetas' => array_values($etiquetas),
            'series' => [[
                'nombre' => '',
                'datos' => array_values(array_map(fn ($clave) => $valores[$clave] ?? 0, array_keys($etiquetas))),
                'colores' => array_values(array_map(fn ($clave) => $colores[$clave], array_keys($etiquetas))),
            ]],
        ];
    }

    /** Barras horizontales de una sola serie, de mayor a menor. */
    private function barras(string $nombre, array $valores, string $sufijo = ''): array
    {
        arsort($valores);

        return [
            'tipo' => 'bar',
            'horizontal' => true,
            'sufijo' => $sufijo,
            'etiquetas' => array_keys($valores),
            'series' => [['nombre' => $nombre, 'datos' => array_values($valores), 'color' => self::PRIMARIO]],
        ];
    }

    /**
     * Para que un clic en la barra de una gerencia acote el panel a ella. La raíz
     * (la gerencia "Comité de Riesgo", sin padre) es toda la empresa: no filtra.
     */
    private function clicPorGerencia(Collection $gerenciaIds): array
    {
        $raices = Area::whereIn('id', $gerenciaIds->filter())->whereNull('area_id')->pluck('id')->all();

        return [
            'propiedad' => 'gerencia',
            'valores' => $gerenciaIds->map(fn ($id) => $id && ! in_array($id, $raices) ? $id : null)->values()->all(),
        ];
    }

    /** Nombre de la gerencia de un grupo (riesgos o planes) ya agrupado por gerencia. */
    private function nombreGerencia(Collection $grupo): string
    {
        return $this->gerenciaDe($grupo->first()->area_id);
    }

    /**
     * Criticidad por gerencia en los tres escalones (D-089): por gerencia, una barra
     * apilada por escalón (inherente tenue → gestionado pleno). Clic en una gerencia =
     * acotar a ella. Test: el_tablero_muestra_la_criticidad_por_gerencia_en_los_tres_escalones.
     */
    private function criticidadPorGerencia(Collection $porGerencia): array
    {
        $accessor = ['inherente' => 'clasificacion_total', 'residual' => 'clasificacion_residual', 'gestionado' => 'clasificacion_gestionado'];
        $series = [];
        foreach (self::ESCALONES as $escalon => $nombreEscalon) {
            foreach (self::CRITICIDADES as $clave => $texto) {
                $series[] = [
                    'nombre' => $texto,
                    'grupo' => $nombreEscalon,
                    'datos' => $porGerencia->map(fn ($grupo) => $grupo->filter(fn ($r) => $clave === $r->{$accessor[$escalon]}['etiqueta'])->count())->values()->all(),
                    'color' => self::COLORES[$clave].self::OPACIDAD_ESCALON[$escalon],
                ];
            }
        }

        return [
            'tipo' => 'bar',
            'apilado' => true,
            'horizontal' => true,
            'etiquetas' => $porGerencia->map(fn ($grupo) => $this->nombreGerencia($grupo))->values()->all(),
            'series' => $series,
            'alClic' => $this->clicPorGerencia($porGerencia->keys()),
        ];
    }

    /**
     * Evolución de la criticidad por escalón (D-089): una barra apilada por escalón
     * (inherente, residual, gestionado) con cuántos riesgos quedan críticos, moderados
     * y bajos. $conteos es la salida de conteos(). La usan el Tablero y el Resumen.
     * Test: el_grafico_por_escalon_cuenta_cada_criticidad_en_los_tres_estados.
     */
    public static function porEscalon(array $conteos): array
    {
        return [
            'tipo' => 'bar',
            'apilado' => true,
            'horizontal' => true,
            'etiquetas' => array_values(self::ESCALONES),
            'series' => collect(self::CRITICIDADES)->map(fn ($texto, $clave) => [
                'nombre' => $texto,
                'datos' => array_map(fn ($escalon) => $conteos[$escalon][$clave], array_keys(self::ESCALONES)),
                'color' => self::COLORES[$clave],
            ])->values()->all(),
        ];
    }

    private function porRespuesta(Collection $riesgos): array
    {
        $etiquetas = collect(RespuestaRiesgo::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all();
        $conteos = $riesgos->groupBy(fn ($r) => $r->respuesta?->value)->map->count()->all();

        return $this->dona($etiquetas, $conteos, array_combine(
            array_keys($etiquetas),
            array_slice(['#6366f1', '#0ea5e9', '#a855f7', '#9ca3af'], 0, count($etiquetas)),
        ));
    }

    /**
     * Controles aprobados (los que mitigan) de los riesgos del alcance: cuántos hay
     * por clasificación, la efectividad promedio de sus relaciones por gerencia, y
     * los riesgos que siguen críticos en residual sin ningún control aprobado.
     */
    private function controles(Collection $riesgos, Collection $porGerencia): array
    {
        $aprobados = $riesgos->flatMap(fn ($r) => $r->controles->filter(fn ($c) => $c->mitiga()))->unique('id');
        $clasificaciones = $aprobados->groupBy(fn ($c) => $c->clasificacion()['etiqueta'])->map->count()->all();

        $efectividad = $porGerencia->map(function ($grupo) {
            $valores = $grupo->flatMap(fn ($r) => $r->controles->filter(fn ($c) => $c->mitiga())->map(fn ($c) => $c->pivot->efectividad))
                ->filter(fn ($v) => $v !== null);

            return $valores->isEmpty() ? 0 : (int) round($valores->avg());
        });

        return [
            'total' => $aprobados->count(),
            'clasificacion' => $this->dona(
                ['deficiente' => 'Deficiente', 'moderado' => 'Moderado', 'suficiente' => 'Suficiente'],
                $clasificaciones,
                self::COLORES_CONTROL,
            ),
            'efectividadPorGerencia' => [
                'tipo' => 'bar',
                'horizontal' => true,
                'sufijo' => '%',
                'etiquetas' => $porGerencia->map(fn ($grupo) => $this->nombreGerencia($grupo))->values()->all(),
                'series' => [['nombre' => 'Efectividad promedio', 'datos' => $efectividad->values()->all(), 'color' => self::PRIMARIO]],
                'alClic' => $this->clicPorGerencia($porGerencia->keys()),
            ],
            'criticosSinControl' => $riesgos
                ->filter(fn ($r) => $r->clasificacion_residual['etiqueta'] === 'critico' && ! $r->controles->contains(fn ($c) => $c->mitiga()))
                ->sortByDesc('valor_residual')
                ->take(10)
                ->map(fn ($r) => ['id' => $r->id, 'nombre' => $r->nombre, 'gerencia' => $this->gerenciaDe($r->area_id), 'residual' => $r->valor_residual])
                ->values()
                ->all(),
        ];
    }

    /** Avance promedio de los planes del alcance (los que ya tienen avance), por gerencia. */
    private function avancePorGerencia(): array
    {
        $porGerencia = $this->consultaPlanes()
            ->with(['tareas.estado'])
            ->get()
            ->filter(fn ($p) => $p->avance !== null)
            ->groupBy(fn ($p) => $this->gerenciaIdDe($p->area_id) ?? 0)
            ->sortBy(fn ($grupo) => $this->nombreGerencia($grupo));

        return [
            'tipo' => 'bar',
            'horizontal' => true,
            'sufijo' => '%',
            'etiquetas' => $porGerencia->map(fn ($grupo) => $this->nombreGerencia($grupo))->values()->all(),
            'series' => [['nombre' => 'Avance promedio', 'datos' => $porGerencia->map(fn ($g) => (int) round($g->avg('avance')))->values()->all(), 'color' => self::PRIMARIO]],
            'alClic' => $this->clicPorGerencia($porGerencia->keys()),
        ];
    }

    /**
     * Tareas comprometidas del alcance (validadas o aprobadas, con fecha y < 100%):
     * el mismo criterio que Vencimientos, pero recortado por el alcance elegido.
     */
    private function tareasComprometidas(): Collection
    {
        $ids = $this->filtros->idsAreas($this->user);

        return Tarea::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('area_id', $ids))
            ->whereHas('estado', fn ($q) => $q->whereIn('nombre', ['validado', 'aprobado']))
            ->where('porcentaje_avance', '<', 100)
            ->whereNotNull('fecha')
            ->get(['id', 'fecha']);
    }

    /** Tareas atrasadas y las que vencen en cada uno de los próximos meses. */
    private function tareasPorMes(Collection $tareas): array
    {
        $hoy = today();
        $meses = collect(range(0, self::MESES_TAREAS - 1))->map(fn ($i) => $hoy->copy()->startOfMonth()->addMonths($i));

        $etiquetas = ['Atrasadas'];
        $datos = [$tareas->filter(fn ($t) => $t->fecha->lt($hoy))->count()];
        foreach ($meses as $mes) {
            $etiquetas[] = ucfirst($mes->translatedFormat('M Y'));
            $datos[] = $tareas->filter(fn ($t) => $t->fecha->gte($hoy) && $t->fecha->isSameMonth($mes))->count();
        }

        return [
            'tipo' => 'bar',
            'etiquetas' => $etiquetas,
            'series' => [[
                'nombre' => 'Tareas',
                'datos' => $datos,
                'colores' => array_merge(['#ef4444'], array_fill(0, count($meses), self::PRIMARIO)),
            ]],
        ];
    }

    /**
     * Mes a mes en el rango desde/hasta: riesgos aprobados y rechazados en el mes,
     * y cuántos quedaban aprobados al cierre (ReporteEvolucion::aprobadoAl, la misma regla).
     */
    private function evolucion(): array
    {
        $riesgos = $this->riesgosConMovimiento();
        $meses = collect();
        for ($mes = $this->filtros->desde->copy()->startOfMonth(); $mes->lte($this->filtros->hasta); $mes->addMonth()) {
            $meses->push($mes->copy());
        }

        $enMes = fn (?Carbon $fecha, Carbon $mes) => $fecha && $fecha->isSameMonth($mes);

        return [
            'tipo' => 'line',
            'etiquetas' => $meses->map(fn ($m) => ucfirst($m->translatedFormat('M Y')))->all(),
            'series' => [
                ['nombre' => 'Aprobados vigentes', 'datos' => $meses->map(fn ($m) => $riesgos->filter(fn ($r) => $this->aprobadoAl($r, $m->copy()->endOfMonth()->min($this->filtros->hasta)))->count())->all(), 'color' => self::PRIMARIO],
                ['nombre' => 'Aprobados en el mes', 'datos' => $meses->map(fn ($m) => $riesgos->filter(fn ($r) => $enMes($r->aprobado_en, $m))->count())->all(), 'color' => '#22c55e'],
                ['nombre' => 'Rechazados en el mes', 'datos' => $meses->map(fn ($m) => $riesgos->filter(fn ($r) => $enMes($r->rechazado_en, $m))->count())->all(), 'color' => '#ef4444'],
            ],
        ];
    }

    /**
     * Lo que resolvió el comité en cada reunión realizada del rango. Es de toda la
     * empresa: lo que se resuelve en una reunión no se recorta por gerencia.
     */
    private function comite(): array
    {
        $reuniones = ReunionComite::realizadas()
            ->whereBetween('fecha', [$this->filtros->desde, $this->filtros->hasta])
            ->with(['actualizaciones' => fn ($q) => $q->with(['registrosComite', 'aprobacionOriginal.registrosComite'])])
            ->orderBy('fecha')
            ->get();
        $resuelto = $reuniones->map(fn (ReunionComite $r) => array_map(fn ($items) => $items->count(), $r->resueltoPorNaturaleza()));
        $naturalezas = ['alta' => ['Altas', '#22c55e'], 'cambio' => ['Cambios', '#6366f1'], 'baja' => ['Bajas', '#9ca3af'], 'rechazo' => ['Rechazos', '#ef4444']];

        return [
            'tipo' => 'bar',
            'apilado' => true,
            'etiquetas' => $reuniones->map(fn ($r) => 'N° '.$r->numero.' · '.$r->fecha->format('d/m'))->all(),
            'series' => collect($naturalezas)->map(fn ($n, $clave) => [
                'nombre' => $n[0],
                'datos' => $resuelto->map(fn ($conteo) => $conteo[$clave])->all(),
                'color' => $n[1],
            ])->values()->all(),
        ];
    }
}
