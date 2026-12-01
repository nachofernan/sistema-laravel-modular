<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial polimórfico (actualizaciones, append-only) y revisión inicial por gerencia.
 * `gerencia_id` y los `*_por_id` apuntan a la base usuarios: índices sin FK cross-base.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actualizaciones', function (Blueprint $table) {
            $table->id();
            $table->morphs('actualizable');
            $table->unsignedBigInteger('user_id')->index();
            $table->text('mensaje');
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreignId('estado_id')->nullable()->constrained('estados');
            $table->unsignedBigInteger('validado_por_id')->nullable()->index();
            $table->timestamp('validado_en')->nullable();
            $table->unsignedBigInteger('aprobado_por_id')->nullable()->index();
            $table->timestamp('aprobado_en')->nullable();
            $table->string('comite_numero', 20)->nullable();
            $table->date('comite_fecha')->nullable();
            $table->foreignId('comite_de_id')->nullable()->constrained('actualizaciones');
            $table->unsignedBigInteger('rechazado_por_id')->nullable()->index();
            $table->timestamp('rechazado_en')->nullable();
            $table->text('motivo_rechazo')->nullable();
        });

        Schema::create('revisiones_iniciales', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisable');
            $table->unsignedBigInteger('gerencia_id')->index();
            $table->unsignedBigInteger('revisado_por_id')->nullable()->index();
            $table->timestamp('revisado_en')->nullable();
            $table->unsignedBigInteger('firmado_por_id')->nullable()->index();
            $table->timestamp('firmado_en')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->text('comentario_firma')->nullable();
            $table->json('advertencias_aceptadas')->nullable();
            $table->json('arreglos_pendientes')->nullable();
            $table->timestamps();
            $table->unique(['revisable_type', 'revisable_id', 'gerencia_id'], 'revisiones_iniciales_unica');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisiones_iniciales');
        Schema::dropIfExists('actualizaciones');
    }
};
