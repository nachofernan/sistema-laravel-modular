<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Actualizaciones\AccionActualizacionModal;
use App\Livewire\GestionRiesgos\Actualizaciones\GestionActualizaciones;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Todo rechazo lleva motivo (D-031): el de un elemento queda en su historial como
 * rechazo, y el de una propuesta en `motivo_rechazo`. Sin motivo no se rechaza nada.
 */
#[Group('gestionriesgos-flujo')]
class MotivoRechazoTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $empleado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia RRHH']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
    }

    private function propuesta(): Actualizacion
    {
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id])->load('estado');

        return Actualizacion::registrarCambioCampos($riesgo, $this->empleado, 'Cambio de nombre', ['nombre' => 'Otro nombre']);
    }

    #[Test]
    public function rechazar_un_elemento_sin_motivo_no_cambia_nada(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.riesgos.rechazar', $riesgo))
            ->assertSessionHasErrors('motivo');

        $this->assertSame('borrador', $riesgo->fresh()->estado->nombre);
    }

    #[Test]
    public function el_rechazo_de_un_elemento_queda_en_su_historial_como_rechazo(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.riesgos.rechazar', $riesgo), ['motivo' => 'Está duplicado'])
            ->assertSessionHasNoErrors();

        $registro = $riesgo->actualizaciones()->sole();
        $this->assertSame('borrado', $registro->estado->nombre);
        $this->assertEquals($this->gerente->id, $registro->rechazado_por_id);
        $this->assertSame('Está duplicado', $registro->motivo_rechazo);
        $this->assertStringContainsString('Está duplicado', $registro->mensaje);
    }

    #[Test]
    public function rechazar_una_propuesta_exige_motivo_y_lo_guarda(): void
    {
        $propuesta = $this->propuesta();
        $componente = Livewire::actingAs($this->gerente)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $propuesta->actualizable_id]);

        $componente->call('rechazarActualizacion', $propuesta->id)->assertHasErrors('motivo');
        $this->assertSame('borrador', $propuesta->fresh()->estado->nombre);

        $componente->call('resolver', $propuesta->id, 'rechazar', 'No hace falta cambiarlo');
        $propuesta->refresh();
        $this->assertSame('borrado', $propuesta->estado->nombre);
        $this->assertSame('No hace falta cambiarlo', $propuesta->motivo_rechazo);
    }

    #[Test]
    public function el_modal_de_pendientes_exige_motivo_para_rechazar(): void
    {
        $propuesta = $this->propuesta();

        Livewire::actingAs($this->gerente)
            ->test(AccionActualizacionModal::class)
            ->call('abrir', $propuesta->id, 'rechazar')
            ->call('confirmar')
            ->assertHasErrors('motivo')
            ->set('motivo', 'Ya se resolvió por otro lado')
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertSame('Ya se resolvió por otro lado', $propuesta->fresh()->motivo_rechazo);
    }
}
