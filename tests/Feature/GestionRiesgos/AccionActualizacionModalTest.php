<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Actualizaciones\AccionActualizacionModal;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cubre el modal liviano de Pendientes para validar/aprobar/rechazar una
 * Actualizacion puntual (sin abrir el historial completo de la entidad).
 * Ver AccionActualizacionModal y su motivación en docs/updates.
 */
#[Group('gestionriesgos-panel')]
class AccionActualizacionModalTest extends TestCase
{
    private Area $gerAdmin;

    private Area $sectA;

    private User $canela; // gerente gerAdmin

    private User $lucia;  // comité

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $comite = Area::factory()->create(['nombre' => 'Comité', 'area_id' => null]);
        $this->gerAdmin = Area::factory()->create(['nombre' => 'Ger. Admin', 'area_id' => $comite->id]);
        $this->sectA = Area::factory()->create(['nombre' => 'Sector A', 'area_id' => $this->gerAdmin->id]);

        $this->canela = User::factory()->responsablePrimario()->create(['area_id' => $this->gerAdmin->id]);
        $this->lucia = User::factory()->comite()->create(['area_id' => $comite->id]);
    }

    private function objetivoConActualizacion(int $estadoObjetivo, int $estadoActualizacion): array
    {
        $objetivo = Objetivo::create([
            'nombre' => 'Objetivo original',
            'estado_id' => $estadoObjetivo,
            'area_id' => $this->sectA->id,
            'user_id' => $this->canela->id,
        ]);

        $actualizacion = $objetivo->actualizaciones()->create([
            'user_id' => $this->canela->id,
            'mensaje' => 'Propongo cambiar el nombre',
            'estado_id' => $estadoActualizacion,
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Objetivo nuevo']],
        ]);

        return [$objetivo, $actualizacion];
    }

    #[Test]
    public function el_gerente_puede_validar_una_actualizacion_de_su_area_desde_el_modal(): void
    {
        [$objetivo, $actualizacion] = $this->objetivoConActualizacion(Estado::aprobado()->id, Estado::borrador()->id);

        Livewire::actingAs($this->canela)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $actualizacion->id, 'validar')
            ->assertSet('abierto', true)
            ->call('confirmar')
            ->assertSet('abierto', false)
            ->assertDispatched('actualizacion-procesada', id: $actualizacion->id);

        $this->assertEquals('validado', $actualizacion->fresh()->estado->nombre);
    }

    #[Test]
    public function el_comite_puede_aprobar_una_actualizacion_validada_y_se_aplican_los_cambios(): void
    {
        [$objetivo, $actualizacion] = $this->objetivoConActualizacion(Estado::validado()->id, Estado::validado()->id);

        Livewire::actingAs($this->lucia)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $actualizacion->id, 'aprobar')
            ->assertSet('abierto', true)
            ->call('confirmar')
            ->assertDispatched('actualizacion-procesada', id: $actualizacion->id);

        $this->assertEquals('aprobado', $actualizacion->fresh()->estado->nombre);
        $this->assertEquals('Objetivo nuevo', $objetivo->fresh()->nombre);
    }

    #[Test]
    public function rechazar_marca_la_actualizacion_como_borrada_sin_tocar_la_entidad(): void
    {
        [$objetivo, $actualizacion] = $this->objetivoConActualizacion(Estado::aprobado()->id, Estado::borrador()->id);
        // La propuesta es de un colaborador: su autor no la rechaza, la retira (D-099).
        $actualizacion->update(['user_id' => User::factory()->colaborador()->create(['area_id' => $this->sectA->id])->id]);

        Livewire::actingAs($this->canela)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $actualizacion->id, 'rechazar')
            ->set('motivo', 'No corresponde')
            ->call('confirmar')
            ->assertDispatched('actualizacion-procesada', id: $actualizacion->id);

        $this->assertEquals('borrado', $actualizacion->fresh()->estado->nombre);
        $this->assertEquals('Objetivo original', $objetivo->fresh()->nombre);
    }

    #[Test]
    public function un_gerente_de_otra_area_no_puede_abrir_el_modal_para_validar(): void
    {
        [, $actualizacion] = $this->objetivoConActualizacion(Estado::aprobado()->id, Estado::borrador()->id);

        $otraArea = Area::factory()->create(['nombre' => 'Otra gerencia', 'area_id' => null]);
        $otroGerente = User::factory()->responsablePrimario()->create(['area_id' => $otraArea->id]);

        Livewire::actingAs($otroGerente)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $actualizacion->id, 'validar')
            ->assertSet('abierto', false);

        $this->assertEquals('borrador', $actualizacion->fresh()->estado->nombre);
    }
}
