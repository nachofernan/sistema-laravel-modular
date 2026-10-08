<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Ningún dato es obligatorio. area_id, user_id y proveedor_id apuntan a otras bases (sin constraint).
     * Toda OC nace «activa» (se archiva a mano) y con los cinco OK de área «necesarios»: es peor que se pase por alto
     * un OK necesario que tener que desmarcar uno que no aplica.
     */
    public function up(): void
    {
        Schema::create('ordenes_compra', function (Blueprint $table) {
            $table->id();

            // Identificación
            $table->string('numero_oc')->nullable()->index();
            $table->string('legajo_electronico', 50)->nullable();
            $table->string('tipo')->nullable(); // servicio | material
            $table->string('estado', 20)->default('activa')->index(); // activa | archivada
            $table->unsignedBigInteger('area_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('proveedor_id')->nullable()->index();
            // Se carga a mano: puede ser un contacto técnico distinto del que figura en Proveedores.
            $table->string('proveedor_contacto_email')->nullable();

            // Entrega
            $table->string('entrega_a_cargo_de')->nullable(); // proveedor | baesa

            // Fechas de la OC
            $table->date('fecha_oc_suscripta')->nullable();
            $table->date('fecha_inicio_obra')->nullable();
            $table->date('fecha_fin_obra')->nullable();
            $table->date('fecha_fin_real_obra')->nullable();

            // Pedido de documentación y OK de cada área (fecha vacía = pendiente)
            $table->date('fecha_pedido_documentacion')->nullable();
            $table->date('fecha_ok_rrhh')->nullable();
            $table->boolean('requiere_ok_rrhh')->default(true);
            $table->date('fecha_ok_seh')->nullable();
            $table->boolean('requiere_ok_seh')->default(true);
            $table->date('fecha_ok_ma')->nullable();
            $table->boolean('requiere_ok_ma')->default(true);
            $table->date('fecha_ok_tesoreria')->nullable();
            $table->boolean('requiere_ok_tesoreria')->default(true);
            $table->date('fecha_ok_legales')->nullable();
            $table->boolean('requiere_ok_legales')->default(true);

            // Póliza de garantía de adjudicación
            $table->boolean('poliza_adjudicacion')->nullable();
            $table->string('poliza_adjudicacion_numero')->nullable();
            $table->date('poliza_adjudicacion_fecha')->nullable();
            $table->date('poliza_adjudicacion_vencimiento')->nullable();
            $table->text('poliza_adjudicacion_observaciones')->nullable();

            // Póliza de garantía de fondo de reparo
            $table->boolean('poliza_reparo')->nullable();
            $table->string('poliza_reparo_numero')->nullable();
            $table->date('poliza_reparo_fecha')->nullable();
            $table->date('poliza_reparo_fecha_devolucion')->nullable();
            $table->date('poliza_reparo_devolucion_ok_proveedor')->nullable();
            $table->text('poliza_reparo_observaciones')->nullable();

            // Póliza de anticipo financiero (materiales)
            $table->boolean('poliza_anticipo')->nullable();

            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordenes_compra');
    }
};
