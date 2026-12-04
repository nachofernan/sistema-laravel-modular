<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-076: un riesgo nace con 1-1, ningún eje baja de 1. Lleva a 1 los ejes que hoy están en 0
 * (la carga inicial dejó riesgos en 0/0) y cambia el default de las columnas. Es una corrección
 * de datos directa, sin propuesta ni historial. El residual sí puede seguir en 0 (no es columna).
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    protected $connection = 'gestionriesgos';

    public function up(): void
    {
        DB::connection('gestionriesgos')->table('riesgos')->where('impacto', 0)->update(['impacto' => 1]);
        DB::connection('gestionriesgos')->table('riesgos')->where('probabilidad', 0)->update(['probabilidad' => 1]);

        Schema::connection('gestionriesgos')->table('riesgos', function (Blueprint $table) {
            $table->unsignedTinyInteger('impacto')->default(1)->change();
            $table->unsignedTinyInteger('probabilidad')->default(1)->change();
        });
    }

    public function down(): void
    {
        // Los ejes que se llevaron a 1 no se distinguen de los que ya valían 1: sólo vuelve el default.
        Schema::connection('gestionriesgos')->table('riesgos', function (Blueprint $table) {
            $table->unsignedTinyInteger('impacto')->default(0)->change();
            $table->unsignedTinyInteger('probabilidad')->default(0)->change();
        });
    }
};
