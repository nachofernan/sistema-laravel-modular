<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-069: `admite_peis` pasa a `es_integridad`. La misma marca (hoy, Corrupción) gobierna los
 * objetivos PEIS (D-054) y lo que puede proponer el Oficial de Cumplimiento.
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_riesgo', function (Blueprint $table) {
            $table->renameColumn('admite_peis', 'es_integridad');
        });
    }

    public function down(): void
    {
        Schema::table('tipos_riesgo', function (Blueprint $table) {
            $table->renameColumn('es_integridad', 'admite_peis');
        });
    }
};
