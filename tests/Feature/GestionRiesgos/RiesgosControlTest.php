<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Control\Show\RiesgosControl;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-082: los riesgos de un control también se asocian y se quitan desde el control
 * (espejo de RiesgosPlanTest, D-071). Cada alta o baja es un cambio del riesgo: pide
 * `proponer` sobre el riesgo, en borrador se asocia directo y si no queda una
 * propuesta en su historial. Quitar conserva los demás controles, también los ocultos,
 * y la evidencia de cada relación.
 */
#[Group('gestionriesgos-controles')]
class RiesgosControlTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private Control $control;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->control = $this->control();
    }

    private function control(string $estado = 'aprobado', ?Area $area = null): Control
    {
        return Control::factory()->create([
            'area_id' => ($area ?? $this->gerencia)->id,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ]);
    }

    private function riesgo(string $estado = 'borrador', ?Area $area = null): Riesgo
    {
        return Riesgo::factory()->create([
            'area_id' => ($area ?? $this->gerencia)->id,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
        ]);
    }

    private function componente(?User $user = null)
    {
        return Livewire::actingAs($user ?? $this->gerente)->test(RiesgosControl::class, ['control' => $this->control]);
    }

    #[Test]
    public function un_control_agrega_un_riesgo_en_borrador(): void
    {
        $riesgo = $this->riesgo();

        $componente = $this->componente()->call('abrirModal');
        $this->assertContains($riesgo->id, $componente->viewData('resultados')->pluck('id')->all());

        $componente->call('agregar', $riesgo->id)->assertSet('error', '');

        $this->assertTrue($riesgo->controles()->whereKey($this->control->id)->exists());
        $this->assertTrue($riesgo->actualizaciones()->where('mensaje', 'Controles de mitigación asociados')->exists());
    }

    #[Test]
    public function un_control_propone_agregar_un_riesgo_validado(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $riesgo = $this->riesgo('validado');

        $this->componente($empleado)->call('agregar', $riesgo->id)->assertSet('error', '');

        // Queda como propuesta en el historial del riesgo, no se asocia todavía.
        $this->assertFalse($riesgo->controles()->whereKey($this->control->id)->exists());
        $propuesta = $riesgo->actualizaciones()->propuestasPendientes('controles')->sole();
        $this->assertSame($this->control->id, $propuesta->data['diff']['relaciones']['controles']['agrega'][0]['id']);

        // La propuesta se ve en el control y no se puede volver a proponer mientras esté pendiente.
        $componente = $this->componente($empleado);
        $this->assertSame([$propuesta->id], $componente->viewData('propuestas')->pluck('id')->all());
        $componente->call('agregar', $riesgo->id)
            ->assertSet('error', "El riesgo «{$riesgo->nombre}» ya tiene una propuesta pendiente con este control.");
        $this->assertSame(1, $riesgo->actualizaciones()->propuestasPendientes('controles')->count());
    }

    #[Test]
    public function no_se_asocia_un_riesgo_de_otra_gerencia_desde_el_control(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $ajeno = $this->riesgo('aprobado', $otra);

        $componente = $this->componente()->call('abrirModal')->set('filtroArea', null);
        $this->assertNotContains($ajeno->id, $componente->viewData('resultados')->pluck('id')->all());

        $this->componente()->call('agregar', $ajeno->id)->assertForbidden();
        $this->assertFalse($ajeno->controles()->exists());
    }

    #[Test]
    public function un_control_quita_un_riesgo_y_conserva_los_otros_controles(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $oculto = $this->control('borrador', $otra);
        $visible = $this->control();
        $riesgo = $this->riesgo();
        $riesgo->controles()->attach([
            $this->control->id => ['efectividad' => 100],
            $oculto->id => ['efectividad' => 100],
            $visible->id => ['efectividad' => 70],
        ]);
        $this->assertFalse($this->gerente->can('view', $oculto));

        $this->componente()->call('quitar', $riesgo->id)->assertSet('error', '');

        $this->assertEqualsCanonicalizing([$oculto->id, $visible->id], $riesgo->controles()->pluck('controles.id')->all());
        // La evidencia de las relaciones que quedan no se toca.
        $this->assertSame(70, $riesgo->controles()->whereKey($visible->id)->first()->pivot->efectividad);
    }

    #[Test]
    public function no_se_asocia_desde_un_control_rechazado(): void
    {
        $this->control = $this->control('borrado');
        $riesgo = $this->riesgo();

        $this->componente()->call('agregar', $riesgo->id)->assertSet('error', 'No se pueden asociar elementos rechazados.');
        $this->assertFalse($riesgo->controles()->exists());
    }
}
