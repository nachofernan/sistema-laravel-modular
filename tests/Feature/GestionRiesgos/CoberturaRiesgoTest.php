<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Advertencia de cobertura de la ficha del riesgo (D-081), sobre el nivel residual:
 * crítico sin plan o con un plan que termina en más de 6 meses; moderado sin plan o
 * con un plan que termina en más de un año. Un bajo nunca avisa.
 */
#[Group('gestionriesgos-riesgos')]
class CoberturaRiesgoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
    }

    /**
     * Riesgo de $valor total (sin mitigar: el plan va validado, no aprobado, así no baja el
     * residual) y su plan según $plan: null = sin plan; un número = la última tarea pendiente
     * vence en esa cantidad de meses; 'sin_tareas', 'sin_fecha' (pendientes sin fecha) o
     * 'terminado' (todas al 100%).
     */
    private function riesgo(int $valor, int|string|null $plan, string $estadoPlan = 'validado'): Riesgo
    {
        $riesgo = Riesgo::factory()->create(['impacto' => intdiv($valor, 2), 'probabilidad' => $valor - intdiv($valor, 2)]);

        if ($plan !== null) {
            $planAccion = PlanAccion::factory()->create(['nombre' => 'Plan de prueba', 'estado_id' => Estado::where('nombre', $estadoPlan)->value('id')]);
            $tarea = fn (array $atributos) => Tarea::factory()->create($atributos + ['porcentaje_avance' => 0, 'estado_id' => Estado::aprobado()->id])->id;
            $tareas = match (true) {
                is_int($plan) => [$tarea(['fecha' => now()->addMonth()]), $tarea(['fecha' => now()->addMonths($plan)])],
                $plan === 'sin_fecha' => [$tarea(['fecha' => null])],
                $plan === 'terminado' => [$tarea(['fecha' => now()->subMonth(), 'porcentaje_avance' => 100])],
                default => [],
            };
            $planAccion->tareas()->attach($tareas);
            $riesgo->planesAccion()->attach($planAccion->id);
        }

        return Riesgo::with(['controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])->find($riesgo->id);
    }

    #[Test]
    public function la_advertencia_de_cobertura_sigue_el_nivel_y_el_plazo_del_plan(): void
    {
        // [valor total, plan (ver riesgo()), estado del plan, texto esperado (null = sin aviso)]
        $casos = [
            'crítico sin plan' => [16, null, 'validado', 'Riesgo crítico sin plan de acción'],
            'crítico, plan a 5 meses' => [16, 5, 'validado', null],
            'crítico, plan a 8 meses' => [16, 8, 'validado', 'Riesgo crítico con un plan que termina en más de 6 meses'],
            'crítico, plan solo en borrador' => [16, 2, 'borrador', 'Riesgo crítico sin plan de acción'],
            'crítico, plan sin tareas' => [16, 'sin_tareas', 'validado', 'Riesgo crítico con un plan sin fecha de finalización'],
            'crítico, plan con tareas sin fecha' => [16, 'sin_fecha', 'validado', 'Riesgo crítico con un plan sin fecha de finalización'],
            'crítico, plan terminado' => [16, 'terminado', 'validado', 'Riesgo crítico con su plan ya terminado'],
            'moderado sin plan' => [12, null, 'validado', 'Riesgo moderado sin plan de acción'],
            'moderado, plan a 8 meses' => [12, 8, 'validado', null],
            'moderado, plan a 14 meses' => [12, 14, 'validado', 'Riesgo moderado con un plan que termina en más de un año'],
            'bajo sin plan' => [6, null, 'validado', null],
        ];

        foreach ($casos as $caso => [$valor, $meses, $estadoPlan, $esperado]) {
            $aviso = $this->riesgo($valor, $meses, $estadoPlan)->advertenciaCobertura();

            if ($esperado === null) {
                $this->assertNull($aviso, $caso);
            } else {
                $this->assertStringStartsWith($esperado, (string) $aviso, $caso);
            }
        }
    }

    #[Test]
    public function un_plan_terminado_que_deja_bajo_el_gestionado_no_avisa(): void
    {
        // Residual crítico (los planes no lo bajan, D-088), pero el plan aprobado y terminado
        // deja el gestionado bajo: ya no hace falta otro plan.
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]);
        $plan = PlanAccion::factory()->valorado(8, 8)->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach(Tarea::factory()->create(['fecha' => now()->subMonth(), 'porcentaje_avance' => 100, 'estado_id' => Estado::aprobado()->id]));
        $riesgo->planesAccion()->attach($plan->id);

        $riesgo = Riesgo::with(['controles.estado', 'planesAccion.estado', 'planesAccion.tareas.estado'])->find($riesgo->id);
        $this->assertSame('critico', $riesgo->clasificacion_residual['etiqueta']);
        $this->assertSame('bajo', $riesgo->clasificacion_gestionado['etiqueta']);
        $this->assertNull($riesgo->advertenciaCobertura());
    }

    #[Test]
    public function la_advertencia_nombra_el_plan_y_su_fecha_de_finalizacion(): void
    {
        $riesgo = $this->riesgo(16, 8);

        $this->assertStringContainsString('«Plan de prueba» termina el '.now()->addMonths(8)->format('d/m/Y'), $riesgo->advertenciaCobertura());
    }
}
