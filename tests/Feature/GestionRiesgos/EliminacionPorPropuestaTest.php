<?php

namespace Tests\Feature\GestionRiesgos;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Eliminación por propuesta de control, objetivo, plan de acción y tarea (D-047,
 * D-058), como la del riesgo: sólo lo aprobado, con motivo obligatorio, y queda
 * borrado cuando lo aprueba el comité. Lo aprobado ya no se borra directo.
 * Propuesto solo, se elimina aunque otros elementos dependan de él: la
 * inconsistencia aparece en esos elementos.
 */
#[Group('gestionriesgos-flujo')]
class EliminacionPorPropuestaTest extends TestCase
{
    private Area $gerencia;

    private User $gerente;

    private User $comite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia A']);
        $this->gerente = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => null]);
    }

    private function crear(string $prefijo, string $estado = 'aprobado'): Model
    {
        $datos = ['area_id' => $this->gerencia->id, 'user_id' => $this->gerente->id, 'estado_id' => Estado::where('nombre', $estado)->firstOrFail()->id];

        return match ($prefijo) {
            'controles' => Control::factory()->create($datos),
            'objetivos' => Objetivo::create($datos + ['nombre' => 'Objetivo']),
            'planes' => PlanAccion::factory()->create($datos),
            'tareas' => Tarea::factory()->create($datos),
        };
    }

    private function proponer(User $user, string $prefijo, Model $elemento, array $datos = [])
    {
        return $this->actingAs($user)->post(route("gestionriesgos.{$prefijo}.eliminacion", $elemento), $datos + ['observaciones' => 'Ya no existe.']);
    }

    /** El responsable primario valida su propuesta: su "enviar al comité" (D-072). */
    private function validar(Model $elemento): void
    {
        $this->actingAs($this->gerente)
            ->post(route('gestionriesgos.actualizaciones.validar', Actualizacion::eliminacionPendienteDe($elemento)))
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function el_gerente_propone_y_queda_borrado_cuando_aprueba_el_comite(): void
    {
        foreach (['controles', 'objetivos', 'planes', 'tareas'] as $prefijo) {
            $elemento = $this->crear($prefijo);

            $this->proponer($this->gerente, $prefijo, $elemento)
                ->assertRedirect(route("gestionriesgos.{$prefijo}.show", $elemento));

            $propuesta = Actualizacion::eliminacionPendienteDe($elemento);
            $this->assertSame('borrador', $propuesta->estado->nombre, $prefijo);
            $this->assertSame('aprobado', $elemento->fresh()->estado->nombre, $prefijo);

            $this->validar($elemento);

            $this->actingAs($this->comite)->post(route('gestionriesgos.actualizaciones.aprobar', $propuesta));

            $this->assertSame('borrado', $elemento->fresh()->estado->nombre, $prefijo);
        }
    }

    #[Test]
    public function sin_motivo_no_se_registra(): void
    {
        $control = $this->crear('controles');

        $this->proponer($this->gerente, 'controles', $control, ['observaciones' => ''])
            ->assertSessionHasErrors('observaciones');

        $this->assertNull(Actualizacion::eliminacionPendienteDe($control));
    }

    #[Test]
    public function el_comite_elimina_en_el_acto(): void
    {
        $tarea = $this->crear('tareas');

        // Las tareas no tienen listado (D-078): vuelve al de planes.
        $this->proponer($this->comite, 'tareas', $tarea)->assertRedirect(route('gestionriesgos.planes.index'));

        $this->assertSame('borrado', $tarea->fresh()->estado->nombre);
    }

    #[Test]
    public function quien_no_gestiona_el_area_o_el_auditor_reciben_403(): void
    {
        $otra = Area::factory()->gerencia()->create(['nombre' => 'Gerencia B']);
        $ajeno = User::factory()->responsablePrimario()->create(['area_id' => $otra->id]);
        $auditor = User::factory()->auditor()->create(['area_id' => $otra->id]);

        foreach (['controles', 'objetivos', 'planes', 'tareas'] as $prefijo) {
            $elemento = $this->crear($prefijo);
            $this->proponer($ajeno, $prefijo, $elemento)->assertForbidden();
            $this->proponer($auditor, $prefijo, $elemento)->assertForbidden();
            $this->assertNull(Actualizacion::eliminacionPendienteDe($elemento));
        }
    }

    #[Test]
    public function no_se_propone_dos_veces_ni_sobre_lo_que_no_esta_aprobado(): void
    {
        $objetivo = $this->crear('objetivos');
        $this->proponer($this->gerente, 'objetivos', $objetivo);
        $this->proponer($this->gerente, 'objetivos', $objetivo)->assertForbidden();

        $borrador = $this->crear('objetivos', 'borrador');
        $this->proponer($this->gerente, 'objetivos', $borrador)->assertForbidden();
    }

    #[Test]
    public function lo_aprobado_no_se_borra_directo_y_el_borrador_si(): void
    {
        foreach (['controles', 'objetivos', 'planes', 'tareas'] as $prefijo) {
            $aprobado = $this->crear($prefijo);
            $this->actingAs($this->gerente)->delete(route("gestionriesgos.{$prefijo}.destroy", $aprobado))->assertForbidden();
            $this->assertNotSoftDeleted($aprobado);

            $borrador = $this->crear($prefijo, 'borrador');
            $this->actingAs($this->gerente)->delete(route("gestionriesgos.{$prefijo}.destroy", $borrador))->assertRedirect();
            $this->assertSoftDeleted($borrador);
        }
    }

    #[Test]
    public function un_control_compartido_se_elimina_por_propuesta_propia(): void
    {
        $control = $this->crear('controles');
        foreach (range(1, 2) as $i) {
            Riesgo::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id])
                ->controles()->attach($control->id);
        }

        $this->proponer($this->gerente, 'controles', $control);
        $this->validar($control);
        $this->actingAs($this->comite)->post(route('gestionriesgos.actualizaciones.aprobar', Actualizacion::eliminacionPendienteDe($control)));

        $this->assertSame('borrado', $control->fresh()->estado->nombre);
    }

    #[Test]
    public function un_plan_que_es_el_unico_de_un_riesgo_se_elimina_por_propuesta_propia(): void
    {
        $plan = $this->crear('planes');
        $riesgo = Riesgo::factory()->create([
            'area_id' => $this->gerencia->id,
            'estado_id' => Estado::aprobado()->id,
            'respuesta' => RespuestaRiesgo::Mitigar,
        ]);
        $riesgo->planesAccion()->attach($plan->id);

        $this->proponer($this->gerente, 'planes', $plan);
        $this->validar($plan);
        $this->actingAs($this->comite)->post(route('gestionriesgos.actualizaciones.aprobar', Actualizacion::eliminacionPendienteDe($plan)));

        $this->assertSame('borrado', $plan->fresh()->estado->nombre);
    }

    #[Test]
    public function la_ficha_muestra_el_modal_solo_a_quien_puede_proponer(): void
    {
        $plan = $this->crear('planes');
        $auditor = User::factory()->auditor()->create(['area_id' => $this->gerencia->id]);

        $this->actingAs($this->gerente)->get(route('gestionriesgos.planes.show', $plan))
            ->assertOk()->assertSee(route('gestionriesgos.planes.eliminacion', $plan), false);
        $this->actingAs($auditor)->get(route('gestionriesgos.planes.show', $plan))
            ->assertOk()->assertDontSee(route('gestionriesgos.planes.eliminacion', $plan), false);
    }
}
