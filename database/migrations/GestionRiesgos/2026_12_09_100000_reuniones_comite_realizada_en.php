<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-084: una reunión se puede marcar realizada a mano, aunque su fecha todavía no llegó. La marca
 * manda sobre la fecha: desde ese momento se pueden registrar dictámenes en ella.
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reuniones_comite', function (Blueprint $table) {
            $table->timestamp('realizada_en')->nullable()->after('fecha');
        });
    }

    public function down(): void
    {
        Schema::table('reuniones_comite', function (Blueprint $table) {
            $table->dropColumn('realizada_en');
        });
    }
};
