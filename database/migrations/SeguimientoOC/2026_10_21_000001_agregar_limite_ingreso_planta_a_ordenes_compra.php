<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Límite de ingreso a planta: la fecha que avisa RRHH como tope para que el personal contratado por la OC entre a planta.
     * Va junto al OK de RRHH, que sigue siendo otra fecha.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->date('fecha_limite_ingreso_planta')->nullable()->after('fecha_ok_rrhh');
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropColumn('fecha_limite_ingreso_planta');
        });
    }
};
