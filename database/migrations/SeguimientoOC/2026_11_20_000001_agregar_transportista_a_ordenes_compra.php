<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nombre del transportista, a mano: solo tiene sentido si la entrega está a cargo de BAESA y el traslado es por
     * transportista.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->string('transportista_nombre')->nullable()->after('traslado_baesa');
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropColumn('transportista_nombre');
        });
    }
};
