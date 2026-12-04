<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\PorValidar;
use App\Livewire\GestionRiesgos\Riesgo\Show\GestionControles;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Card «Por validar» de las fichas (D-073): junta lo que el usuario puede mandar al
 * comité —propuestas en borrador y los elementos nuevos que vinculan— y lo valida de a
 * uno o todo junto. Oculta si no hay nada.
 */
#[Group('gestionriesgos-riesgos')]
class PorValidarTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $empleado;

    private Riesgo $riesgo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create();
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
        $this->riesgo = Riesgo::factory()->aprobado()->create([
            'area_id' => $this->gerencia->id,
            'respuesta' => RespuestaRiesgo::Evitar,
        ]);
    }

    private function card(User $user, string $tipo = 'riesgo', ?int $id = null)
    {
        return Livewire::actingAs($user)->test(PorValidar::class, ['modelType' => $tipo, 'modelId' => $id ?? $this->riesgo->id]);
    }

    private function controlNuevo(array $datos = []): Control
    {
        return Control::factory()->valorado()->create($datos + [
            'area_id' => $this->gerencia->id,
            'estado_id' => Estado::borrador()->id,
        ]);
    }

    /** Lo que arma el RP en el ejemplo: un cambio de datos y controles nuevos sumados al riesgo aprobado. */
    private function armarCambios(User $user, Control ...$controles): void
    {
        Actualizacion::registrarCambioCampos($this->riesgo, $user, 'Ajusto la descripción', ['descripcion' => 'Nueva descripción']);

        $bloque = Livewire::actingAs($user)->test(GestionControles::class, ['riesgo' => $this->riesgo])->call('activarEdicion');
        foreach ($controles as $control) {
            $bloque->call('agregar', $control->id);
        }
        $bloque->call('guardar')->assertHasNoErrors();
    }

    private function estadoDe($modelo): string
    {
        return $modelo->fresh()->estado->nombre;
    }

    #[Test]
    public function sin_nada_que_validar_la_card_no_aparece(): void
    {
        $this->card($this->gerente)->assertViewHas('modo', null)->assertDontSee('Por validar');
    }

    #[Test]
    public function el_rp_ve_las_propuestas_en_borrador_y_los_controles_nuevos_de_un_riesgo_aprobado(): void
    {
        $a = $this->controlNuevo(['nombre' => 'Control A']);
        $b = $this->controlNuevo(['nombre' => 'Control B']);
        $this->armarCambios($this->gerente, $a, $b);

        $this->card($this->gerente)
            ->assertViewHas('modo', 'propuestas')
            ->assertViewHas('propuestas', fn ($p) => $p->count() === 3)
            ->assertViewHas('elementos', fn ($e) => $e->pluck('modelo.id')->sort()->values()->all() === collect([$a->id, $b->id])->sort()->values()->all())
            ->assertSee('Validá el riesgo actualizado para enviarlo al comité con estos cambios')
            ->assertSee('Control A');
    }

    #[Test]
    public function validar_todo_valida_las_propuestas_y_los_elementos_nuevos_y_quedan_esperando_al_comite(): void
    {
        $a = $this->controlNuevo();
        $b = $this->controlNuevo();
        $this->armarCambios($this->gerente, $a, $b);

        $this->card($this->gerente)->call('validarTodo')->assertDispatched('riesgo-actualizado')->assertViewHas('modo', null);

        $this->assertSame('validado', $this->estadoDe($a));
        $this->assertSame('validado', $this->estadoDe($b));
        $propuestas = $this->riesgo->actualizaciones()->propuestasPendientes()->get();
        $this->assertCount(3, $propuestas);
        $this->assertTrue($propuestas->every(fn ($p) => $p->estado->nombre === 'validado'));
        // Sobre un riesgo aprobado nada se aplica hasta que aprueba el comité.
        $this->assertNotSame('Nueva descripción', $this->riesgo->fresh()->descripcion);
        $this->assertFalse($this->riesgo->fresh()->controles->contains($a));
    }

    #[Test]
    public function validar_una_propuesta_deja_las_demas_en_la_card(): void
    {
        $this->armarCambios($this->gerente, $this->controlNuevo());
        $campos = $this->riesgo->actualizaciones()->propuestasPendientes('campos')->sole();

        $this->card($this->gerente)
            ->call('validarPropuesta', $campos->id)
            ->assertViewHas('propuestas', fn ($p) => $p->pluck('id')->doesntContain($campos->id) && $p->count() === 1);

        $this->assertSame('validado', $campos->fresh()->estado->nombre);
    }

    #[Test]
    public function un_control_sin_cuestionario_queda_fuera_del_todo_con_su_motivo(): void
    {
        $listo = $this->controlNuevo();
        $sinCuestionario = $this->controlNuevo(['evaluacion' => null]);
        $this->armarCambios($this->gerente, $listo, $sinCuestionario);

        $this->card($this->gerente)
            ->assertSee('Falta contestar el cuestionario del control')
            ->call('validarTodo')
            ->assertViewHas('modo', 'propuestas')
            ->assertViewHas('propuestas', fn ($p) => $p->count() === 1);

        $this->assertSame('validado', $this->estadoDe($listo));
        $this->assertSame('borrador', $this->estadoDe($sinCuestionario));
    }

    #[Test]
    public function un_colaborador_no_ve_la_card_ni_puede_validar_desde_ella(): void
    {
        $this->armarCambios($this->empleado);
        $propuesta = $this->riesgo->actualizaciones()->propuestasPendientes()->sole();

        $this->card($this->empleado)->assertViewHas('modo', null);
        $this->card($this->empleado)->call('validarPropuesta', $propuesta->id)->assertForbidden();
        $this->card($this->empleado)->call('validarTodo')->assertForbidden();

        $this->assertSame('borrador', $propuesta->fresh()->estado->nombre);
        // El RP sí la ve: la propuesta del colaborador también la valida él.
        $this->card($this->gerente)->assertViewHas('modo', 'propuestas');
    }

    #[Test]
    public function lo_interno_no_aparece_en_la_card(): void
    {
        $interno = $this->controlNuevo(['interno' => true]);
        $this->armarCambios($this->gerente, $interno);

        $this->card($this->gerente)->assertViewHas('elementos', fn ($e) => $e->isEmpty());
    }

    #[Test]
    public function sobre_un_riesgo_en_borrador_la_card_lista_lo_que_va_con_el(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]);
        $riesgo->controles()->attach($this->controlNuevo(['nombre' => 'Control en borrador'])->id);

        $this->card($this->gerente, 'riesgo', $riesgo->id)
            ->assertViewHas('modo', 'entidad')
            ->assertSee('Validá el riesgo para enviarlo al comité con estos elementos')
            ->assertSee('Control en borrador')
            ->assertSeeHtml('abrir-validacion-cascada');

        $this->card($this->empleado, 'riesgo', $riesgo->id)->assertViewHas('modo', null);
    }

    #[Test]
    public function la_card_aparece_tambien_en_la_ficha_de_un_plan(): void
    {
        $plan = PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $propuesta = Actualizacion::registrarCambioCampos($plan, $this->gerente, 'Renombro', ['nombre' => 'Plan renombrado']);

        $this->card($this->gerente, 'plan', $plan->id)
            ->assertSee('Validá el plan actualizado para enviarlo al comité')
            ->call('validarPropuesta', $propuesta->id)
            ->assertDispatched('plan-actualizado');

        $this->assertSame('validado', $propuesta->fresh()->estado->nombre);
    }
}
