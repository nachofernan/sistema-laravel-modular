<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\Actualizaciones\GestionActualizaciones;
use App\Livewire\GestionRiesgos\Riesgo\Show\FichaRiesgo;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionControles;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\ReunionComite;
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
 * Un usuario con rol de gerente y de comité (D-052): como gerente valida en su
 * subárbol y como comité aprueba en todas las áreas. Ve la unión de lo que ve cada
 * rol, sin que el rol de comité agrande lo que hace como gerente.
 */
#[Group('gestionriesgos-acceso')]
class DobleRolGerenteComiteTest extends TestCase
{
    private Area $propia;

    private Area $ajena;

    private User $dobleRol;

    private function reunion(string $numero): ReunionComite
    {
        return ReunionComite::create(['numero' => $numero, 'fecha' => today()]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->propia = Area::factory()->gerencia()->create(['nombre' => 'Fortalecimiento Institucional', 'area_id' => $raiz->id]);
        $this->ajena = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->dobleRol = User::factory()->responsablePrimario()->comite()->create(['area_id' => $this->propia->id]);
    }

    #[Test]
    public function con_doble_rol_ve_lo_publico_y_sus_borradores_pero_no_borradores_ajenos(): void
    {
        $borradorPropio = Riesgo::factory()->borrador()->create(['area_id' => $this->propia->id]);
        $borradorAjeno = Riesgo::factory()->borrador()->create(['area_id' => $this->ajena->id]);
        $validadoAjeno = Riesgo::factory()->validado()->create(['area_id' => $this->ajena->id]);

        $visibles = Riesgo::visiblePara($this->dobleRol)->pluck('id');

        $this->assertTrue($visibles->contains($borradorPropio->id));
        $this->assertTrue($visibles->contains($validadoAjeno->id));
        $this->assertFalse($visibles->contains($borradorAjeno->id));
        $this->assertTrue($this->dobleRol->can('view', $borradorPropio));
        $this->assertFalse($this->dobleRol->can('view', $borradorAjeno));
    }

    #[Test]
    public function con_doble_rol_aprueba_lo_validado_de_otra_gerencia(): void
    {
        $validadoAjeno = Riesgo::factory()->validado()->create(['area_id' => $this->ajena->id]);

        $this->assertTrue($this->dobleRol->can('aprobar', $validadoAjeno));
        $this->assertTrue($this->dobleRol->can('rechazar', $validadoAjeno));
        $this->assertTrue($this->dobleRol->can('update', $validadoAjeno));
    }

    #[Test]
    public function con_doble_rol_no_valida_un_borrador_de_otra_gerencia(): void
    {
        $borradorPropio = Riesgo::factory()->borrador()->create(['area_id' => $this->propia->id]);
        $borradorAjeno = Riesgo::factory()->borrador()->create(['area_id' => $this->ajena->id]);
        $propuestaAjena = $borradorAjeno->actualizaciones()->create([
            'user_id' => $this->dobleRol->id,
            'mensaje' => 'Propuesta',
            'estado_id' => Estado::borrador()->id,
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Otro']],
        ]);

        $this->assertTrue($this->dobleRol->can('validar', $borradorPropio));
        $this->assertFalse($this->dobleRol->can('validar', $borradorAjeno));
        $this->assertFalse($this->dobleRol->can('rechazar', $borradorAjeno));
        $this->assertFalse($this->dobleRol->can('validar', $propuestaAjena));
        $this->assertFalse($this->dobleRol->can('create', [Riesgo::class, $this->ajena->id]));
    }

    #[Test]
    public function con_doble_rol_pendientes_muestra_para_validar_y_para_aprobar(): void
    {
        Riesgo::factory()->borrador()->create(['nombre' => 'Borrador propio', 'area_id' => $this->propia->id]);
        Riesgo::factory()->borrador()->create(['nombre' => 'Borrador ajeno', 'area_id' => $this->ajena->id]);
        Riesgo::factory()->validado()->create(['nombre' => 'Validado ajeno', 'area_id' => $this->ajena->id]);

        $this->actingAs($this->dobleRol)->get(route('gestionriesgos.pendientes.index'))
            ->assertOk()
            ->assertViewHas('paraValidar', fn ($p) => $p['riesgo']->pluck('nombre')->all() === ['Borrador propio'])
            ->assertViewHas('paraAprobar', fn ($p) => $p['riesgo']->pluck('nombre')->all() === ['Validado ajeno']);
    }

    #[Test]
    public function con_doble_rol_recalcula_como_gerente_en_su_area_pero_no_en_la_ajena(): void
    {
        $propio = Riesgo::factory()->aprobado()->create(['area_id' => $this->propia->id]);
        $ajeno = Riesgo::factory()->aprobado()->create(['area_id' => $this->ajena->id]);

        $this->assertNull($propio->motivoBloqueoRecalculo($this->dobleRol));
        $this->assertNotNull($ajeno->motivoBloqueoRecalculo($this->dobleRol));
    }

    #[Test]
    public function el_comite_puro_sigue_sin_ver_borradores_ni_recalcular(): void
    {
        $comite = User::factory()->comite()->create(['area_id' => $this->propia->area_id]);
        $borrador = Riesgo::factory()->borrador()->create(['area_id' => $this->propia->id]);

        $this->assertFalse($comite->can('view', $borrador));
        $this->assertFalse(Riesgo::visiblePara($comite)->pluck('id')->contains($borrador->id));
        $this->assertNotNull($borrador->motivoBloqueoRecalculo($comite));
    }

    private function riesgoAprobado(Area $area): Riesgo
    {
        return Riesgo::factory()->aprobado()->create([
            'area_id' => $area->id,
            'nombre' => 'Original',
            'respuesta' => RespuestaRiesgo::Evitar,
            'tipo_riesgo_id' => TipoRiesgo::factory()->create()->id,
        ]);
    }

    private function editarFicha(User $user, Riesgo $riesgo)
    {
        return Livewire::actingAs($user)
            ->test(FichaRiesgo::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->set('mensaje', 'Corrección de nombre')
            ->set('form.nombre', 'Nuevo nombre');
    }

    private function ultimaActualizacion(Riesgo $riesgo): Actualizacion
    {
        return $riesgo->actualizaciones()->reorder()->orderByDesc('id')->firstOrFail();
    }

    #[Test]
    public function con_doble_rol_en_su_area_una_propuesta_nace_en_borrador(): void
    {
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->editarFicha($this->dobleRol, $riesgo)
            ->assertSet('eligiendoRol', false)
            ->call('abrirElegirRol')
            ->assertSet('eligiendoRol', true)
            ->call('guardarComo', 'propuesta')
            ->assertHasNoErrors();

        $propuesta = $this->ultimaActualizacion($riesgo);
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertNull($propuesta->reunion_comite_id);
        $this->assertSame('Original', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function con_doble_rol_establece_como_comite_y_queda_con_los_datos_del_comite(): void
    {
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->editarFicha($this->dobleRol, $riesgo)
            ->call('abrirElegirRol')
            ->set('comite', ['reunion_id' => $this->reunion('42')->id])
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors();

        $cambio = $this->ultimaActualizacion($riesgo);
        $this->assertSame('aprobado', $cambio->estado->nombre);
        $this->assertSame('42', $cambio->reunionComite->numero);
        $this->assertTrue($cambio->esAprobacion());
        $this->assertSame('Nuevo nombre', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function con_doble_rol_una_reunion_inexistente_no_guarda(): void
    {
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->editarFicha($this->dobleRol, $riesgo)
            ->call('abrirElegirRol')
            ->set('comite', ['reunion_id' => 999999])
            ->call('guardarComo', 'comite')
            ->assertHasErrors('comite.reunion_id')
            ->assertSet('eligiendoRol', true);

        $this->assertSame('Original', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function con_doble_rol_fuera_de_su_area_no_elige_pero_confirma_el_comite(): void
    {
        $riesgo = $this->riesgoAprobado($this->ajena);

        $componente = $this->editarFicha($this->dobleRol, $riesgo);
        $this->assertFalse($componente->instance()->requiereElegirRol());
        $this->assertTrue($componente->instance()->estableceComoComite());
        $componente->call('pedirGuardar')->assertSet('eligiendoRol', true);
        $this->assertSame('Original', $riesgo->fresh()->nombre);

        $componente->set('comite', ['reunion_id' => $this->reunion('15')->id])
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors();

        $cambio = $this->ultimaActualizacion($riesgo);
        $this->assertSame('aprobado', $cambio->estado->nombre);
        $this->assertSame('15', $cambio->reunionComite->numero);
        $this->assertSame('Nuevo nombre', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function el_formulario_se_valida_antes_de_preguntar_el_rol(): void
    {
        $riesgo = $this->riesgoAprobado($this->propia);

        // Un campo obligatorio vacío: el error queda en el formulario y no se abre el modal de rol.
        $this->editarFicha($this->dobleRol, $riesgo)
            ->set('form.nombre', '')
            ->call('pedirGuardar')
            ->assertHasErrors('form.nombre')
            ->assertSet('eligiendoRol', false);

        // Sin cambios: tampoco se pregunta.
        $this->editarFicha($this->dobleRol, $riesgo)
            ->set('form.nombre', 'Original')
            ->call('pedirGuardar')
            ->assertHasErrors('form')
            ->assertSet('eligiendoRol', false);

        // Con el formulario en regla, recién ahí pregunta.
        $this->editarFicha($this->dobleRol, $riesgo)
            ->call('pedirGuardar')
            ->assertHasNoErrors()
            ->assertSet('eligiendoRol', true);

        $this->assertSame('Original', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function el_comite_confirma_la_reunion_al_editar_lo_aprobado(): void
    {
        $comite = User::factory()->comite()->create(['area_id' => $this->propia->area_id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        $componente = $this->editarFicha($comite, $riesgo)
            ->call('pedirGuardar')
            ->assertSet('eligiendoRol', true);
        $this->assertSame('Original', $riesgo->fresh()->nombre);

        $reunion = $this->reunion('3');
        $componente->set('comite', ['reunion_id' => $reunion->id])
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors()
            ->assertSet('eligiendoRol', false);

        $cambio = $this->ultimaActualizacion($riesgo);
        $this->assertSame('aprobado', $cambio->estado->nombre);
        $this->assertSame($reunion->id, $cambio->reunion_comite_id);
        $this->assertSame('Nuevo nombre', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function el_gerente_guarda_sin_modal(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->propia->id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->editarFicha($gerente, $riesgo)
            ->call('pedirGuardar')
            ->assertSet('eligiendoRol', false)
            ->assertHasNoErrors();

        $this->assertSame('borrador', $this->ultimaActualizacion($riesgo)->estado->nombre);
    }

    #[Test]
    public function una_nota_del_comite_no_pide_comite(): void
    {
        $comite = User::factory()->comite()->create(['area_id' => $this->propia->area_id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        Livewire::actingAs($comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            ->set('mensaje', 'Nota del comité')
            ->call('pedirGuardar')
            ->assertSet('eligiendoRol', false)
            ->assertHasNoErrors();

        $nota = $this->ultimaActualizacion($riesgo);
        $this->assertSame('Nota del comité', $nota->mensaje);
        $this->assertNull($nota->estado_id);
    }

    #[Test]
    public function el_comite_elimina_con_la_reunion(): void
    {
        $comite = User::factory()->comite()->create(['area_id' => $this->propia->area_id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->actingAs($comite)->post(route('gestionriesgos.riesgos.eliminacion', $riesgo), [
            'observaciones' => 'Ya no aplica.', 'como' => 'comite', 'comite' => ['reunion_id' => $this->reunion('21')->id],
        ]);

        $this->assertSame('borrado', $riesgo->fresh()->estado->nombre);
        $this->assertSame('21', $riesgo->actualizaciones()->where('data->eliminacion', true)->firstOrFail()->reunionComite->numero);
    }

    #[Test]
    public function un_gerente_que_manda_como_comite_sigue_proponiendo(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->propia->id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->editarFicha($gerente, $riesgo)
            ->set('comoComite', true)
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors();

        $propuesta = $this->ultimaActualizacion($riesgo);
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertSame('Original', $riesgo->fresh()->nombre);
    }

    #[Test]
    public function con_doble_rol_establece_como_comite_un_cambio_de_controles(): void
    {
        $riesgo = $this->riesgoAprobado($this->propia);
        $control = Control::factory()->create(['area_id' => $this->propia->id, 'estado_id' => Estado::aprobado()->id]);

        Livewire::actingAs($this->dobleRol)
            ->test(GestionControles::class, ['riesgo' => $riesgo])
            ->call('activarEdicion')
            ->call('agregar', $control->id)
            ->call('abrirElegirRol')
            ->set('comite', ['reunion_id' => $this->reunion('7')->id])
            ->call('guardarComo', 'comite')
            ->assertHasNoErrors();

        $this->assertTrue($riesgo->fresh()->controles->contains($control));
        $cambio = $this->ultimaActualizacion($riesgo);
        $this->assertSame('aprobado', $cambio->estado->nombre);
        $this->assertSame('7', $cambio->reunionComite->numero);
    }

    #[Test]
    public function con_doble_rol_propone_o_establece_la_eliminacion(): void
    {
        $propuesto = $this->riesgoAprobado($this->propia);
        $this->actingAs($this->dobleRol)
            ->post(route('gestionriesgos.riesgos.eliminacion', $propuesto), ['observaciones' => 'Ya no aplica.', 'como' => 'propuesta']);
        $this->assertSame('aprobado', $propuesto->fresh()->estado->nombre);
        $this->assertSame('borrador', $this->ultimaActualizacion($propuesto)->estado->nombre);

        $establecido = $this->riesgoAprobado($this->propia);
        $this->actingAs($this->dobleRol)
            ->post(route('gestionriesgos.riesgos.eliminacion', $establecido), [
                'observaciones' => 'Ya no aplica.', 'como' => 'comite', 'comite' => ['reunion_id' => $this->reunion('9')->id],
            ]);
        $this->assertSame('borrado', $establecido->fresh()->estado->nombre);
        $this->assertSame('9', $establecido->actualizaciones()->where('data->eliminacion', true)->firstOrFail()->reunionComite->numero);
    }

    #[Test]
    public function un_gerente_que_manda_eliminar_como_comite_sigue_proponiendo(): void
    {
        $gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->propia->id]);
        $riesgo = $this->riesgoAprobado($this->propia);

        $this->actingAs($gerente)
            ->post(route('gestionriesgos.riesgos.eliminacion', $riesgo), ['observaciones' => 'Ya no aplica.', 'como' => 'comite']);

        $this->assertSame('aprobado', $riesgo->fresh()->estado->nombre);
    }
}
