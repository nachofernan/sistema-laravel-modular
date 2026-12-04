<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\FichaRiesgo;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ficha de riesgo/show: edición en el bloque de los datos propios del riesgo fuera
 * de borrador. Manda sólo lo que cambió a Actualizacion::registrarCambioCampos(),
 * que decide si se aplica o queda propuesta. Un campo con una propuesta pendiente
 * no se vuelve a proponer.
 */
#[Group('gestionriesgos-riesgos')]
class FichaRiesgoTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $empleado;

    private Riesgo $riesgo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);

        $this->riesgo = Riesgo::factory()->validado()->create([
            'area_id' => $this->gerencia->id,
            'nombre' => 'Original',
            'descripcion' => 'Descripción original',
            'respuesta' => RespuestaRiesgo::Evitar,
            'impacto' => 5,
            'probabilidad' => 5,
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
        ]);
    }

    private function editar(User $user, array $form, string $mensaje = 'Corrección')
    {
        $componente = Livewire::actingAs($user)
            ->test(FichaRiesgo::class, ['riesgo' => $this->riesgo])
            ->call('activarEdicion')
            ->set('mensaje', $mensaje);
        foreach ($form as $campo => $valor) {
            $componente->set("form.{$campo}", $valor);
        }

        return $componente->call('guardar');
    }

    #[Test]
    public function un_responsable_primario_propone_sobre_lo_validado_y_queda_en_borrador_hasta_que_lo_valida(): void
    {
        $this->editar($this->gerente, ['descripcion' => 'Nueva descripción'])
            ->assertHasNoErrors()
            ->assertDispatched('riesgo-actualizado')
            ->assertSet('editando', false);

        $this->assertEquals('Descripción original', $this->riesgo->refresh()->descripcion);
        $act = $this->riesgo->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertEquals('borrador', $act->estado->nombre);

        // Validar es su "enviar al comité": sobre un riesgo validado, se aplica ahí.
        $act->marcarValidada($this->gerente);

        $this->assertEquals('Nueva descripción', $this->riesgo->refresh()->descripcion);
        $this->assertEquals($this->gerente->realname, $act->refresh()->data['activated_by']);
    }

    #[Test]
    public function el_comite_puro_sobre_lo_validado_sigue_aplicando_en_el_acto(): void
    {
        $comite = User::factory()->comite()->create();

        $this->editar($comite, ['descripcion' => 'Nueva descripción'])->assertHasNoErrors();

        $this->assertEquals('Nueva descripción', $this->riesgo->refresh()->descripcion);
        $this->assertEquals($comite->realname, $this->riesgo->actualizaciones()->sole()->data['activated_by']);
    }

    #[Test]
    public function un_empleado_edita_la_ficha_y_queda_propuesta_solo_con_los_campos_que_cambiaron(): void
    {
        $nombreOriginal = $this->riesgo->nombre;
        $this->editar($this->empleado, ['descripcion' => 'Nueva descripción', 'nombre' => 'Nombre nuevo'])
            ->assertHasNoErrors();

        $this->riesgo->refresh();
        $this->assertEquals('Descripción original', $this->riesgo->descripcion);
        $this->assertEquals($nombreOriginal, $this->riesgo->nombre);

        $act = $this->riesgo->actualizaciones()->propuestasPendientes('campos')->sole();
        $this->assertEquals('borrador', $act->estado->nombre);
        $this->assertEqualsCanonicalizing(['descripcion', 'nombre'], array_keys($act->data['campos']));
        $this->assertEquals(['antes' => $nombreOriginal, 'despues' => 'Nombre nuevo'], $act->data['diff']['campos']['nombre']);
    }

    #[Test]
    public function un_campo_con_propuesta_pendiente_no_se_vuelve_a_proponer(): void
    {
        $this->editar($this->empleado, ['descripcion' => 'Primera propuesta']);

        // Sólo ese campo: no hay nada para guardar.
        $this->editar($this->gerente, ['descripcion' => 'Segunda propuesta'])
            ->assertHasErrors('form');
        $this->assertCount(1, $this->riesgo->actualizaciones()->get());

        // Junto con otro campo libre: se registra sólo el libre.
        $this->editar($this->gerente, ['descripcion' => 'Segunda propuesta', 'nombre' => 'Nombre nuevo'])
            ->assertHasNoErrors();

        $this->assertEquals('Descripción original', $this->riesgo->refresh()->descripcion);
        $ultima = $this->riesgo->actualizaciones()->latest('id')->first();
        $this->assertEquals(['nombre'], array_keys($ultima->data['campos']));
        $this->assertEquals('borrador', $ultima->estado->nombre);
    }

    #[Test]
    public function la_ficha_no_deja_cambiar_impacto_ni_probabilidad_a_mano(): void
    {
        // Sólo cambian por el wizard (D-041): aunque el cliente los mande, se ignoran.
        $this->editar($this->gerente, ['impacto' => 9, 'probabilidad' => 9])
            ->assertHasErrors('form');

        $this->riesgo->refresh();
        $this->assertEquals(5, $this->riesgo->impacto);
        $this->assertNotEquals(9, $this->riesgo->probabilidad);
        $this->assertCount(0, $this->riesgo->actualizaciones()->get());
    }

    #[Test]
    public function la_ficha_devuelve_403_a_un_gerente_de_otra_gerencia(): void
    {
        $ajena = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Ajena']);
        $gerenteAjeno = User::factory()->responsablePrimario()->create(['area_id' => $ajena->id]);

        Livewire::actingAs($gerenteAjeno)
            ->test(FichaRiesgo::class, ['riesgo' => $this->riesgo])
            ->call('activarEdicion')
            ->assertForbidden();

        Livewire::actingAs($gerenteAjeno)
            ->test(FichaRiesgo::class, ['riesgo' => $this->riesgo])
            ->set('mensaje', 'Intento')
            ->set('form', ['nombre' => 'Hackeado'])
            ->call('guardar')
            ->assertForbidden();

        $this->assertEquals('Original', $this->riesgo->refresh()->nombre);
    }
}
