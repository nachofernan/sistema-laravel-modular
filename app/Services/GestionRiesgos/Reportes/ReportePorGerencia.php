<?php

namespace App\Services\GestionRiesgos\Reportes;

use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\TipoRiesgo;

/**
 * Reporte (a): riesgos por gerencia, con el total y los cortes por tipo,
 * dimensión, criticidad inherente/residual y situación de plan.
 * Tests: ReportesTest (el_reporte_por_gerencia_*).
 */
class ReportePorGerencia extends Reporte
{
    public function datos(): array
    {
        $riesgos = $this->riesgos();

        $filas = $riesgos
            ->groupBy(fn ($r) => $this->gerenciaDe($r->area_id))
            ->sortKeys()
            ->map(fn ($grupo, $gerencia) => ['nombre' => $gerencia] + $this->conteos($grupo))
            ->values()
            ->all();

        $tipos = TipoRiesgo::orderBy('nombre')->pluck('nombre')->all();
        $dimensiones = Dimension::orderBy('id')->pluck('nombre')->all();

        return [
            'encabezado' => 'Gerencia',
            'grupos' => [
                ['clave' => 'tipos', 'titulo' => 'Por tipo', 'columnas' => array_combine($tipos, $tipos)],
                ['clave' => 'dimensiones', 'titulo' => 'Por dimensión', 'columnas' => array_combine($dimensiones, $dimensiones)],
                ['clave' => 'inherente', 'titulo' => 'Valor de riesgo inherente', 'columnas' => self::CRITICIDADES],
                ['clave' => 'residual', 'titulo' => 'Valor de riesgo residual', 'columnas' => self::CRITICIDADES],
                ['clave' => 'gestionado', 'titulo' => 'Valor de riesgo gestionado', 'columnas' => self::CRITICIDADES],
                ['clave' => 'plan', 'titulo' => 'Plan de acción', 'columnas' => self::SITUACIONES_PLAN],
            ],
            'filas' => $filas,
            'totales' => ['nombre' => 'Total'] + $this->conteos($riesgos),
        ];
    }
}
