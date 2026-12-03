<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Reuniones del comité (D-061): ABM sólo para coordinación del comité y admin del módulo
 * (permiso GestionRiesgos/Comites/Gestionar), y la ficha con lo resuelto en cada reunión.
 */
#[Group('gestionriesgos-flujo')]
class ReunionComiteTest extends TestCase
{
    private Area $gerencia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
    }

    private function usuario(string $estado): User
    {
        return User::factory()->{$estado}()->create(['area_id' => $this->gerencia->id]);
    }

    public static function conAcceso(): array
    {
        return ['coordinación del comité' => ['comite'], 'admin de gestión de riesgos' => ['adminGestionRiesgos']];
    }

    public static function sinAcceso(): array
    {
        return [
            'colaborador' => ['colaborador'],
            'responsable primario' => ['responsablePrimario'],
            'auditor' => ['auditor'],
        ];
    }

    #[Test]
    #[DataProvider('conAcceso')]
    public function comite_y_admin_dan_de_alta_editan_y_borran_reuniones(string $estado): void
    {
        $usuario = $this->usuario($estado);

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.index'))->assertOk();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.create'))->assertOk();

        $this->actingAs($usuario)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '12/2026', 'fecha' => '2026-11-05'])
            ->assertSessionHasNoErrors();
        $reunion = ReunionComite::where('numero', '12/2026')->sole();
        $this->assertSame('2026-11-05', $reunion->fecha->toDateString());

        $this->actingAs($usuario)
            ->patch(route('gestionriesgos.reuniones-comite.update', $reunion), ['numero' => '13/2026', 'fecha' => '2026-11-06'])
            ->assertSessionHasNoErrors();
        $this->assertSame('13/2026', $reunion->fresh()->numero);

        $this->actingAs($usuario)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))
            ->assertRedirect(route('gestionriesgos.reuniones-comite.index'));
        $this->assertNull($reunion->fresh());
    }

    #[Test]
    #[DataProvider('sinAcceso')]
    public function sin_rol_de_comite_ni_admin_no_accede_a_las_reuniones(string $estado): void
    {
        $usuario = $this->usuario($estado);
        $reunion = ReunionComite::create(['numero' => '1', 'fecha' => '2026-10-01']);

        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.index'))->assertForbidden();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.create'))->assertForbidden();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.show', $reunion))->assertForbidden();
        $this->actingAs($usuario)->get(route('gestionriesgos.reuniones-comite.edit', $reunion))->assertForbidden();
        $this->actingAs($usuario)->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '2', 'fecha' => '2026-10-01'])->assertForbidden();
        $this->actingAs($usuario)->patch(route('gestionriesgos.reuniones-comite.update', $reunion), ['numero' => '3', 'fecha' => '2026-10-01'])->assertForbidden();
        $this->actingAs($usuario)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))->assertForbidden();

        $this->assertSame(1, ReunionComite::count());
        $this->assertSame('1', $reunion->fresh()->numero);
    }

    #[Test]
    public function el_numero_es_unico_y_la_fecha_no_puede_ser_futura(): void
    {
        $comite = $this->usuario('comite');
        $existente = ReunionComite::create(['numero' => '7', 'fecha' => '2026-10-01']);

        $this->actingAs($comite)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '7', 'fecha' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['numero', 'fecha']);
        $this->actingAs($comite)
            ->post(route('gestionriesgos.reuniones-comite.store'), ['numero' => '', 'fecha' => ''])
            ->assertSessionHasErrors(['numero', 'fecha']);

        // Al editar, su propio número no cuenta como repetido.
        $this->actingAs($comite)
            ->patch(route('gestionriesgos.reuniones-comite.update', $existente), ['numero' => '7', 'fecha' => '2026-10-02'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ReunionComite::count());
    }

    #[Test]
    public function una_reunion_con_aprobaciones_no_se_borra(): void
    {
        $comite = $this->usuario('comite');
        $reunion = ReunionComite::create(['numero' => '5', 'fecha' => '2026-10-01']);
        $control = Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $reunion->id]]);

        $this->assertFalse($comite->can('delete', $reunion));
        $this->actingAs($comite)->delete(route('gestionriesgos.reuniones-comite.destroy', $reunion))->assertForbidden();
        $this->assertNotNull($reunion->fresh());
    }

    #[Test]
    public function la_ficha_muestra_lo_resuelto_en_la_reunion(): void
    {
        $comite = $this->usuario('comite');
        $reunion = ReunionComite::create(['numero' => '9', 'fecha' => '2026-10-01']);
        $otra = ReunionComite::create(['numero' => '10', 'fecha' => '2026-10-02']);

        $enEsta = Control::factory()->valorado()->create(['nombre' => 'Control de esta reunión', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $enOtra = Control::factory()->valorado()->create(['nombre' => 'Control de otra reunión', 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $enEsta), ['comite' => ['reunion_id' => $reunion->id]]);
        $this->actingAs($comite)->post(route('gestionriesgos.controles.aprobar', $enOtra), ['comite' => ['reunion_id' => $otra->id]]);

        // Un cambio forzado del comité sobre lo aprobado también queda en la reunión.
        Actualizacion::registrarCambioCampos($enEsta->fresh(), $comite, 'Ajuste de nombre', ['nombre' => 'Control ajustado'], ['reunion_id' => $reunion->id]);

        $this->actingAs($comite)->get(route('gestionriesgos.reuniones-comite.show', $reunion))
            ->assertOk()
            ->assertSee('Reunión de comité N° 9')
            ->assertSee('Controles')
            ->assertSee(route('gestionriesgos.controles.show', $enEsta))
            ->assertSee('Aprobado por')
            ->assertSee('Ajuste de nombre')
            ->assertDontSee('Control de otra reunión');
    }
}
