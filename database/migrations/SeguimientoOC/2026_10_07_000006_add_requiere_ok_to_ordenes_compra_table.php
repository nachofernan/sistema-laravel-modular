<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Cada OK de área puede «no necesitarse» según el servicio. Por defecto se necesitan los cinco: es peor que se pase
     * por alto un OK necesario que tener que desmarcar uno que no aplica.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->boolean('requiere_ok_rrhh')->default(true)->after('fecha_ok_rrhh');
            $table->boolean('requiere_ok_seh')->default(true)->after('fecha_ok_seh');
            $table->boolean('requiere_ok_ma')->default(true)->after('fecha_ok_ma');
            $table->boolean('requiere_ok_tesoreria')->default(true)->after('fecha_ok_tesoreria');
            $table->boolean('requiere_ok_legales')->default(true)->after('fecha_ok_legales');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropColumn(['requiere_ok_rrhh', 'requiere_ok_seh', 'requiere_ok_ma', 'requiere_ok_tesoreria', 'requiere_ok_legales']);
        });
    }
};
