<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\PanelRiesgos;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cubre el núcleo sagrado del Panel de Riesgos: el sesgo gerencial (cada gerente
 * ve sólo su cascada de áreas, el comité ve todo), la regla de estados (nunca
 * borradores, ni siquiera de la propia gerencia) y el toggle "solo aprobados"
 * (encendido = sólo aprobados; apagado = suma validados). También verifica que el
 * riel residual refleje la mitigación de un control aprobado.
 */
#[Group('gestionriesgos-panel')]
class PanelRiesgosTest extends TestCase
{
    private Area $gerAdmin;

    private Area $gerProd;

    private User $canela; // gerente de gerAdmin

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $comite = Area::factory()->create(['nombre' => 'Comité', 'area_id' => null]);
        $this->gerAdmin = Area::factory()->gerencia()->create(['nombre' => 'Ger. Admin', 'area_id' => $comite->id]);
        $this->gerProd = Area::factory()->gerencia()->create(['nombre' => 'Ger. Prod', 'area_id' => $comite->id]);

        $this->canela = User::factory()->responsablePrimario()->create(['area_id' => $this->gerAdmin->id]);
    }

    private function crearRiesgo(string $estado, Area $area, int $impacto = 5, int $probabilidad = 5): Riesgo
    {
        return Riesgo::factory()->{$estado}()->create([
            'area_id' => $area->id,
            'impacto' => $impacto,
            'probabilidad' => $probabilidad,
            'user_id' => $this->canela->id,
        ]);
    }

    #[Test]
    public function el_gerente_ve_solo_los_riesgos_de_su_cascada_no_los_de_otra_gerencia(): void
    {
        $this->crearRiesgo('aprobado', $this->gerAdmin);
        $this->crearRiesgo('aprobado', $this->gerProd);

        Livewire::actingAs($this->canela)
            ->test(PanelRiesgos::class)
            ->assertViewHas('total', 1)
            ->set('pestana', 'gerencia')
            ->assertViewHas('reporte', fn ($r) => collect($r['filas'])->pluck('nombre')->all() === ['Ger. Admin']);
    }

    #[Test]
    public function una_subarea_de_la_propia_gerencia_si_entra_al_panel(): void
    {
        $subArea = Area::factory()->create(['nombre' => 'Contaduría', 'area_id' => $this->gerAdmin->id]);
        $this->crearRiesgo('aprobado', $subArea);

        Livewire::actingAs($this->canela)
            ->test(PanelRiesgos::class)
            ->assertViewHas('total', 1);
    }

    #[Test]
    public function el_comite_ve_los_riesgos_de_todas_las_gerencias(): void
    {
        $comiteUser = User::factory()->comite()->create(['area_id' => null]);
        $this->crearRiesgo('aprobado', $this->gerAdmin);
        $this->crearRiesgo('aprobado', $this->gerProd);

        Livewire::actingAs($comiteUser)
            ->test(PanelRiesgos::class)
            ->assertViewHas('total', 2);
    }

    #[Test]
    public function el_panel_nunca_incluye_borradores_ni_apagando_el_toggle(): void
    {
        $this->crearRiesgo('borrador', $this->gerAdmin);

        Livewire::actingAs($this->canela)
            ->test(PanelRiesgos::class)
            ->set('soloAprobados', false)
            ->assertViewHas('total', 0);
    }

    #[Test]
    public function el_toggle_solo_aprobados_encendido_deja_fuera_los_validados(): void
    {
        $this->crearRiesgo('aprobado', $this->gerAdmin);
        $this->crearRiesgo('validado', $this->gerAdmin);

        $componente = Livewire::actingAs($this->canela)->test(PanelRiesgos::class);

        // Encendido por defecto: sólo el aprobado.
        $componente->assertViewHas('total', 1);

        // Apagado: aprobado + validado.
        $componente->set('soloAprobados', false)->assertViewHas('total', 2);
    }

    #[Test]
    public function los_kpis_del_resumen_muestran_la_criticidad_inherente_y_la_residual(): void
    {
        $riesgo = $this->crearRiesgo('aprobado', $this->gerAdmin, 7, 7); // 14 = crítico
        $control = Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 6]);
        $riesgo->controles()->attach($control); // ambos: 3 y 3, residual 8 = bajo

        Livewire::actingAs($this->canela)
            ->test(PanelRiesgos::class)
            ->assertViewHas('kpis', fn ($k) => $k['inherente']['critico'] === 1 && $k['residual']['bajo'] === 1);
    }

    #[Test]
    public function la_matriz_ubica_cada_riesgo_en_su_posicion_real_en_los_tres_escalones(): void
    {
        // 7 / 7; un control de impacto de 4 lo deja en 3 / 7; un plan de probabilidad de 4 en 3 / 3.
        $riesgo = $this->crearRiesgo('aprobado', $this->gerAdmin, 7, 7);
        $riesgo->controles()->attach(Control::factory()->deImpacto()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 4]));
        $plan = PlanAccion::factory()->valorado(0, 4)->create(['estado_id' => Estado::aprobado()->id]);
        $plan->tareas()->attach(Tarea::factory()->create(['estado_id' => Estado::aprobado()->id, 'porcentaje_avance' => 100]));
        $riesgo->planesAccion()->attach($plan);

        Livewire::actingAs($this->canela)
            ->test(PanelRiesgos::class)
            ->assertViewHas('matrices', fn ($m) => $m === [
                'inherente' => ['7-7' => 1],
                'residual' => ['3-7' => 1],
                'gestionado' => ['3-3' => 1],
            ])
            ->assertViewHas('kpis', fn ($k) => $k['gestionado']['bajo'] === 1);
    }

    #[Test]
    public function cada_pestana_de_reporte_renderiza_y_ofrece_su_excel(): void
    {
        $this->crearRiesgo('aprobado', $this->gerAdmin);

        $componente = Livewire::actingAs($this->canela)->test(PanelRiesgos::class)
            ->assertViewHas('urlExcel', null);

        foreach (['gerencia', 'tipo', 'evolucion', 'planes'] as $pestana) {
            $componente->set('pestana', $pestana)
                ->assertOk()
                ->assertViewHas('urlExcel', fn ($url) => str_contains($url, '/panel/reporte/'.$pestana));
        }
    }

    #[Test]
    public function una_pestana_inexistente_en_la_url_cae_en_el_resumen(): void
    {
        Livewire::actingAs($this->canela)
            ->withQueryParams(['pestana' => 'cualquiera'])
            ->test(PanelRiesgos::class)
            ->assertSet('pestana', 'resumen');
    }
}
