<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\PlanAccion\Show\RiesgosPlan;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-071: los riesgos de un plan también se asocian y se quitan desde el plan.
 * Cada alta o baja es un cambio del riesgo: pide `proponerPlanes` sobre el
 * riesgo, en borrador se asocia directo y si no queda una propuesta en su
 * historial. Un riesgo a mitigar no se queda sin plan que respalde su estado.
 */
#[Group('gestionriesgos-planes')]
class RiesgosPlanTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private PlanAccion $plan;

    private TipoRiesgo $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->tipo = TipoRiesgo::factory()->create(['es_integridad' => false]);
        $this->plan = $this->plan();
    }

    private function plan(string $estado = 'aprobado', ?Area $area = null): PlanAccion
    {
        return PlanAccion::factory()->create([
            'area_id' => ($area ?? $this->gerencia)->id,
            'user_id' => $this->gerente->id,
            'estado_id' => Estado::{$estado}()->id,
        ]);
    }

    private function riesgo(string $estado = 'borrador', ?Area $area = null, ?TipoRiesgo $tipo = null, array $atributos = []): Riesgo
    {
        return Riesgo::factory()->create([
            'area_id' => ($area ?? $this->gerencia)->id,
            'tipo_riesgo_id' => ($tipo ?? $this->tipo)->id,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ] + $atributos);
    }

    private function componente(?User $user = null)
    {
        return Livewire::actingAs($user ?? $this->gerente)->test(RiesgosPlan::class, ['plan' => $this->plan]);
    }

    #[Test]
    public function un_plan_agrega_un_riesgo_en_borrador(): void
    {
        $riesgo = $this->riesgo();

        $componente = $this->componente()->call('abrirModal');
        $this->assertContains($riesgo->id, $componente->viewData('resultados')->pluck('id')->all());

        $componente->call('agregar', $riesgo->id)->assertSet('error', '');

        $this->assertTrue($riesgo->planesAccion()->whereKey($this->plan->id)->exists());
        $this->assertTrue($riesgo->actualizaciones()->where('mensaje', 'Planes de acción asociados')->exists());
    }

    #[Test]
    public function un_plan_propone_agregar_un_riesgo_validado(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $riesgo = $this->riesgo('validado');

        $this->componente($empleado)->call('agregar', $riesgo->id)->assertSet('error', '');

        // Queda como propuesta en el historial del riesgo, no se asocia todavía.
        $this->assertFalse($riesgo->planesAccion()->whereKey($this->plan->id)->exists());
        $propuesta = $riesgo->actualizaciones()->propuestasPendientes('planesAccion')->sole();
        $this->assertSame($this->plan->id, $propuesta->data['diff']['relaciones']['planesAccion']['agrega'][0]['id']);

        // La propuesta se ve en el plan y no se puede volver a proponer mientras esté pendiente.
        $componente = $this->componente($empleado);
        $this->assertSame([$propuesta->id], $componente->viewData('propuestas')->pluck('id')->all());
        $componente->call('agregar', $riesgo->id)
            ->assertSet('error', "El riesgo «{$riesgo->nombre}» ya tiene una propuesta pendiente con este plan.");
        $this->assertSame(1, $riesgo->actualizaciones()->propuestasPendientes('planesAccion')->count());
    }

    #[Test]
    public function no_se_asocia_un_riesgo_de_otra_gerencia_desde_el_plan(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $ajeno = $this->riesgo('aprobado', $otra);

        $componente = $this->componente()->call('abrirModal')->set('filtroArea', null);
        $this->assertNotContains($ajeno->id, $componente->viewData('resultados')->pluck('id')->all());

        $this->componente()->call('agregar', $ajeno->id)->assertForbidden();
        $this->assertFalse($ajeno->planesAccion()->exists());
    }

    #[Test]
    public function el_oficial_propone_asociar_un_riesgo_de_integridad_desde_el_plan(): void
    {
        $integridad = Area::factory()->gerencia()->create(['nombre' => 'Coordinación de Integridad']);
        $oficial = User::factory()->oficialCumplimiento()->create(['area_id' => $integridad->id]);
        $this->plan = $this->plan('validado', $integridad);
        $corrupcion = TipoRiesgo::factory()->create(['es_integridad' => true]);
        $deCorrupcion = $this->riesgo('validado', tipo: $corrupcion);
        $comun = $this->riesgo('validado');

        $resultados = $this->componente($oficial)->call('abrirModal')->set('filtroArea', null)
            ->viewData('resultados')->pluck('id')->all();
        $this->assertContains($deCorrupcion->id, $resultados);
        $this->assertNotContains($comun->id, $resultados);

        $this->componente($oficial)->call('agregar', $deCorrupcion->id)->assertSet('error', '');
        $this->assertFalse($deCorrupcion->planesAccion()->exists());
        $this->assertSame(1, $deCorrupcion->actualizaciones()->propuestasPendientes('planesAccion')->count());

        $this->componente($oficial)->call('agregar', $comun->id)->assertForbidden();
    }

    #[Test]
    public function un_plan_quita_un_riesgo_en_borrador(): void
    {
        $riesgo = $this->riesgo();
        $riesgo->planesAccion()->attach($this->plan->id);

        $componente = $this->componente();
        $this->assertTrue($componente->viewData('puedeQuitar')[$riesgo->id]);
        $componente->call('quitar', $riesgo->id)->assertSet('error', '');

        $this->assertFalse($riesgo->planesAccion()->whereKey($this->plan->id)->exists());
    }

    #[Test]
    public function no_se_quita_el_unico_plan_que_respalda_un_riesgo_a_mitigar(): void
    {
        $riesgo = $this->riesgo('aprobado', atributos: ['respuesta' => RespuestaRiesgo::Mitigar]);
        $riesgo->planesAccion()->attach($this->plan->id);

        $this->componente()->call('quitar', $riesgo->id)
            ->assertSet('error', 'Un riesgo aprobado con respuesta "Reducir/Mitigar" debe conservar al menos un plan de acción aprobado.');
        $this->assertTrue($riesgo->planesAccion()->whereKey($this->plan->id)->exists());
        $this->assertSame(0, $riesgo->actualizaciones()->propuestasPendientes('planesAccion')->count());

        // Con otro plan aprobado que lo respalde, sí (queda propuesta: el riesgo está aprobado).
        $riesgo->planesAccion()->attach($this->plan()->id);
        $this->componente()->call('quitar', $riesgo->id)->assertSet('error', '');
        $this->assertSame(1, $riesgo->actualizaciones()->propuestasPendientes('planesAccion')->count());
    }

    #[Test]
    public function quitar_preserva_los_planes_ocultos_del_riesgo(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $oculto = PlanAccion::factory()->create(['area_id' => $otra->id, 'estado_id' => Estado::borrador()->id]);
        $riesgo = $this->riesgo();
        $riesgo->planesAccion()->attach([$this->plan->id, $oculto->id]);
        $this->assertFalse($this->gerente->can('view', $oculto));

        $this->componente()->call('quitar', $riesgo->id)->assertSet('error', '');

        $this->assertSame([$oculto->id], $riesgo->planesAccion()->pluck('planes_accion.id')->all());
    }
}
