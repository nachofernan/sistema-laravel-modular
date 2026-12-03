<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entidades del ciclo de riesgo y sus relaciones. Las columnas que apuntan a usuarios.users
 * (`user_id`, `*_por_id`) y usuarios.areas (`area_id`) son índices sin FK: no hay foreign keys
 * cross-base, la relación se resuelve en Eloquent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riesgos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedTinyInteger('impacto')->default(0);
            $table->unsignedTinyInteger('probabilidad')->default(0);
            $table->json('evaluacion')->nullable();
            $table->string('temporalidad')->nullable();
            $table->string('condicion')->nullable();
            $table->string('responsabilidad')->nullable();
            $table->boolean('mayor_criticidad')->default(false);
            $table->string('respuesta')->nullable();
            $table->text('fundamento')->nullable();
            $table->text('fundamento_dimension')->nullable();
            $table->foreignId('tipo_riesgo_id')->constrained('tipos_riesgo');
            $table->foreignId('estado_id')->constrained('estados');
            $table->boolean('interno')->default(false);
            $table->unsignedBigInteger('validado_por_id')->nullable()->index();
            $table->timestamp('validado_en')->nullable();
            $table->unsignedBigInteger('aprobado_por_id')->nullable()->index();
            $table->timestamp('aprobado_en')->nullable();
            $table->unsignedBigInteger('rechazado_por_id')->nullable()->index();
            $table->timestamp('rechazado_en')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('area_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('controles', function (Blueprint $table) {
            $table->id();
            $table->text('nombre'); // hay nombres de más de 255 en la carga inicial
            $table->text('descripcion')->nullable();
            $table->string('eje', 20)->nullable();
            $table->json('evaluacion')->nullable();
            $table->unsignedTinyInteger('mitigacion_default')->default(1);
            $this->columnasComunes($table);
        });

        Schema::create('objetivos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->date('fecha_objetivo')->nullable();
            $table->boolean('estrategico')->default(false);
            $table->boolean('es_peis')->default(false);
            $this->columnasComunes($table);
        });

        Schema::create('planes_accion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->json('evaluacion_estimada')->nullable();
            $table->json('evaluacion_final')->nullable();
            $this->columnasComunes($table);
        });

        Schema::create('tareas', function (Blueprint $table) {
            $table->id();
            $table->text('nombre'); // hay nombres de más de 255 en la carga inicial
            $table->text('descripcion')->nullable();
            $table->date('fecha')->nullable();
            $table->unsignedTinyInteger('porcentaje_avance')->default(0);
            $this->columnasComunes($table);
        });

        Schema::create('control_riesgo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('control_id')->constrained('controles')->cascadeOnDelete();
            $table->foreignId('riesgo_id')->constrained('riesgos')->cascadeOnDelete();
            $table->unsignedTinyInteger('efectividad')->default(100);
            $table->timestamps();
            $table->unique(['control_id', 'riesgo_id']);
        });

        $pivots = [
            'dimension_riesgo' => ['riesgo_id' => 'riesgos', 'dimension_id' => 'dimensiones'],
            'riesgo_sede' => ['riesgo_id' => 'riesgos', 'sede_id' => 'sedes'],
            'objetivo_riesgo' => ['objetivo_id' => 'objetivos', 'riesgo_id' => 'riesgos'],
            'objetivo_peis' => ['objetivo_id' => 'objetivos', 'peis_id' => 'objetivos'],
            'plan_accion_riesgo' => ['plan_accion_id' => 'planes_accion', 'riesgo_id' => 'riesgos'],
            'plan_accion_tarea' => ['plan_accion_id' => 'planes_accion', 'tarea_id' => 'tareas'],
        ];

        foreach ($pivots as $tabla => $columnas) {
            Schema::create($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $columna => $referencia) {
                    $table->foreignId($columna)->constrained($referencia)->cascadeOnDelete();
                }
                $table->timestamps();
                $table->primary(array_keys($columnas));
            });
        }

        Schema::create('testeos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('control_id')->constrained('controles');
            $table->foreignId('riesgo_id')->constrained('riesgos');
            $table->unsignedBigInteger('user_id')->index();
            $table->date('fecha');
            $table->unsignedTinyInteger('efectividad_antes');
            $table->unsignedTinyInteger('efectividad_despues');
            $table->text('comentario');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['control_id', 'riesgo_id']);
        });
    }

    /** Responsable, área, estado, flag de borrador interno y soft deletes: iguales en las 4 entidades. */
    private function columnasComunes(Blueprint $table): void
    {
        $table->unsignedBigInteger('user_id')->nullable()->index();
        $table->unsignedBigInteger('area_id')->nullable()->index();
        $table->foreignId('estado_id')->nullable()->constrained('estados');
        $table->boolean('interno')->default(false);
        $table->timestamps();
        $table->softDeletes();
    }

    public function down(): void
    {
        foreach (['testeos', 'plan_accion_tarea', 'plan_accion_riesgo', 'objetivo_peis', 'objetivo_riesgo',
            'riesgo_sede', 'dimension_riesgo', 'control_riesgo', 'tareas', 'planes_accion', 'objetivos',
            'controles', 'riesgos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
