<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\PlanAccion\Show\GestionTareas;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Las tareas son parte inseparable de un plan (D-078): no hay listado ni alta suelta, y una tarea
 * que se queda sin plan vigente pasa a borrada.
 */
#[Group('gestionriesgos-planes')]
class TareaSinPlanTest extends TestCase
{
    private Area $sector;

    private User $gerente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Ambiente']);
        $this->sector = Area::factory()->create(['nombre' => 'Gestión Ambiental', 'area_id' => $gerencia->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $gerencia->id]);
    }

    private function plan(string $estado = 'borrador'): PlanAccion
    {
        return PlanAccion::factory()->create(['area_id' => $this->sector->id, 'estado_id' => Estado::$estado()->id]);
    }

    private function tarea(PlanAccion ...$planes): Tarea
    {
        $tarea = Tarea::factory()->create(['area_id' => $this->sector->id, 'estado_id' => Estado::borrador()->id]);
        $tarea->planesAccion()->attach(collect($planes)->pluck('id'));

        return $tarea;
    }

    #[Test]
    public function no_existe_alta_de_tarea_fuera_de_un_plan(): void
    {
        $this->assertFalse(Route::has('gestionriesgos.tareas.index'));
        $this->assertFalse(Route::has('gestionriesgos.tareas.create'));
        $this->assertFalse(Route::has('gestionriesgos.tareas.store'));
        $this->assertTrue(Route::has('gestionriesgos.tareas.show'));

        $this->actingAs($this->gerente)->post('/gestionriesgos/tareas', ['nombre' => 'Suelta'])->assertNotFound();
        $this->assertSame(0, Tarea::count());
    }

    #[Test]
    public function borrar_un_plan_en_borrador_borra_sus_tareas_huerfanas(): void
    {
        $plan = $this->plan();
        $otroPlan = $this->plan();
        $soloDeEste = $this->tarea($plan);
        $compartida = $this->tarea($plan, $otroPlan);

        $this->actingAs($this->gerente)->delete(route('gestionriesgos.planes.destroy', $plan))
            ->assertRedirect(route('gestionriesgos.planes.index'));

        $this->assertSame('borrado', $soloDeEste->fresh()->estado->nombre);
        $this->assertSame('borrador', $compartida->fresh()->estado->nombre);
        $this->assertTrue($soloDeEste->actualizaciones()->where('mensaje', 'like', 'Eliminada junto con el plan%')->exists());
    }

    #[Test]
    public function quitar_una_tarea_de_su_unico_plan_la_borra(): void
    {
        $plan = $this->plan();
        $otroPlan = $this->plan();
        $soloDeEste = $this->tarea($plan);
        $compartida = $this->tarea($plan, $otroPlan);

        Livewire::actingAs($this->gerente)
            ->test(GestionTareas::class, ['plan' => $plan])
            ->call('activarEdicion')
            ->call('quitar', $soloDeEste->id)
            ->call('quitar', $compartida->id)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('borrado', $soloDeEste->fresh()->estado->nombre);
        $this->assertSame('borrador', $compartida->fresh()->estado->nombre);
    }

    #[Test]
    public function quitar_la_unica_tarea_de_un_plan_avisa_que_queda_borrada(): void
    {
        $plan = $this->plan();
        $otroPlan = $this->plan();
        $soloDeEste = $this->tarea($plan);
        $compartida = $this->tarea($plan, $otroPlan);

        Livewire::actingAs($this->gerente)
            ->test(GestionTareas::class, ['plan' => $plan])
            ->call('activarEdicion')
            ->assertViewHas('quedanBorradas', [])
            ->call('quitar', $compartida->id)
            ->assertViewHas('quedanBorradas', [])
            ->call('quitar', $soloDeEste->id)
            ->assertViewHas('quedanBorradas', [$soloDeEste->nombre])
            ->assertSeeHtml('quedan sin plan y se borran');
    }

    #[Test]
    public function una_propuesta_aplicada_que_quita_la_tarea_de_su_unico_plan_la_borra(): void
    {
        $plan = $this->plan('validado');
        $tarea = $this->tarea($plan);
        $propuesta = $plan->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Quitar tarea',
            'estado_id' => Estado::validado()->id,
            'data' => ['tipo' => 'cambio', 'relaciones' => ['tareas' => ['detach' => [$tarea->id]]]],
        ]);

        $propuesta->aplicarCambios($this->gerente);

        $this->assertSame('borrado', $tarea->fresh()->estado->nombre);
    }

    #[Test]
    public function el_menu_no_tiene_tareas_y_la_ficha_vuelve_al_plan(): void
    {
        $plan = $this->plan();
        $tarea = $this->tarea($plan);

        $this->actingAs($this->gerente)->get(route('gestionriesgos.tareas.show', $tarea))
            ->assertOk()
            ->assertSee('Volver al plan')
            ->assertSee(route('gestionriesgos.planes.show', $plan), false);

        $this->assertNotContains('gestionriesgos.tareas.index', collect(config('sidebar'))->flatten()->all());
    }
}
