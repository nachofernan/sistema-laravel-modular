<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\TipoRiesgo;
use App\Models\User;
use App\Policies\GestionRiesgos\RiesgoPolicy;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifica las reglas de visibilidad jerárquica por rol y estado.
 *
 * Jerarquía usada en los tests:
 *   comite (raíz)
 *   ├── gerAdmin
 *   │   ├── sectA   ← nacho (empleado)
 *   │   └── sectB   ← tito  (empleado, hermano de nacho)
 *   └── gerProd
 *       └── sectC   ← nocetti (empleado)
 *
 * Reglas:
 *   aprobado/validado → todos lo ven
 *   borrador/borrado → la columna del área del elemento (D-090): ella, sus sub-áreas y sus
 *     ancestros hasta la gerencia inclusive. Hermanos no; por encima de la gerencia no;
 *     comité (sin doble rol) nadie. Ver no habilita gestionar.
 *   Los casos de columna (casosColumna()) agregan Coordinación → Área A/B dentro de gerAdmin,
 *   una gerencia anidada y un usuario en el área raíz.
 */
#[Group('gestionriesgos-acceso')]
class VisibilidadTest extends TestCase
{
    private Area $comite;

    private Area $gerAdmin;

    private Area $gerProd;

    private Area $sectA;

    private Area $sectB;

    private Area $sectC;

    private User $lucia;    // comité   – comite

    private User $canela;   // gerente  – gerAdmin

    private User $nacho;    // empleado – sectA

    private User $tito;     // empleado – sectB (hermano de nacho)

    private User $grassi;   // gerente  – gerProd

    private User $nocetti;  // empleado – sectC

    private int $borradorId;

    private int $validadoId;

    private int $aprobadoId;

    private int $borradoId;

    private TipoRiesgo $tipo;

