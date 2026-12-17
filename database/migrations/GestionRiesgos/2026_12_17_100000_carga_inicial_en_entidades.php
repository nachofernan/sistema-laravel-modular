<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-102: sólo lo que vino de la carga inicial entra en la revisión inicial (D-024). La marca la
 * pone CargaInicialSeeder; lo creado en el sistema nace en false.
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    private const TABLAS = ['riesgos', 'controles', 'objetivos', 'planes_accion'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->boolean('carga_inicial')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn('carga_inicial');
            });
        }
    }
};
