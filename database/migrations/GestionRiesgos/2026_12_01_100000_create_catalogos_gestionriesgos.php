<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos del módulo Gestión de Riesgos (base `gestionriesgos`). Esquema consolidado del proyecto standalone
 * (sus ~60 migraciones), sin tablas core: users/areas/roles/media viven en plataforma.
 * Correr con: php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('color')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tipos_riesgo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->boolean('restringe_respuesta')->default(false);
            $table->boolean('admite_peis')->default(false);
            $table->string('metodo_evaluacion')->default('clasica');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sedes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dimensiones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->text('ejemplos')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dimension_referencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dimension_id')->constrained('dimensiones')->cascadeOnDelete();
            $table->text('texto');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        // Áreas (de usuarios.areas) que actúan como gerencia a efectos de riesgo: el tope de la
        // jerarquía de gestión de riesgos. Es independiente del tipo de área del organigrama (ej. Prensa es
        // Coordinación pero valida sus propios riesgos). Sin FK: el área vive en otra base.
        Schema::create('gerencias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('area_id')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gerencias');
        Schema::dropIfExists('dimension_referencias');
        Schema::dropIfExists('dimensiones');
        Schema::dropIfExists('sedes');
        Schema::dropIfExists('tipos_riesgo');
        Schema::dropIfExists('estados');
    }
};
