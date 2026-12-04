<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El responsable de un riesgo es el gerente de la gerencia de su área (D-077): se deriva, no se
 * guarda. `user_id` sigue siendo quien lo registró.
 */
#[Group('gestionriesgos-riesgos')]
class RiesgoResponsableTest extends TestCase
{
    private Area $administracion;

    private Area $sistemas;

    private Area $legales;

    private User $gerenteAdministracion;

    private User $coordinadorSistemas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        // Coordinación de Sistemas cuelga de la Gerencia de Administración y Finanzas.
        $this->administracion = Area::factory()->gerencia()->create(['nombre' => 'Gerencia de Administración y Finanzas']);
        $this->sistemas = Area::factory()->create(['nombre' => 'Coordinación de Sistemas', 'area_id' => $this->administracion->id]);
        $this->legales = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales']);

        $this->gerenteAdministracion = User::factory()->responsablePrimario()->create(['area_id' => $this->administracion->id]);
        $this->coordinadorSistemas = User::factory()->colaborador()->create(['area_id' => $this->sistemas->id]);
    }

    private function riesgo(Area $area): Riesgo
    {
        return Riesgo::factory()->aprobado()->create(['area_id' => $area->id, 'user_id' => $this->coordinadorSistemas->id]);
    }

    #[Test]
    public function el_responsable_de_un_riesgo_es_el_gerente_de_su_gerencia(): void
    {
        $riesgo = $this->riesgo($this->sistemas);

        $this->assertTrue($riesgo->responsable()->is($this->gerenteAdministracion));
        $this->assertTrue($riesgo->user->is($this->coordinadorSistemas));
        $this->assertTrue(Riesgo::responsablesPorArea([$riesgo])[$this->sistemas->id]->is($this->gerenteAdministracion));

        // Con responsable cargado en el organigrama, manda ése.
        $otro = User::factory()->responsablePrimario()->create(['area_id' => $this->administracion->id]);
        $this->administracion->update(['responsable_id' => $otro->id]);
        $this->assertTrue($riesgo->fresh()->responsable()->is($otro));
    }

    #[Test]
    public function si_el_riesgo_cambia_de_area_cambia_su_responsable(): void
    {
        $gerenteLegales = User::factory()->responsablePrimario()->create(['area_id' => $this->legales->id]);
        $riesgo = $this->riesgo($this->sistemas);

        $riesgo->update(['area_id' => $this->legales->id]);

        $this->assertTrue($riesgo->fresh()->responsable()->is($gerenteLegales));
    }

    #[Test]
    public function sin_gerente_definido_el_riesgo_queda_sin_responsable(): void
    {
        // Legales sin responsable en el organigrama ni responsable primario.
        $riesgo = $this->riesgo($this->legales);
        $this->assertNull($riesgo->responsable());

        // Con dos responsables primarios en la gerencia tampoco se sabe cuál es.
        User::factory()->responsablePrimario()->count(2)->create(['area_id' => $this->legales->id]);
        $this->assertNull($riesgo->fresh()->responsable());

        $this->assertNull(Riesgo::responsablesPorArea([$riesgo->fresh()])[$this->legales->id]);
    }

    #[Test]
    public function la_ficha_muestra_el_responsable_y_quien_lo_registro(): void
    {
        $riesgo = $this->riesgo($this->sistemas);

        $this->actingAs($this->gerenteAdministracion)->get(route('gestionriesgos.riesgos.show', $riesgo))
            ->assertOk()
            ->assertSeeInOrder(['Responsable', $this->gerenteAdministracion->realname, 'Registrado por', $this->coordinadorSistemas->realname]);
    }
}
