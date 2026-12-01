<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Los tests de Auditoría vienen del standalone, donde corrían con RefreshDatabase sobre una base
 * vacía (cuentan filas, usan ::sole()). Acá la base de dev tiene la carga inicial real: antes de cada
 * test de tests/Feature/Auditoria se vacían las tablas del módulo con DELETE, DENTRO de la
 * transacción del test, así que al terminar se revierte y los datos de dev quedan intactos.
 * Laravel lo llama por convención (setUp + nombre del trait) después de abrir las transacciones.
 *
 * La lista de tablas es explícita a propósito: getTableListing() en MariaDB devuelve las tablas de
 * todas las bases del servidor, y un DELETE sobre esa lista vacía las bases de los otros módulos.
 */
trait BaseAuditoriaVacia
{
    /** Tablas de la base `auditoria` (database/migrations/Auditoria), hijas antes que padres. */
    private const TABLAS_AUDITORIA = [
        'testeos', 'revisiones_iniciales', 'actualizaciones', 'plan_accion_tarea', 'plan_accion_riesgo',
        'objetivo_peis', 'objetivo_riesgo', 'riesgo_sede', 'dimension_riesgo', 'control_riesgo',
        'tareas', 'planes_accion', 'objetivos', 'controles', 'riesgos', 'tipos_riesgo',
        'dimension_referencias', 'dimensiones', 'sedes', 'estados', 'gerencias',
    ];

    protected function setUpBaseAuditoriaVacia(): void
    {
        if (! str_contains(static::class, 'Tests\\Feature\\Auditoria\\')) {
            return;
        }

        $conexion = DB::connection('auditoria');
        // FK de actualizaciones a sí misma: sin cortarla, el DELETE choca con el orden de borrado.
        $conexion->table('actualizaciones')->whereNotNull('comite_de_id')->update(['comite_de_id' => null]);
        foreach (self::TABLAS_AUDITORIA as $tabla) {
            $conexion->table($tabla)->delete();
        }
    }
}
