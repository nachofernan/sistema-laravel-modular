<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «Estado evolutivo» pasa a llamarse «estado seguimiento» (OrdenCompra::ESTADOS_SEGUIMIENTO).
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->renameColumn('estado_evolutivo', 'estado_seguimiento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->renameColumn('estado_seguimiento', 'estado_evolutivo');
        });
    }
};
