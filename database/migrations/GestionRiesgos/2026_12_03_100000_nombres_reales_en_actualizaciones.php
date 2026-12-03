<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos (D-063): el módulo grababa `users.name` (username interno, null en muchos
 * usuarios) en el historial; desde ahora graba `realname`. Acá se corrige lo ya grabado:
 *
 * - `data.activated_by` en null (el usuario no tenía `name`): la propuesta se aplicó, pero
 *   `propuestasPendientes()` la seguía mostrando como pendiente. Se completa con el realname de
 *   quien la hizo efectiva (aprobó › validó › registró).
 * - `data.activated_by` con el `name` de un usuario: se reemplaza por su realname.
 * - Mensajes «Validado/Aprobado/Rechazado por X» y «La tarea «…» fue <evento> por X»: X es el autor
 *   del registro (`user_id`), se reemplaza su name por su realname.
 *
 * Los usuarios viven en la base `usuarios`: se leen aparte y se cruzan en PHP (sin join cross-base).
 * No es reversible. Test: la_migracion_de_nombres_completa_activated_by_y_reescribe_los_mensajes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $usuarios = User::query()->get(['id', 'name', 'realname'])->keyBy('id');

        // name → realname, sólo para names que no se repiten (si se repite no se sabe de quién es).
        $porName = $usuarios->filter(fn ($u) => filled($u->name))->groupBy('name')
            ->filter(fn ($grupo) => $grupo->count() === 1)
            ->map(fn ($grupo) => $grupo->first()->realname);

        DB::connection('gestionriesgos')->table('actualizaciones')->orderBy('id')
            ->chunkById(500, function ($filas) use ($usuarios, $porName) {
                foreach ($filas as $fila) {
                    $cambios = [];

                    $data = $fila->data ? json_decode($fila->data, true) : null;
                    if (is_array($data) && array_key_exists('activated_by', $data)) {
                        $actual = $data['activated_by'];
                        if (blank($actual)) {
                            $actorId = $fila->aprobado_por_id ?? $fila->validado_por_id ?? $fila->user_id;
                            $nuevo = $usuarios->get($actorId)?->realname;
                        } else {
                            $nuevo = $porName->get($actual, $actual);
                        }
                        if (filled($nuevo) && $nuevo !== $actual) {
                            $data['activated_by'] = $nuevo;
                            $cambios['data'] = json_encode($data, JSON_UNESCAPED_UNICODE);
                        }
                    }

                    $autor = $usuarios->get($fila->user_id);
                    if ($fila->mensaje && $autor && filled($autor->realname)) {
                        $name = preg_quote($autor->name ?? '', '/');
                        $mensaje = preg_replace(
                            ["/^((?:Validado|Aprobado|Rechazado) por ){$name}(?=$|: )/u", "/^(La tarea «.*» fue \\S+ por ){$name}(?=$|: )/su"],
                            '${1}'.str_replace(['\\', '$'], ['\\\\', '\\$'], $autor->realname),
                            $fila->mensaje,
                        );
                        if ($mensaje !== $fila->mensaje) {
                            $cambios['mensaje'] = $mensaje;
                        }
                    }

                    if ($cambios) {
                        DB::connection('gestionriesgos')->table('actualizaciones')->where('id', $fila->id)->update($cambios);
                    }
                }
            });
    }

    public function down(): void
    {
        // Irreversible: el name original no se conserva.
    }
};
