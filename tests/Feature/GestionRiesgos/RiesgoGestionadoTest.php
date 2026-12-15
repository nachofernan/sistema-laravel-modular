<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Riesgo\Show\GestionControles;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionPlanes;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-088: tres escalones de valor. Inherente (impacto + probabilidad), residual
 * (menos los controles aprobados, por eje; «ambos» mitiga la mitad hacia abajo en
 * cada eje) y gestionado (menos los planes aprobados, por eje, sobre lo que
 * dejaron los controles y en proporción a su avance).
 */
#[Group('gestionriesgos-valor')]
class RiesgoGestionadoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
    }

    private function control(?string $eje, int $valor, string $estado = 'aprobado'): Control
    {
        return Control::factory()->create([
            'eje' => $eje,
            'mitigacion_default' => $valor,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ]);
    }

    private function plan(int $impacto, int $probabilidad, int $avance = 100, string $estado = 'aprobado'): PlanAccion
    {
        $plan = PlanAccion::factory()->valorado($impacto, $probabilidad)->create(['estado_id' => Estado::where('nombre', $estado)->value('id')]);
        $plan->tareas()->attach(Tarea::factory()->create([
            'porcentaje_avance' => $avance,
            'estado_id' => Estado::aprobado()->id,
        ]));

        return $plan;
    }

    #[Test]
    public function el_residual_solo_descuenta_controles_y_el_gestionado_suma_los_planes()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]); // inherente 12
        $riesgo->controles()->attach($this->control('impacto', 3));
        $riesgo->planesAccion()->attach($this->plan(0, 4));

        $riesgo = $riesgo->fresh();
        $this->assertSame(12, $riesgo->valor_total);
        $this->assertSame(3, $riesgo->mitigacion_controles);
        $this->assertSame(9, $riesgo->valor_residual);   // el plan no lo toca
        $this->assertSame(4, $riesgo->mitigacion_planes);
        $this->assertSame(5, $riesgo->valor_gestionado);
    }

    #[Test]
    public function un_control_de_ambos_mitiga_la_mitad_hacia_abajo_en_cada_eje()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]);
        $riesgo->controles()->attach($this->control('ambos', 5)); // 2 y 2

        $riesgo = $riesgo->fresh();
        $this->assertSame(['impacto' => 2, 'probabilidad' => 2], $riesgo->desgloseEjes()['controles']);
        $this->assertSame(8, $riesgo->valor_residual);

        // Uno sin eje (los de antes) cuenta como ambos; el floor es por control: 3 → 1 y 1.
        $riesgo->controles()->attach($this->control(null, 3));
        $riesgo = $riesgo->fresh();
        $this->assertSame(['impacto' => 3, 'probabilidad' => 3], $riesgo->desgloseEjes()['controles']);
        $this->assertSame(6, $riesgo->valor_residual);

        // La mitad tiene tope en cada eje: en un riesgo 1/9, un ambos de 8 baja 1 y 4.
        $chico = Riesgo::factory()->create(['impacto' => 1, 'probabilidad' => 9]);
        $chico->controles()->attach($this->control('ambos', 8));
        $this->assertSame(5, $chico->fresh()->valor_residual);
    }

    #[Test]
    public function los_planes_mitigan_sobre_lo_que_dejaron_los_controles_en_cada_eje()
    {
        // El ejemplo de D-088: controles 5/2, plan al 50% de 4/4 → 2/2, topeado a 1/2.
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]);
        $riesgo->controles()->attach([$this->control('impacto', 3)->id, $this->control('ambos', 5)->id]);
        $riesgo->planesAccion()->attach($this->plan(4, 4, avance: 50));

        $riesgo = $riesgo->fresh();
        $this->assertSame(['impacto' => 5, 'probabilidad' => 2], $riesgo->desgloseEjes()['controles']);
        $this->assertSame(['impacto' => 1, 'probabilidad' => 2], $riesgo->desgloseEjes()['planes']);
        $this->assertSame(5, $riesgo->valor_residual);
        $this->assertSame(2, $riesgo->valor_gestionado);
    }

    #[Test]
    public function sin_plan_el_gestionado_es_igual_al_residual()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 5, 'probabilidad' => 4]);
        $riesgo->controles()->attach($this->control('probabilidad', 2));

        $riesgo = $riesgo->fresh();
        $this->assertSame(0, $riesgo->mitigacion_planes);
        $this->assertSame(7, $riesgo->valor_residual);
        $this->assertSame(7, $riesgo->valor_gestionado);
    }

    #[Test]
    public function un_plan_al_50_baja_el_gestionado_en_proporcion()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]);
        $riesgo->planesAccion()->attach($this->plan(6, 2, avance: 50)); // 3 y 1

        $riesgo = $riesgo->fresh();
        $this->assertSame(16, $riesgo->valor_residual);
        $this->assertSame(12, $riesgo->valor_gestionado);
    }

    #[Test]
    public function un_plan_no_aprobado_no_mueve_el_gestionado()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 8, 'probabilidad' => 8]);
        $riesgo->planesAccion()->attach($this->plan(4, 4, estado: 'validado'));

        $this->assertSame(16, $riesgo->fresh()->valor_gestionado);
    }

    #[Test]
    public function el_gestionado_nunca_baja_de_uno()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 3, 'probabilidad' => 3]);
        $riesgo->controles()->attach($this->control('impacto', 3));
        $riesgo->planesAccion()->attach($this->plan(6, 6));

        $riesgo = $riesgo->fresh();
        $this->assertSame(3, $riesgo->valor_residual);
        $this->assertSame(1, $riesgo->valor_gestionado);
        $this->assertTrue($riesgo->gestionado_en_piso);
        $this->assertFalse($riesgo->residual_en_piso);
    }

    #[Test]
    public function lo_que_muestra_un_plan_por_riesgo_respeta_lo_que_dejaron_los_controles()
    {
        // 6 / 6 con un control de impacto de 5: un plan de 4 de impacto sólo puede bajar 1.
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]);
        $riesgo->controles()->attach($this->control('impacto', 5));

        $riesgo = $riesgo->fresh();
        $this->assertSame(1, $riesgo->mitigacionPorEjes([['impacto' => 4, 'probabilidad' => 0]]));
        $this->assertSame(3, $riesgo->mitigacionPorEjes([['impacto' => 4, 'probabilidad' => 2]]));
    }

    #[Test]
    public function la_preview_de_controles_emite_residual_y_gestionado()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]);
        $riesgo->planesAccion()->attach($this->plan(4, 0)); // con el control de 5 de impacto, sólo queda 1
        $control = $this->control('impacto', 5);

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $control->id)
            ->assertDispatched('residual-actualizado', residual: 7, gestionado: 6);

        $riesgo->controles()->attach($control);
        $riesgo = $riesgo->fresh();
        $this->assertSame(7, $riesgo->valor_residual);
        $this->assertSame(6, $riesgo->valor_gestionado);
    }

    #[Test]
    public function la_preview_de_planes_solo_mueve_el_gestionado()
    {
        $riesgo = Riesgo::factory()->create(['impacto' => 6, 'probabilidad' => 6]);
        $riesgo->controles()->attach($this->control('probabilidad', 4));
        $plan = $this->plan(0, 4); // quedan 2 de probabilidad

        Livewire::actingAs(User::factory()->adminGestionRiesgos()->create())
            ->test(GestionPlanes::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $plan->id)
            ->assertDispatched('residual-actualizado', residual: 8, gestionado: 6);

        $riesgo->planesAccion()->attach($plan);
        $riesgo = $riesgo->fresh();
        $this->assertSame(8, $riesgo->valor_residual);
        $this->assertSame(6, $riesgo->valor_gestionado);
    }
}
