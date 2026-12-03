<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Sede;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use App\Policies\GestionRiesgos\ActualizacionPolicy;
use App\Policies\GestionRiesgos\RiesgoPolicy;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El riesgo pertenece sólo a su area_id, como el resto de las entidades (se
 * eliminó la multigerencia, ver DECISIONES). Cubre que el acceso salga de la
 * jerarquía sobre area_id: el creador en una sub-área y su gerente lo gestionan,
 * otra gerencia no, y una propuesta la resuelve un solo gerente, sin votos.
 */
#[Group('gestionriesgos-acceso')]
class RiesgoAccesoPorAreaTest extends TestCase
{
    private Area $gerencia;

    private Area $subarea;

    private Area $otraGerencia;

    private User $empleado;

    private User $gerente;

    private User $gerenteAjeno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $this->subarea = Area::factory()->create(['nombre' => 'Sistemas', 'area_id' => $this->gerencia->id]);
        $this->otraGerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);

        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->subarea->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->gerenteAjeno = User::factory()->responsablePrimario()->create(['area_id' => $this->otraGerencia->id]);
    }

    private function riesgo(string $estado = 'borrador', ?Area $area = null): Riesgo
    {
        return Riesgo::factory()->{$estado}()->create([
            'area_id' => ($area ?? $this->subarea)->id,
            'user_id' => $this->empleado->id,
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
        ])->load('estado');
    }

    #[Test]
    public function el_empleado_creador_en_una_subarea_ve_y_edita_su_borrador(): void
    {
        $riesgo = $this->riesgo();
        $policy = new RiesgoPolicy;

        $this->assertTrue($policy->view($this->empleado, $riesgo));
        $this->assertTrue($policy->update($this->empleado, $riesgo));
        $this->assertTrue(Riesgo::visiblePara($this->empleado)->whereKey($riesgo->id)->exists());
        $this->actingAs($this->empleado)->get(route('gestionriesgos.riesgos.show', $riesgo))->assertOk();
    }

    #[Test]
    public function el_gerente_gestiona_y_valida_el_borrador_de_su_subarea(): void
    {
        $riesgo = $this->riesgo();
        $policy = new RiesgoPolicy;

        $this->assertTrue($policy->update($this->gerente, $riesgo));
        $this->assertTrue($policy->validar($this->gerente, $riesgo));
        $this->assertTrue($policy->rechazar($this->gerente, $riesgo));
        $this->assertTrue(Riesgo::visiblePara($this->gerente)->whereKey($riesgo->id)->exists());
    }

    #[Test]
    public function el_gerente_de_otra_gerencia_no_ve_ni_valida_el_borrador(): void
    {
        $riesgo = $this->riesgo();
        $policy = new RiesgoPolicy;

        $this->assertFalse($policy->view($this->gerenteAjeno, $riesgo));
        $this->assertFalse($policy->validar($this->gerenteAjeno, $riesgo));
        $this->assertFalse(Riesgo::visiblePara($this->gerenteAjeno)->whereKey($riesgo->id)->exists());

        $this->actingAs($this->gerenteAjeno)->get(route('gestionriesgos.riesgos.show', $riesgo))->assertForbidden();
        $this->actingAs($this->gerenteAjeno)->put(route('gestionriesgos.riesgos.update', $riesgo), [
            'sedes' => Sede::pluck('id')->all(),
            'dimensiones' => [Dimension::value('id')],
            'nombre' => 'Intento ajeno',
            'tipo_riesgo_id' => $riesgo->tipo_riesgo_id,
            'area_id' => $this->otraGerencia->id,
            'respuesta' => 'mitigar',
        ])->assertForbidden();
        $this->actingAs($this->gerenteAjeno)->post(route('gestionriesgos.riesgos.validar', $riesgo))->assertForbidden();
    }

    #[Test]
    public function mover_el_area_de_un_borrador_mueve_el_acceso(): void
    {
        $gerenteMovido = User::factory()->responsablePrimario()->create(['area_id' => $this->otraGerencia->id]);
        $riesgo = $this->riesgo();

        $riesgo->update(['area_id' => $this->otraGerencia->id]);
        $riesgo->refresh()->load('estado');

        $policy = new RiesgoPolicy;
        $this->assertTrue($policy->update($gerenteMovido, $riesgo));
        $this->assertFalse($policy->update($this->gerente, $riesgo));
        $this->assertFalse($policy->update($this->empleado, $riesgo));
    }

    #[Test]
    public function una_propuesta_sobre_un_riesgo_validado_se_aplica_con_la_validacion_de_su_gerente(): void
    {
        $riesgo = $this->riesgo('validado');

        $propuesta = Actualizacion::registrarCambioCampos($riesgo, $this->empleado, 'Cambio de nombre', ['nombre' => 'Nombre propuesto']);
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertNotSame('Nombre propuesto', $riesgo->fresh()->nombre);

        $policy = new ActualizacionPolicy;
        $this->assertFalse($policy->validar($this->gerenteAjeno, $propuesta));
        $this->assertTrue($policy->validar($this->gerente, $propuesta));

        $propuesta->marcarValidada($this->gerente);

        $this->assertSame('Nombre propuesto', $riesgo->fresh()->nombre);
    }
}
