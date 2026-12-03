<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Sede;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `fundamento` es texto libre, obligatorio sólo cuando la respuesta al riesgo
 * exige justificarse (compartir, aceptar). Ver RespuestaRiesgo::exigenFundamento().
 */
#[Group('gestionriesgos-riesgos')]
class RiesgoFundamentoTest extends TestCase
{
    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);
        $this->usuario = User::factory()->responsablePrimario()->adminGestionRiesgos()->create(['area_id' => null]);
    }

    private function datosWizard(array $overrides = []): array
    {
        return array_merge([
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => 'Riesgo de prueba',
            'tipo_riesgo_id' => TipoRiesgo::factory()->create(['restringe_respuesta' => false])->id,
            'probabilidad_respuestas' => [1 => 2, 2 => 1, 3 => 0, 4 => 1, 5 => 2],
            'impacto_respuestas' => [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 1, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0],
            'area_id' => Area::firstOrCreate(['nombre' => 'Área de prueba'])->id,
        ], $overrides);
    }

    public static function respuestasQueExigenFundamento(): array
    {
        return [
            'compartir' => ['compartir'],
            'aceptar' => ['aceptar'],
        ];
    }

    #[Test]
    #[DataProvider('respuestasQueExigenFundamento')]
    public function no_se_puede_crear_un_riesgo_sin_fundamento_si_la_respuesta_lo_exige(string $respuestaRiesgo): void
    {
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard(['respuesta' => $respuestaRiesgo]));

        $respuesta->assertSessionHasErrors('fundamento');
        $this->assertDatabaseCount('riesgos', 0, 'gestionriesgos');
    }

    #[Test]
    #[DataProvider('respuestasQueExigenFundamento')]
    public function se_crea_el_riesgo_con_fundamento_si_la_respuesta_lo_exige(string $respuestaRiesgo): void
    {
        $respuesta = $this->actingAs($this->usuario)->post(route('gestionriesgos.riesgos.store'), $this->datosWizard([
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'respuesta' => $respuestaRiesgo,
            'fundamento' => 'El costo de mitigarlo supera al impacto esperado.',
        ]));

        $respuesta->assertSessionHasNoErrors();
        $this->assertEquals('El costo de mitigarlo supera al impacto esperado.', Riesgo::firstOrFail()->fundamento);
    }

    #[Test]
    public function mitigar_no_exige_fundamento(): void
    {
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard(['respuesta' => 'mitigar']));

        $respuesta->assertSessionHasNoErrors();
        $this->assertNull(Riesgo::firstOrFail()->fundamento);
    }

    #[Test]
    public function evitar_no_exige_fundamento(): void
    {
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard(['respuesta' => 'evitar']));

        $respuesta->assertSessionHasNoErrors();
        $this->assertNull(Riesgo::firstOrFail()->fundamento);
    }

    #[Test]
    public function no_se_puede_crear_un_riesgo_sin_elegir_respuesta(): void
    {
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard());

        $respuesta->assertSessionHasErrors('respuesta');
        $this->assertDatabaseCount('riesgos', 0, 'gestionriesgos');
    }

    #[Test]
    public function no_se_puede_editar_un_riesgo_dejando_sin_fundamento_una_respuesta_que_lo_exige(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create([
            'user_id' => $this->usuario->id,
            'respuesta' => RespuestaRiesgo::Mitigar,
        ]);

        $respuesta = $this->actingAs($this->usuario)->put(route('gestionriesgos.riesgos.update', $riesgo), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => $riesgo->nombre,
            'tipo_riesgo_id' => $riesgo->tipo_riesgo_id,
            'respuesta' => 'aceptar',
        ]);

        $respuesta->assertSessionHasErrors('fundamento');
        $this->assertEquals(RespuestaRiesgo::Mitigar, $riesgo->fresh()->respuesta);
    }

    #[Test]
    public function el_fundamento_queda_registrado_en_el_historial_al_editarlo(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create([
            'user_id' => $this->usuario->id,
            'respuesta' => RespuestaRiesgo::Aceptar,
            'fundamento' => 'Fundamento viejo',
            'area_id' => Area::firstOrCreate(['nombre' => 'Área de prueba'])->id,
        ]);

        $this->actingAs($this->usuario)->put(route('gestionriesgos.riesgos.update', $riesgo), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => $riesgo->nombre,
            'tipo_riesgo_id' => $riesgo->tipo_riesgo_id,
            'area_id' => $riesgo->area_id,
            'respuesta' => 'aceptar',
            'fundamento' => 'Fundamento nuevo',
        ]);

        $this->assertEquals('Fundamento nuevo', $riesgo->fresh()->fundamento);
        $diff = $riesgo->actualizaciones()->latest('id')->first()->data['diff']['campos'];
        $this->assertEquals('Fundamento viejo', $diff['fundamento']['antes']);
        $this->assertEquals('Fundamento nuevo', $diff['fundamento']['despues']);
    }
}
