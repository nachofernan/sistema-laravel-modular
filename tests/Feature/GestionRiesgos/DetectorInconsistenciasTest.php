<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use App\Services\GestionRiesgos\RevisionInicial\DetectorInconsistencias;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Catálogo de inconsistencias de la revisión de la carga inicial (D-024): cada
 * regla aparece cuando corresponde, con su severidad, y un elemento completo no
 * marca nada.
 */
#[Group('gestionriesgos-revision-inicial')]
class DetectorInconsistenciasTest extends TestCase
{
    private Area $area;

    private const EVALUACION_CLASICA = [
        'metodo' => 'clasica',
        'respuestas' => ['probabilidad' => [1, 1, 1, 1, 1], 'impacto' => [1, 1, 1, 1, 1, 0, 0, 0, 0, 0]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->area = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
    }

    /** Códigos detectados, con su severidad, recargando el elemento con sus conteos. */
    private function hallazgos(Model $elemento): array
    {
        $cargado = DetectorInconsistencias::consulta($elemento::class)->findOrFail($elemento->id);

        return collect((new DetectorInconsistencias)->detectar($cargado))
            ->mapWithKeys(fn ($h) => [$h['codigo'] => $h['severidad']])
            ->all();
    }

    private function riesgoCompleto(array $atributos = []): Riesgo
    {
        $riesgo = Riesgo::factory()->aprobado()->create([
            'area_id' => $this->area->id,
            'impacto' => 5,
            'probabilidad' => 5,
            'respuesta' => RespuestaRiesgo::Mitigar,
            'evaluacion' => self::EVALUACION_CLASICA,
            ...$atributos,
        ]);
        $riesgo->objetivos()->attach($this->objetivo()->id);
        $riesgo->planesAccion()->attach(PlanAccion::factory()->create(['area_id' => $this->area->id])->id);
        $riesgo->controles()->attach(Control::factory()->create(['area_id' => $this->area->id])->id);

        return $riesgo;
    }

    private function objetivo(array $atributos = []): Objetivo
    {
        return Objetivo::create(['nombre' => 'Objetivo', 'area_id' => $this->area->id, 'user_id' => User::factory()->adminGestionRiesgos()->create()->id, ...$atributos]);
    }

    /** Tarea al día: con fecha futura (la factory la da al azar, casi siempre pasada). */
    private function tarea(array $atributos = []): Tarea
    {
        return Tarea::factory()->create(['area_id' => $this->area->id, 'fecha' => now()->addMonth(), 'porcentaje_avance' => 0, ...$atributos]);
    }

    /** Propuesta de cambio pendiente sobre el elemento, en el estado dado. */
    private function proponer(Model $elemento, array $data, string $estado = 'validado'): void
    {
        $elemento->actualizaciones()->create([
            'user_id' => User::factory()->adminGestionRiesgos()->create()->id,
            'mensaje' => 'Propuesta',
            'estado_id' => Estado::where('nombre', $estado)->firstOrFail()->id,
            'data' => ['tipo' => 'cambio', ...$data],
        ]);
    }

    #[Test]
    public function un_error_con_arreglo_validado_queda_en_curso_y_no_bloquea(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->objetivos()->detach();
        $this->proponer($riesgo, ['relaciones' => ['objetivos' => ['agregar' => [$this->objetivo()->id => []]]]]);

        $hallazgos = $this->hallazgos($riesgo);

        $this->assertSame(['sin_objetivo' => 'en_curso'], $hallazgos);
        $this->assertFalse(DetectorInconsistencias::tieneErrores([['severidad' => 'en_curso']]));
    }

    #[Test]
    public function una_propuesta_en_borrador_no_cuenta_como_arreglo(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->objetivos()->detach();
        $this->proponer($riesgo, ['relaciones' => ['objetivos' => ['agregar' => [$this->objetivo()->id => []]]]], 'borrador');

        $this->assertSame(['sin_objetivo' => 'error'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function una_propuesta_validada_que_no_arregla_ese_error_no_lo_saca(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->objetivos()->detach();
        $this->proponer($riesgo, ['campos' => ['nombre' => 'Otro nombre']]);
        $this->proponer($riesgo, ['relaciones' => ['objetivos' => ['detach' => [999]]]]);

        $this->assertSame(['sin_objetivo' => 'error'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function un_cambio_de_campo_validado_arregla_el_fundamento(): void
    {
        $riesgo = $this->riesgoCompleto(['respuesta' => RespuestaRiesgo::Aceptar, 'fundamento' => null]);
        $this->proponer($riesgo, ['campos' => ['fundamento' => 'Costo de mitigar mayor al impacto.']]);

        $this->assertSame(['sin_fundamento' => 'en_curso'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function el_arreglo_puede_venir_del_otro_lado_de_la_relacion(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id]);
        $plan->tareas()->attach($this->tarea()->id);
        $riesgo = Riesgo::factory()->create(['area_id' => $this->area->id]);
        $this->proponer($riesgo, ['relaciones' => ['planesAccion' => ['agregar' => [$plan->id => []]]]]);

        $this->assertSame(['sin_riesgos' => 'en_curso'], $this->hallazgos($plan));
    }

    #[Test]
    public function un_riesgo_completo_no_tiene_inconsistencias(): void
    {
        $this->assertSame([], $this->hallazgos($this->riesgoCompleto()));
    }

    #[Test]
    public function un_riesgo_sin_objetivo_es_un_error(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->objetivos()->detach();

        $this->assertSame(['sin_objetivo' => 'error'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function mitigar_sin_plan_es_un_error_pero_otra_respuesta_sin_plan_no(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->planesAccion()->detach();

        $this->assertSame(['mitigar_sin_plan' => 'error'], $this->hallazgos($riesgo));

        $riesgo->update(['respuesta' => RespuestaRiesgo::Evitar]);
        $this->assertSame([], $this->hallazgos($riesgo));
    }

    #[Test]
    public function aceptar_o_compartir_sin_fundamento_es_un_error(): void
    {
        $sinFundamento = $this->riesgoCompleto(['respuesta' => RespuestaRiesgo::Aceptar, 'fundamento' => null]);
        $conFundamento = $this->riesgoCompleto(['respuesta' => RespuestaRiesgo::Compartir, 'fundamento' => 'Se transfiere al seguro.']);

        $this->assertSame(['sin_fundamento' => 'error'], $this->hallazgos($sinFundamento));
        $this->assertSame([], $this->hallazgos($conFundamento));
    }

    #[Test]
    public function un_riesgo_sin_controles_es_advertencia(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->controles()->detach();

        $this->assertSame(['sin_controles' => 'advertencia'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function un_riesgo_sin_evaluacion_es_error(): void
    {
        $sinEvaluacion = $this->riesgoCompleto(['evaluacion' => null]);
        $deOtroMetodo = $this->riesgoCompleto(['evaluacion' => ['metodo' => 'ambiental', 'respuestas' => []]]);

        $this->assertSame(['sin_evaluacion' => 'error'], $this->hallazgos($sinEvaluacion));
        $this->assertSame(['sin_evaluacion' => 'error'], $this->hallazgos($deOtroMetodo));
    }

    #[Test]
    public function un_recalculo_validado_resuelve_la_falta_de_evaluacion(): void
    {
        $riesgo = $this->riesgoCompleto(['evaluacion' => null]);
        $this->proponer($riesgo, ['campos' => ['impacto' => 5, 'probabilidad' => 5, 'evaluacion' => self::EVALUACION_CLASICA]]);

        $this->assertSame(['sin_evaluacion' => 'en_curso'], $this->hallazgos($riesgo));
    }

    #[Test]
    public function un_riesgo_sin_area_es_un_error(): void
    {
        $riesgo = $this->riesgoCompleto();
        $riesgo->update(['area_id' => null]);

        $this->assertSame('error', $this->hallazgos($riesgo)['sin_area']);
    }

    #[Test]
    public function un_elemento_sin_responsable_es_advertencia(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id, 'user_id' => null]);
        $plan->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $plan->tareas()->attach($this->tarea()->id);

        $this->assertSame(['sin_responsable' => 'advertencia'], $this->hallazgos($plan));
    }

    #[Test]
    public function un_control_sin_cuestionario_es_error_y_sin_riesgos_advertencia(): void
    {
        $completo = Control::factory()->valorado(3)->create(['area_id' => $this->area->id]);
        $completo->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $this->assertSame([], $this->hallazgos($completo));

        // Mitigar 0 ya no se advierte (D-094): es lo que dio el cuestionario.
        $enCero = Control::factory()->valorado(8, operativo: false)->create(['area_id' => $this->area->id]);
        $this->assertSame(['sin_riesgos' => 'advertencia'], $this->hallazgos($enCero));

        // Uno de antes del cuestionario conserva su número, pero contestarlo es obligatorio (D-094).
        $viejo = Control::factory()->create(['area_id' => $this->area->id, 'mitigacion_default' => 4]);
        $viejo->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $this->assertSame(['sin_cuestionario' => 'error'], $this->hallazgos($viejo));
    }

    #[Test]
    public function un_control_sin_eje_es_error(): void
    {
        // D-060: sin eje cuenta como «ambos», pero el área tiene que definirlo.
        $control = Control::factory()->valorado(5)->sinEje()->create(['area_id' => $this->area->id]);
        $control->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);

        $this->assertSame(['sin_eje' => 'error'], $this->hallazgos($control));
    }

    #[Test]
    public function un_objetivo_sin_riesgos_es_error(): void
    {
        $objetivo = $this->objetivo();

        $this->assertSame(['sin_riesgos' => 'error'], $this->hallazgos($objetivo));

        $objetivo->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $this->assertSame([], $this->hallazgos($objetivo));
    }

    #[Test]
    public function un_objetivo_peis_sin_riesgos_no_tiene_hallazgos(): void
    {
        $this->assertSame([], $this->hallazgos($this->objetivo(['es_peis' => true])));
    }

    #[Test]
    public function un_plan_sin_riesgos_ni_tareas_es_advertencia_y_sin_valor_error(): void
    {
        $plan = PlanAccion::factory()->sinValorar()->create(['area_id' => $this->area->id]);

        $this->assertSame(['sin_riesgos' => 'advertencia', 'sin_tareas' => 'advertencia', 'sin_valor' => 'error'], $this->hallazgos($plan));
    }

    #[Test]
    public function un_plan_con_tareas_sin_fecha_es_error_y_con_vencidas_advertencia(): void
    {
        // D-091: la tarea no se revisa sola, sus problemas los marca su plan.
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id]);
        $plan->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $plan->tareas()->attach([
            $this->tarea()->id,
            $this->tarea(['nombre' => 'Sin fecha', 'fecha' => null])->id,
            $this->tarea(['nombre' => 'Atrasada', 'fecha' => now()->subDay(), 'porcentaje_avance' => 40])->id,
            $this->tarea(['nombre' => 'Terminada', 'fecha' => now()->subDay(), 'porcentaje_avance' => 100])->id,
        ]);

        $hallazgos = (new DetectorInconsistencias)->detectar(DetectorInconsistencias::consulta(PlanAccion::class)->findOrFail($plan->id));

        $this->assertSame([
            'tareas_sin_fecha' => ['error', '1 tarea sin fecha: «Sin fecha».'],
            'tareas_vencidas' => ['advertencia', '1 tarea vencida sin terminar: «Atrasada».'],
        ], collect($hallazgos)->mapWithKeys(fn ($h) => [$h['codigo'] => [$h['severidad'], $h['mensaje']]])->all());
    }

    #[Test]
    public function un_plan_cuyas_tareas_estan_todas_rechazadas_queda_sin_tareas(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id]);
        $plan->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $plan->tareas()->attach($this->tarea(['estado_id' => Estado::borrado()->id])->id);

        $this->assertSame(['sin_tareas' => 'advertencia'], $this->hallazgos($plan));
    }

    #[Test]
    public function las_tareas_borradas_no_cuentan_para_el_plan(): void
    {
        // Una rechazada sin fecha ni avance ya no es del plan: no lo marca.
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id]);
        $plan->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $plan->tareas()->attach([
            $this->tarea()->id,
            $this->tarea(['estado_id' => Estado::borrado()->id, 'fecha' => null])->id,
        ]);

        $this->assertSame([], $this->hallazgos($plan));
    }

    #[Test]
    public function una_fecha_propuesta_en_la_tarea_deja_al_plan_en_curso(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->area->id]);
        $plan->riesgos()->attach(Riesgo::factory()->create(['area_id' => $this->area->id])->id);
        $tarea = $this->tarea(['fecha' => null]);
        $plan->tareas()->attach($tarea->id);

        $this->assertSame(['tareas_sin_fecha' => 'error'], $this->hallazgos($plan));

        // En borrador no cuenta (D-024)...
        $this->proponer($tarea, ['diff' => ['campos' => ['fecha' => ['antes' => null, 'despues' => '2030-10-30']]]], 'borrador');
        $this->assertSame(['tareas_sin_fecha' => 'error'], $this->hallazgos($plan));

        // ...enviada a comité, sí.
        $this->proponer($tarea, ['diff' => ['campos' => ['fecha' => ['antes' => null, 'despues' => '2030-10-30']]]]);
        $this->assertSame(['tareas_sin_fecha' => 'en_curso'], $this->hallazgos($plan));
    }
}
