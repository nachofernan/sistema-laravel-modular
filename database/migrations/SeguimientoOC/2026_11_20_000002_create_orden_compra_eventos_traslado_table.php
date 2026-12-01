<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eventos intermedios de la línea de tiempo del traslado a cargo de BAESA (entre el retiro y la entrega en Central):
     * texto libre y fecha opcional. Se editan y se borran; cada cambio queda en el historial de la OC.
     */
    public function up(): void
    {
        Schema::create('orden_compra_eventos_traslado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $table->string('descripcion');
            $table->date('fecha')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_compra_eventos_traslado');
    }
};
