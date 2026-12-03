<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Sede;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Al asignar el área de un Riesgo, el usuario sólo puede elegir la propia y sus
 * descendientes: nunca hermanas ni primas. Ver User::idsAreasGestionables() y
 * RiesgoController::create/store/edit/update.
 */
#[Group('gestionriesgos-acceso')]
class RiesgoAreaLineaTest extends TestCase
{
    private Area $gerencia;

    private Area $subarea;

    private Area $hermana;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $raiz = Area::factory()->create(['nombre' => 'Comité']);
        $this->gerencia = Area::factory()->create(['nombre' => 'Gerencia Propia', 'area_id' => $raiz->id]);
        $this->subarea = Area::factory()->create(['nombre' => 'Sub-área Propia', 'area_id' => $this->gerencia->id]);
        $this->hermana = Area::factory()->create(['nombre' => 'Gerencia Hermana', 'area_id' => $raiz->id]);

        $this->usuario = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
    }

    private function datosWizard(array $overrides = []): array
    {
        return array_merge([
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => 'Riesgo de prueba',
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
            'probabilidad_respuestas' => [1 => 2, 2 => 1, 3 => 0, 4 => 1, 5 => 2],
            'impacto_respuestas' => [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 1, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0],
            'respuesta' => 'mitigar',
        ], $overrides);
    }

    #[Test]
    public function el_select_de_area_solo_ofrece_el_area_propia_y_sus_subareas(): void
    {
        $respuesta = $this->actingAs($this->usuario)->get(route('gestionriesgos.riesgos.create'));

        $respuesta->assertStatus(200);
        $respuesta->assertSee('Gerencia Propia');
        $respuesta->assertSee('Sub-área Propia');
        $respuesta->assertDontSee('Gerencia Hermana');
    }

    #[Test]
    public function se_puede_crear_un_riesgo_en_una_subarea_propia(): void
    {
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard(['area_id' => $this->subarea->id]));

        $respuesta->assertSessionHasNoErrors();
        $this->assertEquals($this->subarea->id, Riesgo::firstOrFail()->area_id);
    }

    #[Test]
    public function no_se_puede_crear_un_riesgo_en_un_area_hermana(): void
    {
        // Sólo alcanzable manipulando el form: el select ya no ofrece el área.
        // Lo corta authorize('create') en el store, antes de validar.
        $respuesta = $this->actingAs($this->usuario)
            ->post(route('gestionriesgos.riesgos.store'), $this->datosWizard(['area_id' => $this->hermana->id]));

        $respuesta->assertForbidden();
        $this->assertDatabaseCount('riesgos', 0, 'gestionriesgos');
    }

    #[Test]
    public function no_se_puede_mover_un_riesgo_a_un_area_hermana_al_editarlo(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create([
            'user_id' => $this->usuario->id,
            'area_id' => $this->gerencia->id,
        ]);

        $respuesta = $this->actingAs($this->usuario)->put(route('gestionriesgos.riesgos.update', $riesgo), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => $riesgo->nombre,
            'tipo_riesgo_id' => $riesgo->tipo_riesgo_id,
            'area_id' => $this->hermana->id,
        ]);

        $respuesta->assertSessionHasErrors('area_id');
        $this->assertEquals($this->gerencia->id, $riesgo->fresh()->area_id);
    }
}
