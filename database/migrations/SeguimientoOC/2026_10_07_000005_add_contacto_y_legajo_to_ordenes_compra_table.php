<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * El mail de contacto se carga a mano: puede ser un contacto técnico distinto del que figura en Proveedores.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->string('legajo_electronico', 50)->nullable()->after('numero_oc');
            $table->string('proveedor_contacto_email')->nullable()->after('proveedor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropColumn(['legajo_electronico', 'proveedor_contacto_email']);
        });
    }
};
