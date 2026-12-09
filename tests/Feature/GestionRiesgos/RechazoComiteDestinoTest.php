<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Livewire\GestionRiesgos\Actualizaciones\GestionActualizaciones;
use App\Models\GestionRiesgos\Actualizacion;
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
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-083: lo que espera al comité (validado) lo rechaza el comité en una reunión, y elige
 * si vuelve a borrador o se borra. Quien lo envió puede cancelar el envío antes de la
 * reunión: vuelve a borrador, sin dictamen. Un borrador se rechaza como siempre (se borra).
 */
#[Group('gestionriesgos-flujo')]
class RechazoComiteDestinoTest extends TestCase
{
    private Area $gerencia;

    private User $comite;

    private User $gerente;

    private ReunionComite $reunion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->reunion = ReunionComite::create(['numero' => '7', 'fecha' => today()]);
    }

    /** @return array<string, Model> prefijo de ruta => elemento validado */
    private function elementosValidados(): array
    {
        $validado = Estado::validado()->id;

        return [
            'riesgos' => Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]),
            'controles' => Control::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => $validado]),
            'objetivos' => Objetivo::create(['nombre' => 'Objetivo', 'estado_id' => $validado, 'area_id' => $this->gerencia->id, 'user_id' => $this->gerente->id]),
            'planes' => PlanAccion::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => $validado]),
            'tareas' => Tarea::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => $validado]),
        ];
    }

    private function rechazar(string $prefijo, Model $elemento, array $datos, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->comite)
            ->post(route("gestionriesgos.{$prefijo}.rechazar", $elemento), ['motivo' => 'No cumple con la política'] + $datos);
    }

    #[Test]
    public function el_comite_elige_si_lo_rechazado_vuelve_a_borrador_o_se_borra(): void
    {
        foreach (['borrador', 'borrado'] as $destino) {
            foreach ($this->elementosValidados() as $prefijo => $elemento) {
                $this->rechazar($prefijo, $elemento, ['comite' => ['reunion_id' => $this->reunion->id], 'destino' => $destino])
                    ->assertSessionHasNoErrors();

                $this->assertSame($destino, $elemento->fresh()->estado->nombre, "{$prefijo} → {$destino}");
                $registro = $elemento->actualizaciones()->latest('id')->first();
                $this->assertSame('rechazo', $registro->data['tipo'], $prefijo);
                $this->assertSame($destino, $registro->data['destino'], $prefijo);
                $this->assertSame($this->reunion->id, $registro->reunion_comite_id, $prefijo);
            }
        }
    }

    #[Test]
    public function el_rechazo_del_comite_exige_reunion_y_destino(): void
    {
        $casos = [
            'sin reunión' => [['destino' => 'borrador'], 'comite.reunion_id'],
            'sin destino' => [['comite' => ['reunion_id' => $this->reunion->id]], 'destino'],
            'destino inválido' => [['comite' => ['reunion_id' => $this->reunion->id], 'destino' => 'aprobado'], 'destino'],
        ];

        foreach ($casos as $caso => [$datos, $error]) {
            $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]);

            $this->rechazar('riesgos', $riesgo, $datos)->assertSessionHasErrors($error);
            $this->assertSame('validado', $riesgo->fresh()->estado->nombre, $caso);
        }
    }

    #[Test]
    public function el_rechazo_de_un_borrador_lo_borra_sin_pedir_reunion(): void
    {
        $riesgo = Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id]);

        $this->rechazar('riesgos', $riesgo, [], $this->gerente)->assertSessionHasNoErrors();

        $this->assertSame('borrado', $riesgo->fresh()->estado->nombre);
        $this->assertNull($riesgo->actualizaciones()->latest('id')->first()->reunion_comite_id);
    }

    #[Test]
    public function devuelto_a_borrador_se_puede_volver_a_rechazar_y_se_borra(): void
    {
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar, 'validado_por_id' => $this->gerente->id, 'validado_en' => now()]);

        $this->rechazar('riesgos', $riesgo, ['comite' => ['reunion_id' => $this->reunion->id], 'destino' => 'borrador']);
        $riesgo->refresh();
        $this->assertSame('borrador', $riesgo->estado->nombre);
        $this->assertNull($riesgo->validado_por_id, 'Vuelve sin las marcas de envío.');

        $this->rechazar('riesgos', $riesgo, [], $this->gerente)->assertSessionHasNoErrors();
        $this->assertSame('borrado', $riesgo->fresh()->estado->nombre);
    }

    #[Test]
    public function solo_quien_envia_cancela_el_envio_y_solo_mientras_espera_al_comite(): void
    {
        foreach ($this->elementosValidados() as $prefijo => $elemento) {
            // El comité no cancela envíos: dictamina.
            $this->actingAs($this->comite)->post(route("gestionriesgos.{$prefijo}.cancelar-envio", $elemento))->assertForbidden();

            $this->actingAs($this->gerente)->post(route("gestionriesgos.{$prefijo}.cancelar-envio", $elemento), ['motivo' => 'Falta revisar'])
                ->assertSessionHasNoErrors();
            $this->assertSame('borrador', $elemento->fresh()->estado->nombre, $prefijo);
            $registro = $elemento->actualizaciones()->latest('id')->first();
            $this->assertSame('envio_cancelado', $registro->data['tipo'], $prefijo);

            // Ya en borrador, no hay envío que cancelar.
            $this->actingAs($this->gerente)->post(route("gestionriesgos.{$prefijo}.cancelar-envio", $elemento))->assertForbidden();
        }
    }

    #[Test]
    public function un_gerente_de_otra_gerencia_no_cancela_el_envio(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Administración']);
        $ajeno = User::factory()->responsablePrimario()->create(['area_id' => $otra->id]);
        $riesgo = Riesgo::factory()->validado()->create(['area_id' => $this->gerencia->id, 'respuesta' => RespuestaRiesgo::Evitar]);

        $this->actingAs($ajeno)->post(route('gestionriesgos.riesgos.cancelar-envio', $riesgo))->assertForbidden();
        $this->assertSame('validado', $riesgo->fresh()->estado->nombre);
    }

    /** Propuesta de cambio de nombre sobre un riesgo aprobado, ya enviada a comité. */
    private function propuestaEnComite(Riesgo $riesgo): Actualizacion
    {
        return $riesgo->actualizaciones()->create([
            'user_id' => $this->gerente->id,
            'mensaje' => 'Cambio de nombre',
            'estado_id' => Estado::validado()->id,
            'validado_por_id' => $this->gerente->id,
            'validado_en' => now(),
            'data' => ['tipo' => 'cambio', 'campos' => ['nombre' => 'Nombre nuevo'], 'diff' => ['campos' => ['nombre' => ['antes' => $riesgo->nombre, 'despues' => 'Nombre nuevo']]]],
        ]);
    }

    #[Test]
    public function el_comite_devuelve_una_propuesta_a_borrador_y_queda_registrada_la_reunion(): void
    {
        $riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->gerencia->id]);
        $propuesta = $this->propuestaEnComite($riesgo);

        Livewire::actingAs($this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            ->call('resolver', $propuesta->id, 'rechazar', 'Falta el fundamento', ['reunion_id' => $this->reunion->id], 'borrador');

        $propuesta->refresh();
        $this->assertSame('borrador', $propuesta->estado->nombre);
        $this->assertNull($propuesta->validado_por_id);
        $this->assertNull($propuesta->rechazado_por_id, 'Sigue viva: no es una propuesta rechazada.');
        $registro = $riesgo->actualizaciones()->where('data->tipo', 'rechazo')->sole();
        $this->assertSame($this->reunion->id, $registro->reunion_comite_id);
        $this->assertSame($propuesta->id, $registro->data['propuesta_id']);
    }

    #[Test]
    public function el_comite_no_rechaza_una_propuesta_sin_reunion(): void
    {
        $riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->gerencia->id]);
        $propuesta = $this->propuestaEnComite($riesgo);

        Livewire::actingAs($this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            ->call('resolver', $propuesta->id, 'rechazar', 'Falta el fundamento', [], 'borrado')
            ->assertHasErrors('comite');

        $this->assertSame('validado', $propuesta->fresh()->estado->nombre);
    }

    #[Test]
    public function cancelar_el_envio_de_una_propuesta_la_devuelve_a_borrador(): void
    {
        $riesgo = Riesgo::factory()->aprobado()->create(['area_id' => $this->gerencia->id]);
        $propuesta = $this->propuestaEnComite($riesgo);

        Livewire::actingAs($this->comite)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            ->call('resolver', $propuesta->id, 'cancelar_envio')
            ->assertForbidden();

        Livewire::actingAs($this->gerente)
            ->test(GestionActualizaciones::class, ['modelType' => 'riesgo', 'modelId' => $riesgo->id])
            ->call('resolver', $propuesta->id, 'cancelar_envio');

        $this->assertSame('borrador', $propuesta->fresh()->estado->nombre);
        $this->assertTrue($riesgo->actualizaciones()->where('data->tipo', 'envio_cancelado')->exists());
    }
}
