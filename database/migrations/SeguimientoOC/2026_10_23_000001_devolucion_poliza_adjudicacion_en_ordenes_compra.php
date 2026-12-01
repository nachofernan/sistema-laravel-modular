<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Póliza de adjudicación, igual que la de reparo: el vencimiento ya no se carga (se debe devolver 30 días después del fin
     * real de obra, se calcula en el modelo) y se suma la devolución confirmada por el proveedor.
     */
    public function up(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->date('poliza_adjudicacion_devolucion_ok_proveedor')->nullable()->after('poliza_adjudicacion_fecha');
            $table->dropColumn('poliza_adjudicacion_vencimiento');
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->date('poliza_adjudicacion_vencimiento')->nullable()->after('poliza_adjudicacion_fecha');
            $table->dropColumn('poliza_adjudicacion_devolucion_ok_proveedor');
        });
    }
};
