<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Mensajes de la charla sobre una OC. Una vez enviados no se editan ni se borran (por eso no hay updated_at).
     * user_id apunta a usuarios.users (otra base, sin constraint).
     */
    public function up(): void
    {
        Schema::create('orden_compra_mensajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->text('mensaje');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orden_compra_mensajes');
    }
};
