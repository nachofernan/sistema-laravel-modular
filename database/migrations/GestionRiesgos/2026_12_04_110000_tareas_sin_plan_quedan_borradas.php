<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D-078: una tarea sin plan es un huérfano borrado. Pasa a "borrado" las tareas vivas que no están
 * en ningún plan vigente (ni borrado ni eliminado), salvo las que esperan una propuesta pendiente
 * que las suma a un plan (alta desde el plan con el vínculo propuesto). Deja la baja en su historial.
 * Las tareas sin plan venían del alta suelta de Tareas, que se elimina en el mismo cambio.
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('gestionriesgos');
        $estados = $db->table('estados')->pluck('id', 'nombre');
        if (! isset($estados['borrado'], $estados['aprobado'])) {
            return; // base sin catálogos: no hay tareas que corregir
        }

        // Tareas que una propuesta pendiente (borrador o enviada a comité) suma a un plan.
        $esperanPlan = $db->table('actualizaciones')
            ->where('actualizable_type', 'App\\Models\\GestionRiesgos\\PlanAccion')
            ->whereIn('estado_id', array_filter([$estados['borrador'] ?? null, $estados['validado'] ?? null]))
            ->pluck('data')
            ->flatMap(fn ($data) => array_keys(json_decode((string) $data, true)['relaciones']['tareas']['agregar'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->all();

        $huerfanas = $db->table('tareas')
            ->whereNull('deleted_at')
            ->where('estado_id', '!=', $estados['borrado'])
            ->whereNotIn('id', $esperanPlan ?: [0])
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('plan_accion_tarea')
                ->join('planes_accion', 'planes_accion.id', '=', 'plan_accion_tarea.plan_accion_id')
                ->whereColumn('plan_accion_tarea.tarea_id', 'tareas.id')
                ->whereNull('planes_accion.deleted_at')
                ->where('planes_accion.estado_id', '!=', $estados['borrado']))
            ->get(['id', 'user_id']);

        foreach ($huerfanas as $tarea) {
            $id = $tarea->id;
            $db->table('tareas')->where('id', $id)->update(['estado_id' => $estados['borrado'], 'updated_at' => now()]);
            if (! $tarea->user_id) {
                continue; // sin a nombre de quién dejar la nota: alcanza con el estado
            }
            $db->table('actualizaciones')->insert([
                'actualizable_type' => 'App\\Models\\GestionRiesgos\\Tarea',
                'actualizable_id' => $id,
                // user_id es obligatorio: queda a nombre de su responsable, como corrección automática.
                'user_id' => $tarea->user_id,
                'mensaje' => 'Corrección automática: sin plan de acción, queda borrada (D-078)',
                'estado_id' => $estados['aprobado'],
                'data' => json_encode(['tipo' => 'eliminacion', 'sin_plan' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Corrección de datos: no se deshace (no se distingue qué estado tenía cada tarea).
    }
};
