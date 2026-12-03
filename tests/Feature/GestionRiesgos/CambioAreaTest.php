<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\CambioArea;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cambio de área de un elemento fuera de borrador (D-064): propuesta de `area_id` (y
 * `user_id`) por el circuito de siempre. Valida el responsable primario del área de origen,
 * aprueba el comité; el destino puede ser otra gerencia.
 */
#[Group('gestionriesgos-flujo')]
class CambioAreaTest extends TestCase
{
    private Area $origen;

    private Area $destino;

    private User $colaborador;

    private User $gerenteOrigen;

    private User $gerenteDestino;

    private User $miembroDestino;

    private User $comite;

    private Control $control;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $this->origen = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->destino = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales']);
        $this->colaborador = User::factory()->colaborador()->create(['area_id' => $this->origen->id]);
        $this->gerenteOrigen = User::factory()->responsablePrimario()->create(['area_id' => $this->origen->id]);
        $this->gerenteDestino = User::factory()->responsablePrimario()->create(['area_id' => $this->destino->id]);
        $this->miembroDestino = User::factory()->colaborador()->create(['area_id' => $this->destino->id, 'realname' => 'Laura Legales']);
        $this->comite = User::factory()->comite()->create(['area_id' => null]);

        $this->control = Control::factory()->create([
            'area_id' => $this->origen->id,
            'user_id' => $this->colaborador->id,
            'estado_id' => Estado::aprobado()->id,
        ]);
    }

    private function proponer(User $user, Control|Riesgo $entidad, string $tipo, array $valores)
    {
        $componente = Livewire::actingAs($user)
            ->test(CambioArea::class, ['modelType' => $tipo, 'modelId' => $entidad->id])
            ->call('abrir');
        foreach ($valores as $campo => $valor) {
            $componente->set($campo, $valor);
        }

        return $componente->set('mensaje', 'Pasa a Legales')->call('guardar');
    }

    #[Test]
    public function un_colaborador_propone_mover_un_control_a_otra_gerencia_y_queda_en_borrador(): void
    {
        $this->proponer($this->colaborador, $this->control, 'control', [
            'areaId' => (string) $this->destino->id,
            'responsableId' => (string) $this->miembroDestino->id,
        ])->assertHasNoErrors();

        $propuesta = $this->control->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertEquals(['area_id' => $this->destino->id, 'user_id' => $this->miembroDestino->id], $propuesta->data['campos']);
        $this->assertSame($this->origen->id, $this->control->fresh()->area_id);

        $lineas = $propuesta->lineasDeCambio();
        $this->assertContains('Área: Gerencia Producción → Gerencia Legales', $lineas);
        $this->assertContains("Responsable: {$this->colaborador->realname} → Laura Legales", $lineas);
    }

    #[Test]
    public function el_responsable_primario_de_origen_valida_y_el_comite_aprueba_el_cambio_de_area(): void
    {
        $this->proponer($this->colaborador, $this->control, 'control', [
            'areaId' => (string) $this->destino->id,
            'responsableId' => (string) $this->miembroDestino->id,
        ]);
        $propuesta = $this->control->actualizaciones()->propuestasPendientes('campos')->sole();

        $this->assertFalse($this->gerenteDestino->can('validar', $propuesta));
        $this->assertTrue($this->gerenteOrigen->can('validar', $propuesta));

        $propuesta->marcarValidada($this->gerenteOrigen);
        $this->assertSame($this->origen->id, $this->control->fresh()->area_id, 'Sobre lo aprobado, validar no la aplica.');

        $this->assertTrue($this->comite->can('aprobar', $propuesta->fresh()));
        $propuesta->fresh()->marcarAprobada($this->comite);

        $control = $this->control->fresh();
        $this->assertSame($this->destino->id, $control->area_id);
        $this->assertSame($this->miembroDestino->id, $control->user_id);
        $this->assertCount(0, $control->actualizaciones()->propuestasPendientes()->get());
    }

    #[Test]
    public function el_responsable_tiene_que_poder_serlo_del_area_de_destino(): void
    {
        $this->proponer($this->colaborador, $this->control, 'control', [
            'areaId' => (string) $this->destino->id,
            'responsableId' => (string) $this->gerenteOrigen->id,
        ])->assertHasErrors('responsableId');

        $this->assertCount(0, $this->control->actualizaciones()->get());
    }

    #[Test]
    public function quien_no_opera_en_el_area_de_origen_no_puede_proponer_el_cambio(): void
    {
        $ajeno = User::factory()->colaborador()->create(['area_id' => $this->destino->id]);

        Livewire::actingAs($ajeno)
            ->test(CambioArea::class, ['modelType' => 'control', 'modelId' => $this->control->id])
            ->call('abrir')
            ->assertForbidden();

        Livewire::actingAs($ajeno)
            ->test(CambioArea::class, ['modelType' => 'control', 'modelId' => $this->control->id])
            ->set('areaId', (string) $this->destino->id)
            ->set('mensaje', 'Me lo llevo')
            ->call('guardar')
            ->assertForbidden();

        $this->assertCount(0, $this->control->actualizaciones()->get());
    }

    #[Test]
    public function un_borrador_no_cambia_de_area_por_este_bloque(): void
    {
        $this->control->update(['estado_id' => Estado::borrador()->id]);

        Livewire::actingAs($this->colaborador)
            ->test(CambioArea::class, ['modelType' => 'control', 'modelId' => $this->control->id])
            ->set('areaId', (string) $this->destino->id)
            ->set('mensaje', 'Pasa a Legales')
            ->call('guardar')
            ->assertForbidden();
    }

    #[Test]
    public function no_se_propone_otro_cambio_de_area_mientras_hay_uno_pendiente(): void
    {
        $this->proponer($this->colaborador, $this->control, 'control', ['areaId' => (string) $this->destino->id]);

        $this->proponer($this->colaborador, $this->control, 'control', ['areaId' => (string) $this->destino->id])
            ->assertHasErrors('areaId');

        $this->assertCount(1, $this->control->actualizaciones()->get());
    }

    #[Test]
    public function en_el_riesgo_solo_se_cambia_el_area_y_no_quien_lo_registro(): void
    {
        $riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->origen->id, 'user_id' => $this->colaborador->id]);

        $this->proponer($this->colaborador, $riesgo, 'riesgo', [
            'areaId' => (string) $this->destino->id,
            'responsableId' => (string) $this->miembroDestino->id,
        ])->assertHasNoErrors();

        $propuesta = $riesgo->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertEquals(['area_id' => $this->destino->id], $propuesta->data['campos']);
    }

    #[Test]
    public function el_comite_sobre_lo_aprobado_lo_cambia_en_el_acto(): void
    {
        Livewire::actingAs($this->comite)
            ->test(CambioArea::class, ['modelType' => 'control', 'modelId' => $this->control->id])
            ->call('abrir')
            ->set('areaId', (string) $this->destino->id)
            ->set('responsableId', '')
            ->set('mensaje', 'Reorganización')
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors();

        $control = $this->control->fresh();
        $this->assertSame($this->destino->id, $control->area_id);
        $this->assertNull($control->user_id);
        $this->assertInstanceOf(Actualizacion::class, $control->actualizaciones()->sole());
    }
}
