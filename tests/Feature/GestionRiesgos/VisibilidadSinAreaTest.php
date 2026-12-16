<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use App\Policies\GestionRiesgos\ObjetivoPolicy;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Visibilidad de entidades "sin área" (area_id null): Objetivo, Control,
 * PlanAccion y Tarea comparten HasVisibilityScope y la misma forma de Policy.
 * Regla: mientras el elemento no cruza a validado/aprobado (público para
 * todos), "sin área" NO es "visible para cualquiera" — lo gestionan el
 * responsable (user_id) y quien administra el área de ese responsable, igual
 * que si el elemento tuviera esa área. Bug original: el scope no contemplaba
 * este caso y el creador no veía su propio borrador sin área en el listado.
 *
 * Jerarquía usada:
 *   comite (raíz)
 *   ├── gerA
 *   │   ├── sectA1  ← nacho (empleado, crea el elemento sin área)
 *   │   └── sectA2  ← tito  (empleado, hermano de nacho)
 *   └── gerB         ← grassi (gerente, sin relación con nacho)
 */
#[Group('gestionriesgos-acceso')]
class VisibilidadSinAreaTest extends TestCase
{
    private Area $comite;

    private Area $gerA;

    private Area $gerB;

    private Area $sectA1;

    private Area $sectA2;

    private User $lucia;   // comité

    private User $canela;  // gerente – gerA (ancestro de nacho)

    private User $nacho;   // empleado – sectA1 (crea el elemento sin área)

    private User $tito;    // empleado – sectA2 (hermano de nacho)

    private User $grassi;  // gerente – gerB (sin relación con nacho)

    private int $borradorId;

