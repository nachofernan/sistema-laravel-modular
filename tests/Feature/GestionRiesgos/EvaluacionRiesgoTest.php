<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Sede;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use App\Services\GestionRiesgos\EvaluacionRiesgo;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El riesgo guarda las respuestas vigentes de su wizard (D-042): el alta y el
 * recálculo las dejan en `evaluacion`, fuera de borrador cambian sólo por el
 * ciclo de propuestas aunque el número no se mueva, y los riesgos existentes
 * se completan desde su historial.
 */
#[Group('gestionriesgos-riesgos')]
class EvaluacionRiesgoTest extends TestCase
{
    private const PROBABILIDAD = [1 => 2, 2 => 1, 3 => 0, 4 => 1, 5 => 2]; // 6

    private const IMPACTO = [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 1, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0]; // 3

    private Area $gerencia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia A']);
    }

    private function evaluacion(array $probabilidad = self::PROBABILIDAD, array $impacto = self::IMPACTO): array
    {
        return ['metodo' => 'clasica', 'respuestas' => ['probabilidad' => $probabilidad, 'impacto' => $impacto]];
    }

    private function recalcular(User $user, Riesgo $riesgo, array $probabilidad, array $impacto)
    {
        return $this->actingAs($user)->post(route('gestionriesgos.riesgos.recalcular.store', $riesgo), [
            'probabilidad_respuestas' => $probabilidad,
            'impacto_respuestas' => $impacto,
        ]);
    }

    #[Test]
    public function el_alta_guarda_la_evaluacion_y_calcula_con_ella(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($gerente)->post(route('gestionriesgos.riesgos.store'), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => 'Riesgo de prueba',
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
            'probabilidad_respuestas' => self::PROBABILIDAD,
            'impacto_respuestas' => self::IMPACTO,
            'respuesta' => 'mitigar',
            'area_id' => $this->gerencia->id,
        ])->assertSessionHasNoErrors();

        $riesgo = Riesgo::sole();
        $this->assertEquals($this->evaluacion(), $riesgo->evaluacion);
        $this->assertEquals(6, $riesgo->probabilidad);
        $this->assertEquals(3, $riesgo->impacto);
    }

    #[Test]
    public function el_recalculo_en_borrador_reemplaza_la_evaluacion(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->borrador()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);
        $nuevaProbabilidad = [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2];

        $this->recalcular($gerente, $riesgo, $nuevaProbabilidad, self::IMPACTO);

        $riesgo->refresh();
        $this->assertEquals(10, $riesgo->probabilidad);
        $this->assertEquals($this->evaluacion($nuevaProbabilidad), $riesgo->evaluacion);
    }

    #[Test]
    public function un_riesgo_con_todas_las_respuestas_en_cero_nace_con_uno_y_uno(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $ceros = fn (int $n) => array_fill(1, $n, 0);

        $this->actingAs($gerente)->post(route('gestionriesgos.riesgos.store'), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => 'Riesgo mínimo',
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
            'probabilidad_respuestas' => $ceros(5),
            'impacto_respuestas' => $ceros(10),
            'respuesta' => 'mitigar',
            'area_id' => $this->gerencia->id,
        ])->assertSessionHasNoErrors();

        $riesgo = Riesgo::sole();
        $this->assertSame(1, $riesgo->probabilidad);
        $this->assertSame(1, $riesgo->impacto);
        // El primer punto es "gratis": con una respuesta que suma 1, el eje sigue en 1.
        $this->assertSame(['probabilidad' => 1, 'impacto' => 1], EvaluacionRiesgo::calcular($this->evaluacion([1 => 1] + $ceros(5), [1 => 1] + $ceros(10))));
    }

    #[Test]
    public function el_recalculo_tampoco_baja_de_uno_por_eje(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->borrador()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);

        $this->recalcular($gerente, $riesgo, array_fill(1, 5, 0), array_fill(1, 10, 0))->assertSessionHasNoErrors();

        $riesgo->refresh();
        $this->assertSame(1, $riesgo->probabilidad);
        $this->assertSame(1, $riesgo->impacto);
    }

    #[Test]
    public function el_wizard_de_recalculo_arranca_con_las_respuestas_vigentes(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->borrador()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);

        $this->actingAs($gerente)->get(route('gestionriesgos.riesgos.recalcular', $riesgo))
            ->assertOk()
            ->assertViewHas('respuestas', $this->evaluacion()['respuestas']);
    }

    #[Test]
    public function un_recalculo_que_solo_cambia_respuestas_queda_como_propuesta(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->validado()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);
        // Sube una pregunta y baja otra: la probabilidad sigue en 6.
        $mismoNumero = [1 => 1, 2 => 2, 3 => 0, 4 => 1, 5 => 2];

        $this->recalcular($empleado, $riesgo, $mismoNumero, self::IMPACTO);

        $this->assertEquals($this->evaluacion(), $riesgo->fresh()->evaluacion);
        $propuesta = $riesgo->actualizaciones()->latest('id')->firstOrFail();
        $this->assertEquals('cambio', $propuesta->data['tipo']);
        $this->assertEquals('borrador', $propuesta->estado->nombre);
        $this->assertEquals(['evaluacion'], array_keys($propuesta->data['diff']['campos']));
        $this->assertSame('Respuestas del cuestionario', $propuesta->diffLegible()['campos'][0]['etiqueta']);
        $this->assertSame('Prob. 6 · Imp. 3', $propuesta->diffLegible()['campos'][0]['despues']);
    }

    #[Test]
    public function el_diff_de_un_recalculo_nombra_la_pregunta_que_cambio(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->validado()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);
        // Pregunta 1 de 2 a 1, pregunta 2 de 1 a 2; el impacto no se toca.
        $this->recalcular($empleado, $riesgo, [1 => 1, 2 => 2, 3 => 0, 4 => 1, 5 => 2], self::IMPACTO);

        $detalle = $riesgo->actualizaciones()->latest('id')->firstOrFail()->diffLegible()['campos'][0]['detalle'];

        $this->assertSame([
            'Probabilidad · ¿Este riesgo ya ocurrió en el pasado en esta área o similares?: Ha ocurrido varias veces → Ocurrió hace poco',
            'Probabilidad · ¿Existen condiciones actuales que favorezcan que ocurra?: Algunas condiciones → Muchas condiciones',
        ], $detalle);
    }

    #[Test]
    public function la_propuesta_de_recalculo_aplica_la_evaluacion_recien_al_aprobarse(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->validado()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);
        $nuevoImpacto = [1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 0, 6 => 1, 7 => 1, 8 => 1, 9 => 0, 10 => 0];

        $this->recalcular($empleado, $riesgo, self::PROBABILIDAD, $nuevoImpacto);
        $this->assertEquals(3, $riesgo->fresh()->impacto);

        // El riesgo está validado: validar la propuesta la aplica en el acto.
        $riesgo->actualizaciones()->latest('id')->firstOrFail()->marcarValidada($gerente);

        $riesgo->refresh();
        $this->assertEquals(6, $riesgo->impacto);
        $this->assertEquals($this->evaluacion(self::PROBABILIDAD, $nuevoImpacto), $riesgo->evaluacion);
    }

    #[Test]
    public function el_backfill_toma_las_respuestas_del_ultimo_recalculo_aplicado(): void
    {
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'probabilidad' => 10, 'impacto' => 3]);
        $usuario = User::factory()->adminGestionRiesgos()->create();
        $registrar = fn (array $data, string $estado) => $riesgo->actualizaciones()->create([
            'user_id' => $usuario->id, 'mensaje' => 'x', 'estado_id' => Estado::where('nombre', $estado)->value('id'), 'data' => $data,
        ]);
        $todoDos = [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2];

        $registrar(['tipo' => 'creacion', 'respuestas' => ['probabilidad' => self::PROBABILIDAD, 'impacto' => self::IMPACTO]], 'aprobado');
        $registrar(['tipo' => 'cambio', 'activated_by' => 'Gerente', 'respuestas' => ['probabilidad' => $todoDos, 'impacto' => self::IMPACTO]], 'validado');
        // La última es una propuesta pendiente: no cuenta.
        $registrar(['tipo' => 'cambio', 'respuestas' => ['probabilidad' => self::PROBABILIDAD, 'impacto' => $todoDos]], 'borrador');

        $this->assertEquals(
            $this->evaluacion($todoDos, self::IMPACTO),
            EvaluacionRiesgo::desdeHistorial($riesgo->id, 3, 10),
        );
    }

    #[Test]
    public function el_backfill_descarta_respuestas_que_no_explican_el_numero(): void
    {
        // Las respuestas suman 6/3, pero el número quedó en 9/9 (editado a mano con D-015).
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'probabilidad' => 9, 'impacto' => 9]);
        $riesgo->actualizaciones()->create([
            'user_id' => User::factory()->adminGestionRiesgos()->create()->id, 'mensaje' => 'x', 'estado_id' => Estado::borrador()->id,
            'data' => ['tipo' => 'creacion', 'respuestas' => ['probabilidad' => self::PROBABILIDAD, 'impacto' => self::IMPACTO]],
        ]);

        $this->assertNull(EvaluacionRiesgo::desdeHistorial($riesgo->id, 9, 9));
    }

    #[Test]
    public function el_impacto_clasico_exige_las_diez_respuestas(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->borrador()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);

        // El cuestionario anterior (5 respuestas de 0-2) ya no alcanza (D-045).
        $this->recalcular($gerente, $riesgo, self::PROBABILIDAD, [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2])
            ->assertSessionHasErrors('impacto_respuestas');

        $this->assertEquals(3, $riesgo->fresh()->impacto);
    }

    #[Test]
    public function el_impacto_clasico_solo_acepta_si_o_no(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $riesgo = Riesgo::factory()->borrador()->create([
            'area_id' => $this->gerencia->id, 'probabilidad' => 6, 'impacto' => 3, 'evaluacion' => $this->evaluacion(),
        ]);
        $conUnDos = array_replace(array_fill(1, 10, 1), [1 => 2]);

        $this->recalcular($gerente, $riesgo, self::PROBABILIDAD, $conUnDos)
            ->assertSessionHasErrors('impacto_respuestas.1');

        $this->assertEquals(3, $riesgo->fresh()->impacto);
    }
}
