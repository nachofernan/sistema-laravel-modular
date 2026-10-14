<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Horario de entrega y contacto de quien efectivamente envía/traslada (puede no ser el proveedor
     * registrado): todo texto libre a mano, sin validar formato.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->string('horario_entrega')->nullable();
            $table->string('contacto_envio_telefono')->nullable();
            $table->string('contacto_envio_email')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropColumn(['horario_entrega', 'contacto_envio_telefono', 'contacto_envio_email']);
        });
    }
};