    private int $validadoId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EstadoRiesgoSeeder::class);

        $this->comite = Area::factory()->gerencia()->create(['nombre' => 'Comité', 'area_id' => null]);
        $this->gerA = Area::factory()->gerencia()->create(['nombre' => 'Ger. A', 'area_id' => $this->comite->id]);
        $this->gerB = Area::factory()->gerencia()->create(['nombre' => 'Ger. B', 'area_id' => $this->comite->id]);
        $this->sectA1 = Area::factory()->create(['nombre' => 'Sector A1', 'area_id' => $this->gerA->id]);
        $this->sectA2 = Area::factory()->create(['nombre' => 'Sector A2', 'area_id' => $this->gerA->id]);

        $this->lucia = User::factory()->comite()->create(['area_id' => $this->comite->id]);
        $this->canela = User::factory()->responsablePrimario()->create(['area_id' => $this->gerA->id]);
        $this->nacho = User::factory()->colaborador()->create(['area_id' => $this->sectA1->id]);
        $this->tito = User::factory()->colaborador()->create(['area_id' => $this->sectA2->id]);
        $this->grassi = User::factory()->responsablePrimario()->create(['area_id' => $this->gerB->id]);

        $this->borradorId = Estado::borrador()->id;
        $this->validadoId = Estado::validado()->id;
    }

    private function objetivo(int $estadoId, User $responsable): Objetivo
    {
        return Objetivo::create([
            'nombre' => 'Objetivo sin área',
            'estado_id' => $estadoId,
            'area_id' => null,
            'user_id' => $responsable->id,
        ]);
    }

    private function policy(): ObjetivoPolicy
    {
        return new ObjetivoPolicy;
    }

    // -------------------------------------------------------
    // Caso reportado: el creador ve su propio borrador sin área
    // -------------------------------------------------------

    #[Test]
    public function creador_ve_en_el_listado_su_borrador_sin_area(): void
    {
        $o = $this->objetivo($this->borradorId, $this->nacho);

        $ids = Objetivo::visiblePara($this->nacho)->pluck('id')->toArray();
        $this->assertContains($o->id, $ids);
    }

    #[Test]
    public function gerente_del_responsable_ve_y_gestiona_el_borrador_sin_area(): void
    {
        // canela es gerente de gerA, ancestro de sectA1 donde está nacho
        $o = $this->objetivo($this->borradorId, $this->nacho);

        $ids = Objetivo::visiblePara($this->canela)->pluck('id')->toArray();
        $this->assertContains($o->id, $ids);
        $this->assertTrue($this->policy()->update($this->canela, $o));
    }

    #[Test]
    public function gerente_sin_relacion_con_el_responsable_no_ve_ni_gestiona_el_borrador_sin_area(): void
    {
        // grassi (gerB) no tiene ninguna relación de jerarquía con nacho (sectA1, gerA)
        $o = $this->objetivo($this->borradorId, $this->nacho);

        $ids = Objetivo::visiblePara($this->grassi)->pluck('id')->toArray();
        $this->assertNotContains($o->id, $ids);
        $this->assertFalse($this->policy()->view($this->grassi, $o));
        $this->assertFalse($this->policy()->update($this->grassi, $o));
    }

    #[Test]
    public function comite_no_ve_borrador_sin_area(): void
    {
        $o = $this->objetivo($this->borradorId, $this->nacho);

        $ids = Objetivo::visiblePara($this->lucia)->pluck('id')->toArray();
        $this->assertNotContains($o->id, $ids);
        $this->assertFalse($this->policy()->view($this->lucia, $o));
    }

    #[Test]
    public function validado_sin_area_es_publico_para_todos(): void
    {
        $o = $this->objetivo($this->validadoId, $this->nacho);

        $this->assertContains($o->id, Objetivo::visiblePara($this->grassi)->pluck('id')->toArray());
        $this->assertContains($o->id, Objetivo::visiblePara($this->lucia)->pluck('id')->toArray());
    }

    #[Test]
    public function una_subarea_del_responsable_ve_el_borrador_sin_area_pero_no_lo_gestiona(): void
    {
        // D-090: la columna también baja. sub cuelga de sectA1, donde está el responsable.
        $sub = Area::factory()->create(['nombre' => 'Sub A1', 'area_id' => $this->sectA1->id]);
        $deSub = User::factory()->colaborador()->create(['area_id' => $sub->id]);
        $o = $this->objetivo($this->borradorId, $this->nacho);

        $this->assertContains($o->id, Objetivo::visiblePara($deSub)->pluck('id')->toArray());
        $this->assertTrue($this->policy()->view($deSub, $o));
        $this->assertFalse($this->policy()->update($deSub, $o));
        $this->assertNotContains($o->id, Objetivo::visiblePara($this->tito)->pluck('id')->toArray());
    }

    // -------------------------------------------------------
    // Regresión: mismo patrón en Control, PlanAccion y Tarea
    // -------------------------------------------------------

    #[Test]
    public function control_sin_area_sigue_el_mismo_patron(): void
    {
        $c = Control::create([
            'nombre' => 'C sin área',
            'mitigacion_default' => 5,
            'estado_id' => $this->borradorId,
            'area_id' => null,
            'user_id' => $this->nacho->id,
        ]);

        $this->assertContains($c->id, Control::visiblePara($this->nacho)->pluck('id')->toArray());
        $this->assertContains($c->id, Control::visiblePara($this->canela)->pluck('id')->toArray());
        $this->assertNotContains($c->id, Control::visiblePara($this->grassi)->pluck('id')->toArray());
    }

    #[Test]
    public function plan_accion_sin_area_sigue_el_mismo_patron(): void
    {
        $p = PlanAccion::create([
            'nombre' => 'Plan sin área',
            'estado_id' => $this->borradorId,
            'area_id' => null,
            'user_id' => $this->nacho->id,
        ]);

        $this->assertContains($p->id, PlanAccion::visiblePara($this->nacho)->pluck('id')->toArray());
        $this->assertContains($p->id, PlanAccion::visiblePara($this->canela)->pluck('id')->toArray());
        $this->assertNotContains($p->id, PlanAccion::visiblePara($this->grassi)->pluck('id')->toArray());
    }

    #[Test]
    public function tarea_sin_area_sigue_el_mismo_patron(): void
    {
        $t = Tarea::create([
            'nombre' => 'Tarea sin área',
            'estado_id' => $this->borradorId,
            'area_id' => null,
            'user_id' => $this->nacho->id,
        ]);

        $this->assertContains($t->id, Tarea::visiblePara($this->nacho)->pluck('id')->toArray());
        $this->assertContains($t->id, Tarea::visiblePara($this->canela)->pluck('id')->toArray());
        $this->assertNotContains($t->id, Tarea::visiblePara($this->grassi)->pluck('id')->toArray());
    }
}
