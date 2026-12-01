<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Una fila por columna modificada. user_id apunta a usuarios.users (otra base, sin constraint) y
     * queda vacío si el cambio no lo hizo un usuario logueado (seeder, tinker).
     */
    public function up(): void
    {
        Schema::create('orden_compra_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('columna');
            $table->text('antes')->nullable();
            $table->text('despues')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('orden_compra_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orden_compra_historial');
    }
};
