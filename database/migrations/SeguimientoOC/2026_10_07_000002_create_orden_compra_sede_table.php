<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pivote OC <-> sedes. sede_id apunta a usuarios.sedes (otra base), por eso sin constraint.
     */
    public function up(): void
    {
        Schema::create('orden_compra_sede', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $table->unsignedBigInteger('sede_id');
            $table->unique(['orden_compra_id', 'sede_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orden_compra_sede');
    }
};