    // -------------------------------------------------------
    // Setup
    // -------------------------------------------------------

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EstadoRiesgoSeeder::class);

        $this->comite = Area::factory()->gerencia()->create(['nombre' => 'Comité',     'area_id' => null]);
        $this->gerAdmin = Area::factory()->gerencia()->create(['nombre' => 'Ger. Admin', 'area_id' => $this->comite->id]);
        $this->gerProd = Area::factory()->gerencia()->create(['nombre' => 'Ger. Prod',  'area_id' => $this->comite->id]);
        $this->sectA = Area::factory()->create(['nombre' => 'Sector A',   'area_id' => $this->gerAdmin->id]);
        $this->sectB = Area::factory()->create(['nombre' => 'Sector B',   'area_id' => $this->gerAdmin->id]);
        $this->sectC = Area::factory()->create(['nombre' => 'Sector C',   'area_id' => $this->gerProd->id]);

        $this->lucia = User::factory()->comite()->create(['area_id' => $this->comite->id]);
        $this->canela = User::factory()->responsablePrimario()->create(['area_id' => $this->gerAdmin->id]);
        $this->nacho = User::factory()->colaborador()->create(['area_id' => $this->sectA->id]);
        $this->tito = User::factory()->colaborador()->create(['area_id' => $this->sectB->id]);
        $this->grassi = User::factory()->responsablePrimario()->create(['area_id' => $this->gerProd->id]);
        $this->nocetti = User::factory()->colaborador()->create(['area_id' => $this->sectC->id]);

        $this->borradorId = Estado::borrador()->id;
        $this->validadoId = Estado::validado()->id;
        $this->aprobadoId = Estado::aprobado()->id;
        $this->borradoId = Estado::borrado()->id;

        $this->tipo = TipoRiesgo::factory()->create();
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    private function riesgo(int $estadoId, Area $area): Riesgo
    {
        return Riesgo::create([
            'nombre' => 'R',
            'impacto' => 1,
            'probabilidad' => 1,
            'tipo_riesgo_id' => $this->tipo->id,
            'estado_id' => $estadoId,
            'area_id' => $area->id,
            'user_id' => $this->nacho->id,
        ]);
    }

    private function control(int $estadoId, Area $area): Control
    {
        return Control::create([
            'nombre' => 'C',
            'mitigacion_default' => 5,
            'estado_id' => $estadoId,
            'area_id' => $area->id,
            'user_id' => $this->nacho->id,
        ]);
    }

    private function idsVisibles(User $user): array
    {
        return Riesgo::visiblePara($user)->pluck('id')->toArray();
    }

    private function policy(): RiesgoPolicy
    {
        return new RiesgoPolicy;
    }

    /**
     * Arma cada caso [usuario, estado, área] como un riesgo propio y devuelve [caso, riesgo, esperado].
     * Los riesgos conviven en la misma base: cada aserción mira solo el id de su caso.
     *
     * @param  array<string, array{0: User, 1: int, 2: Area, 3: bool}>  $casos
     */
    private function armarCasos(array $casos): array
    {
        $armados = [];
        foreach ($casos as $nombre => [$usuario, $estadoId, $area, $esperado]) {
            $armados[] = [$nombre, $usuario, $this->riesgo($estadoId, $area), $esperado];
        }

        return $armados;
    }

    // -------------------------------------------------------
    // Helper: areaGerencia()
    // -------------------------------------------------------

    #[Test]
    public function area_gerencia_resuelve_la_gerencia_de_cada_rol(): void
    {
        $this->assertEquals($this->gerAdmin->id, $this->nacho->areaGerencia()->id, 'empleado → la gerencia padre');
        $this->assertEquals($this->gerAdmin->id, $this->canela->areaGerencia()->id, 'gerente → su propia área');
        $this->assertEquals($this->gerProd->id, $this->nocetti->areaGerencia()->id, 'empleado de otra gerencia');
    }

    // -------------------------------------------------------
    // Scope visiblePara(): matriz rol × estado × área
    // -------------------------------------------------------

    #[Test]
    public function el_scope_respeta_la_matriz_de_visibilidad_por_rol_y_estado(): void
    {
        $casos = $this->armarCasos([
            'comité ve aprobado de cualquier gerencia' => [$this->lucia, $this->aprobadoId, $this->sectC, true],
            'comité ve validado de cualquier gerencia' => [$this->lucia, $this->validadoId, $this->sectC, true],
            'comité no ve borrador' => [$this->lucia, $this->borradorId, $this->sectA, false],
            'comité no ve borrado' => [$this->lucia, $this->borradoId, $this->sectA, false],
            'gerente ve aprobado de otra gerencia' => [$this->canela, $this->aprobadoId, $this->sectC, true],
            'gerente ve validado de su gerencia' => [$this->canela, $this->validadoId, $this->sectA, true],
            'gerente ve borrador de su gerencia' => [$this->canela, $this->borradorId, $this->sectB, true],
            'gerente ve validado de otra gerencia' => [$this->canela, $this->validadoId, $this->sectC, true],
            'gerente no ve borrador de otra gerencia' => [$this->canela, $this->borradorId, $this->sectC, false],
            'empleado ve aprobado de otra gerencia' => [$this->nacho, $this->aprobadoId, $this->sectC, true],
            'empleado ve validado de su propia área' => [$this->nacho, $this->validadoId, $this->sectA, true],
            'empleado ve validado de sector hermano' => [$this->nacho, $this->validadoId, $this->sectB, true],
            'empleado ve validado de otra gerencia' => [$this->nacho, $this->validadoId, $this->sectC, true],
            'empleado ve borrador de su área' => [$this->nacho, $this->borradorId, $this->sectA, true],
            'empleado no ve borrador de sector hermano' => [$this->nacho, $this->borradorId, $this->sectB, false],
            'empleado no ve borrador de otra gerencia' => [$this->nacho, $this->borradorId, $this->sectC, false],
        ]);

        foreach ($casos as [$nombre, $usuario, $riesgo, $esperado]) {
            $this->assertSame($esperado, in_array($riesgo->id, $this->idsVisibles($usuario)), $nombre);
        }
    }

    // -------------------------------------------------------
    // Scope: casos borde
    // -------------------------------------------------------

    #[Test]
    public function superadmin_sin_area_ve_todo_incluyendo_borradores(): void
    {
        $admin = User::factory()->colaborador()->adminGestionRiesgos()->create(['area_id' => null]);
        $r1 = $this->riesgo($this->borradorId, $this->sectA);
        $r2 = $this->riesgo($this->borradorId, $this->sectC);

        $ids = Riesgo::visiblePara($admin)->pluck('id')->toArray();
        $this->assertContains($r1->id, $ids);
        $this->assertContains($r2->id, $ids);
    }

    #[Test]
    public function scope_funciona_en_control_igual_que_en_riesgo(): void
    {
        $visible = $this->control($this->aprobadoId, $this->sectC);
        $invisible = $this->control($this->borradorId, $this->sectB); // hermano de nacho

        $ids = Control::visiblePara($this->nacho)->pluck('id')->toArray();
        $this->assertContains($visible->id, $ids);
        $this->assertNotContains($invisible->id, $ids);
    }

    #[Test]
    public function scope_combina_correctamente_con_filtros_adicionales(): void
    {
        $r1 = $this->riesgo($this->aprobadoId, $this->sectA);
        $r2 = $this->riesgo($this->borradorId, $this->sectA);
        $r3 = $this->riesgo($this->aprobadoId, $this->sectC);

        // Nacho filtra además por su propia área
        $ids = Riesgo::visiblePara($this->nacho)
            ->where('area_id', $this->sectA->id)
            ->pluck('id')->toArray();

        $this->assertContains($r1->id, $ids);
        $this->assertContains($r2->id, $ids);
        $this->assertNotContains($r3->id, $ids);
    }

    // -------------------------------------------------------
    // Policy view(): misma matriz, capa de autorización
    // -------------------------------------------------------

    #[Test]
    public function la_policy_view_respeta_la_matriz_de_visibilidad(): void
    {
        $casos = $this->armarCasos([
            'aprobado: empleado de otra gerencia' => [$this->nacho, $this->aprobadoId, $this->sectC, true],
            'aprobado: gerente de otra gerencia' => [$this->canela, $this->aprobadoId, $this->sectC, true],
            'aprobado: comité' => [$this->lucia, $this->aprobadoId, $this->sectC, true],
            'borrador: comité bloqueado' => [$this->lucia, $this->borradorId, $this->sectA, false],
            'borrador: gerente en su gerencia' => [$this->canela, $this->borradorId, $this->sectA, true],
            'borrador: gerente de otra gerencia bloqueado' => [$this->canela, $this->borradorId, $this->sectC, false],
            'borrador: empleado en su área' => [$this->nacho, $this->borradorId, $this->sectA, true],
            'borrador: empleado en sector hermano bloqueado' => [$this->nacho, $this->borradorId, $this->sectB, false],
            'validado: empleado en su gerencia (otro sector)' => [$this->nacho, $this->validadoId, $this->sectB, true],
            'validado: empleado de otra gerencia' => [$this->nacho, $this->validadoId, $this->sectC, true],
        ]);

        foreach ($casos as [$nombre, $usuario, $riesgo, $esperado]) {
            $this->assertSame($esperado, $this->policy()->view($usuario, $riesgo), $nombre);
        }
    }

    // -------------------------------------------------------
    // Policy update/validar: gerente de otra gerencia
    // -------------------------------------------------------

    #[Test]
    public function gerente_de_otra_gerencia_no_puede_gestionar_el_riesgo(): void
    {
        $r = $this->riesgo($this->borradorId, $this->sectA);

        $this->assertFalse($this->policy()->update($this->grassi, $r));
        $this->assertFalse($this->policy()->validar($this->grassi, $r));
    }

    // -------------------------------------------------------
    // Borrador de un sector no se aplana a hermanos de la misma gerencia
    // -------------------------------------------------------

    #[Test]
    public function borrador_de_un_sector_no_es_visible_para_hermano_de_la_misma_gerencia(): void
    {
        // Regresión: r de sectA (gerAdmin). Tito, empleado de sectB (hermano, misma
        // gerencia), sigue SIN poder ver ni gestionar el borrador: el acceso baja por
        // el subárbol propio, no se comparte lateralmente entre sectores.
        $r = $this->riesgo($this->borradorId, $this->sectA);

        $this->assertNotContains($r->id, $this->idsVisibles($this->tito));
        $this->assertFalse($this->policy()->view($this->tito, $r));
        $this->assertFalse($this->policy()->update($this->tito, $r));
    }

    // -------------------------------------------------------
    // Columna de borradores con tope en la gerencia (D-090)
    // -------------------------------------------------------

    /**
     * Arma Gerencia → Coordinación → Área dentro de gerAdmin, una gerencia anidada y un usuario
     * en el área raíz sin rol de comité, y devuelve los casos [usuario, área del borrador, ve].
     *
     * @return array<string, array{0: User, 1: Area, 2: bool}>
     */
    private function casosColumna(): array
    {
        $coord = Area::factory()->create(['nombre' => 'Coordinación', 'area_id' => $this->gerAdmin->id]);
        $areaA = Area::factory()->create(['nombre' => 'Área A', 'area_id' => $coord->id]);
        $areaB = Area::factory()->create(['nombre' => 'Área B', 'area_id' => $coord->id]);
        $anidada = Area::factory()->gerencia()->create(['nombre' => 'Ger. anidada', 'area_id' => $this->gerAdmin->id]);

        $deCoord = User::factory()->colaborador()->create(['area_id' => $coord->id]);
        $deA = User::factory()->colaborador()->create(['area_id' => $areaA->id]);
        $deB = User::factory()->colaborador()->create(['area_id' => $areaB->id]);
        $deAnidada = User::factory()->colaborador()->create(['area_id' => $anidada->id]);
        $deRaiz = User::factory()->responsablePrimario()->create(['area_id' => $this->comite->id]);

        return [
            'área ve el borrador de su coordinación' => [$deA, $coord, true],
            'área ve el borrador de su gerencia' => [$deA, $this->gerAdmin, true],
            'área ve su propio borrador' => [$deA, $areaA, true],
            'área no ve el borrador del área hermana' => [$deB, $areaA, false],
            'área no ve el borrador de otro sector de la gerencia' => [$deA, $this->sectA, false],
            'coordinación ve el borrador de sus áreas' => [$deCoord, $areaA, true],
            'coordinación ve el borrador de su gerencia' => [$deCoord, $this->gerAdmin, true],
            'gerencia ve el borrador de un área de la columna' => [$this->canela, $areaA, true],
            'gerencia no ve el borrador de una gerencia anidada' => [$this->canela, $anidada, false],
            'gerencia anidada no ve el borrador de la gerencia de arriba' => [$deAnidada, $this->gerAdmin, false],
            'por encima de la gerencia no se ve el borrador de la gerencia' => [$deRaiz, $this->gerAdmin, false],
            'por encima de la gerencia no se ve el borrador de un área' => [$deRaiz, $areaA, false],
            'área no ve el borrador de otra gerencia' => [$deA, $this->sectC, false],
        ];
    }

    #[Test]
    public function el_scope_respeta_la_columna_de_borradores_con_tope_en_la_gerencia(): void
    {
        foreach ($this->casosColumna() as $nombre => [$usuario, $area, $esperado]) {
            $borrador = $this->riesgo($this->borradorId, $area);
            $borrado = $this->riesgo($this->borradoId, $area);
            $this->assertSame($esperado, in_array($borrador->id, $this->idsVisibles($usuario)), "borrador: $nombre");
            $this->assertSame($esperado, in_array($borrado->id, $this->idsVisibles($usuario)), "borrado: $nombre");
        }
    }

    #[Test]
    public function la_policy_view_respeta_la_columna_de_borradores(): void
    {
        foreach ($this->casosColumna() as $nombre => [$usuario, $area, $esperado]) {
            $this->assertSame($esperado, $this->policy()->view($usuario, $this->riesgo($this->borradorId, $area)), $nombre);
        }
    }

    #[Test]
    public function por_encima_de_la_gerencia_no_se_ven_borradores(): void
    {
        $deRaiz = User::factory()->responsablePrimario()->create(['area_id' => $this->comite->id]);
        $borrador = $this->riesgo($this->borradorId, $this->sectA);
        $aprobado = $this->riesgo($this->aprobadoId, $this->sectA);

        $this->assertNotContains($borrador->id, $this->idsVisibles($deRaiz));
        $this->assertContains($aprobado->id, $this->idsVisibles($deRaiz));
        $this->assertSame(403, $this->actingAs($deRaiz)->get(route('gestionriesgos.riesgos.show', $borrador))->status());
    }

    #[Test]
    public function ver_el_borrador_de_la_coordinacion_no_habilita_editarlo(): void
    {
        $coord = Area::factory()->create(['nombre' => 'Coordinación', 'area_id' => $this->gerAdmin->id]);
        $areaA = Area::factory()->create(['nombre' => 'Área A', 'area_id' => $coord->id]);
        $deA = User::factory()->responsablePrimario()->create(['area_id' => $areaA->id]);
        $r = $this->riesgo($this->borradorId, $coord);

        $this->assertTrue($this->policy()->view($deA, $r));
        $this->assertSame(200, $this->actingAs($deA)->get(route('gestionriesgos.riesgos.show', $r))->status());
        $this->assertFalse($this->policy()->update($deA, $r));
        $this->assertFalse($this->policy()->validar($deA, $r));
        $this->assertFalse($this->policy()->rechazar($deA, $r));
    }

    // -------------------------------------------------------
    // HTTP: show controller (200 / 403)
    // -------------------------------------------------------

    #[Test]
    public function el_show_responde_segun_la_matriz_de_visibilidad(): void
    {
        $casos = $this->armarCasos([
            'aprobado de otra gerencia: 200 para cualquier usuario' => [$this->nacho, $this->aprobadoId, $this->sectC, true],
            'borrador: 403 para comité' => [$this->lucia, $this->borradorId, $this->sectA, false],
            'borrador propio: 200 para empleado' => [$this->nacho, $this->borradorId, $this->sectA, true],
            'borrador hermano: 403 para empleado' => [$this->nacho, $this->borradorId, $this->sectB, false],
            'borrador de otra gerencia: 403 para gerente' => [$this->canela, $this->borradorId, $this->sectC, false],
            'validado de otra gerencia: 200 para empleado' => [$this->nacho, $this->validadoId, $this->sectC, true],
        ]);

        foreach ($casos as [$nombre, $usuario, $riesgo, $esperado]) {
            $status = $this->actingAs($usuario)->get(route('gestionriesgos.riesgos.show', $riesgo))->status();
            $this->assertSame($esperado ? 200 : 403, $status, $nombre);
        }
    }
}
