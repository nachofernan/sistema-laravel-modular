<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reuniones del comité (D-061): las aprobaciones dejan de guardar N° y fecha sueltos y apuntan a
 * una reunión cargada aparte. Misma base `gestionriesgos`, así que la FK es válida. Los N°/fecha que
 * había eran de desarrollo y se descartan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reuniones_comite', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->date('fecha');
            $table->timestamps();
        });

        Schema::table('actualizaciones', function (Blueprint $table) {
            $table->foreignId('reunion_comite_id')->nullable()->after('aprobado_en')
                ->constrained('reuniones_comite')->restrictOnDelete();
            $table->dropColumn(['comite_numero', 'comite_fecha']);
        });
    }

    public function down(): void
    {
        Schema::table('actualizaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reunion_comite_id');
            $table->string('comite_numero', 20)->nullable()->after('aprobado_en');
            $table->date('comite_fecha')->nullable()->after('comite_numero');
        });

        Schema::dropIfExists('reuniones_comite');
    }
};
