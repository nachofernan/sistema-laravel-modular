<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El comité rechaza lo validado que le llega para aprobar (D-031): rechazo
 * definitivo, con motivo, en las cinco entidades. No rechaza borradores (eso es del
 * gerente) y no deja rechazar un plan u objetivo que un riesgo vigente necesita.
 */
#[Group('gestionriesgos-flujo')]
class RechazoComiteTest extends TestCase
{
    private Area $gerencia;

    private User $comite;

    private User $gerente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
    }

    /** Rechazo del comité sobre algo validado (D-083): en una reunión, y se borra. */
    private function dictamen(string $motivo): array
    {
        $reunion = ReunionComite::firstOrCreate(['numero' => '1'], ['fecha' => today()]);

        return ['motivo' => $motivo, 'comite' => ['reunion_id' => $reunion->id], 'destino' => 'borrado'];
    }

    private function objetivo(string $estado): Objetivo
    {
        return Objetivo::create([
            'nombre' => 'Objetivo '.$estado,
            'estado_id' => Estado::where('nombre', $estado)->value('id'),
            'area_id' => $this->gerencia->id,
            'user_id' => $this->gerente->id,
        ]);
    }

    private function plan(string $estado): PlanAccion
    {
        return PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::where('nombre', $estado)->value('id')]);
    }

    /** @return array<string, Model> prefijo de ruta => elemento validado */
    private function elementosValidados(): array
    {
        $validado = Estado::validado()->id;

        return [
            'riesgos' => Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]),
            'controles' => Control::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => $validado]),
            'objetivos' => $this->objetivo('validado'),
            'planes' => $this->plan('validado'),
            'tareas' => Tarea::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => $validado]),
        ];
    }

    #[Test]
    public function el_comite_rechaza_lo_validado_de_cualquier_tipo(): void
    {
        foreach ($this->elementosValidados() as $prefijo => $elemento) {
            $this->actingAs($this->comite)
                ->post(route("gestionriesgos.{$prefijo}.rechazar", $elemento), $this->dictamen('No cumple con la política'))
                ->assertSessionHasNoErrors();

            $elemento->refresh();
            $this->assertSame('borrado', $elemento->estado->nombre, "{$prefijo}: debería quedar rechazado");
            $registro = $elemento->actualizaciones()->latest('id')->first();
            $this->assertSame('rechazo', $registro->data['tipo']);
            $this->assertSame('No cumple con la política', $registro->motivo_rechazo);
            $this->assertEquals($this->comite->id, $registro->rechazado_por_id);
        }
    }

    #[Test]
    public function el_comite_no_rechaza_un_borrador(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $this->assertFalse($this->comite->can('rechazar', $riesgo));
        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.riesgos.rechazar', $riesgo), ['motivo' => 'Intento'])
            ->assertForbidden();
    }

    #[Test]
    public function un_gerente_no_rechaza_lo_validado(): void
    {
        foreach ($this->elementosValidados() as $prefijo => $elemento) {
            $this->assertFalse($this->gerente->can('rechazar', $elemento), $prefijo);
        }

        $tarea = Tarea::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.tareas.rechazar', $tarea), ['motivo' => 'Intento'])
            ->assertForbidden();
    }

    #[Test]
    public function no_se_rechaza_el_unico_plan_valido_de_un_riesgo_validado_que_mitiga(): void
    {
        $plan = $this->plan('validado');
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Mitigar]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.planes.rechazar', $plan), $this->dictamen('No sirve'))
            ->assertSessionHas('error');
        $this->assertSame('validado', $plan->fresh()->estado->nombre);

        // Con otro plan vigente, el riesgo sigue cumpliendo y se puede rechazar.
        $riesgo->planesAccion()->attach($this->plan('aprobado')->id);
        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.planes.rechazar', $plan), $this->dictamen('No sirve'))
            ->assertSessionMissing('error');
        $this->assertSame('borrado', $plan->fresh()->estado->nombre);
    }

    #[Test]
    public function no_se_rechaza_el_unico_objetivo_valido_de_un_riesgo_validado(): void
    {
        $objetivo = $this->objetivo('validado');
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]);
        $riesgo->objetivos()->attach($objetivo->id);

        $this->actingAs($this->comite)
            ->post(route('gestionriesgos.objetivos.rechazar', $objetivo), $this->dictamen('No aplica'))
            ->assertSessionHas('error');
        $this->assertSame('validado', $objetivo->fresh()->estado->nombre);
    }
}
