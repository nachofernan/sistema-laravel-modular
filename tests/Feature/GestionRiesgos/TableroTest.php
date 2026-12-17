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
 * Pestaña Tablero del Panel de Riesgos (D-087): KPIs con porcentaje y gráficos del
 * alcance elegido (ReporteTablero).
 *
 * Datos de Ger. Admin: un riesgo crítico (14) mitigado a bajo (8) por un control
 * aprobado, y uno crítico (16) sin nada. Ger. Prod tiene un riesgo bajo.
 */
#[Group('gestionriesgos-panel')]
class TableroTest extends TestCase
{
    private Area $gerAdmin;

    private Area $gerProd;

    private User $canela; // gerente de Ger. Admin

    private Riesgo $sinControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $comite = Area::factory()->create(['nombre' => 'Comité', 'area_id' => null]);
        $this->gerAdmin = Area::factory()->gerencia()->create(['nombre' => 'Ger. Admin', 'area_id' => $comite->id]);
        $this->gerProd = Area::factory()->gerencia()->create(['nombre' => 'Ger. Prod', 'area_id' => $comite->id]);
        $this->canela = User::factory()->responsablePrimario()->create(['area_id' => $this->gerAdmin->id]);

        $mitigado = $this->riesgo($this->gerAdmin, 7, 7);
        $control = Control::factory()->create(['estado_id' => Estado::aprobado()->id, 'mitigacion_default' => 6]); // ambos: 3 y 3
        $mitigado->controles()->attach($control);

        $this->sinControl = $this->riesgo($this->gerAdmin, 8, 8);
        $this->riesgo($this->gerProd, 2, 2);
    }

    private function riesgo(Area $area, int $impacto, int $probabilidad): Riesgo
    {
        return Riesgo::factory()->aprobado()->create([
            'area_id' => $area->id, 'impacto' => $impacto, 'probabilidad' => $probabilidad, 'user_id' => $this->canela->id,
        ]);
    }

    private function tablero()
    {
        return Livewire::actingAs($this->canela)->test(PanelRiesgos::class)->set('pestana', 'tablero');
    }

    #[Test]
    public function el_tablero_renderiza_sin_excel_propio(): void
    {
        $this->tablero()
            ->assertOk()
            ->assertViewHas('urlExcel', null)
            ->assertSee('Riesgos y valor de riesgo')
            ->assertSee($this->sinControl->nombre);
    }

    #[Test]
    public function los_kpis_del_tablero_dan_los_porcentajes_de_su_gerencia(): void
    {
        // Un plan aprobado y completo de 4 / 4 sobre el de 16: su gestionado queda en 8.
        $plan = PlanAccion::factory()->valorado(4, 4)->create(['estado_id' => Estado::aprobado()->id, 'area_id' => $this->gerAdmin->id]);
        $plan->tareas()->attach(Tarea::factory()->create([
            'estado_id' => Estado::aprobado()->id, 'area_id' => $this->gerAdmin->id, 'porcentaje_avance' => 100, 'fecha' => today()->addMonth(),
        ]));
        $this->sinControl->planesAccion()->attach($plan);

        // Ger. Admin: 2 riesgos, ambos críticos de entrada; en residual uno solo; gestionados ninguno.
        // Valor inherente 14 + 16 = 30, residual 8 + 16 = 24, gestionado 8 + 8 = 16:
        // se mitigó un 47% (14 / 30), un 20% con controles (6 / 30) y un 27% con planes (8 / 30).
        $this->tablero()->assertViewHas('tablero', fn ($t) => $t['kpis'] === [
            'total' => 2,
            'criticosInherente' => 2,
            'criticosResidual' => 1,
            'criticosGestionado' => 0,
            'pctCriticosInherente' => 100,
            'pctCriticosResidual' => 50,
            'pctCriticosGestionado' => 0,
            'pctReduccion' => 47,
            'pctReduccionControles' => 20,
            'pctReduccionPlanes' => 27,
            'pctConControl' => 50,
            'pctConPlan' => 50,
            'pctPlanVencido' => 0,
            'tareasVencidas' => 0,
        ]);
    }

    #[Test]
    public function el_grafico_por_escalon_cuenta_cada_criticidad_en_los_tres_estados(): void
    {
        // Sin planes, el gestionado es igual al residual: 2 críticos → 1 crítico y 1 bajo.
        $this->tablero()->assertViewHas('tablero', function ($t) {
            $series = collect($t['riesgos']['porEscalon']['series'])->pluck('datos', 'nombre')->all();

            return $t['riesgos']['porEscalon']['etiquetas'] === ['Inherente', 'Residual', 'Gestionado']
                && $series === ['Crítico' => [2, 1, 1], 'Moderado' => [0, 0, 0], 'Bajo' => [0, 1, 1]];
        });
    }

    #[Test]
    public function el_tablero_muestra_la_criticidad_por_gerencia_en_los_tres_escalones(): void
    {
        $this->tablero()->assertViewHas('tablero', function ($t) {
            $series = collect($t['riesgos']['porGerencia']['series']);
            $criticos = $series->where('nombre', 'Crítico')->pluck('datos', 'grupo')->all();

            return $series->count() === 9
                && $series->pluck('grupo')->unique()->values()->all() === ['Inherente', 'Residual', 'Gestionado']
                && $criticos === ['Inherente' => [2], 'Residual' => [1], 'Gestionado' => [1]];
        });
    }

    #[Test]
    public function el_tablero_lista_los_criticos_residuales_sin_control_aprobado(): void
    {
        $this->tablero()->assertViewHas('tablero', fn ($t) => collect($t['controles']['criticosSinControl'])->pluck('id')->all() === [$this->sinControl->id]
            && $t['controles']['total'] === 1);
    }

    #[Test]
    public function un_clic_en_una_gerencia_acota_el_tablero_a_ella(): void
    {
        $componente = $this->tablero()->set('alcance', 'empresa');

        // Las barras por gerencia llevan el id de cada gerencia para el clic.
        $componente->assertViewHas('tablero', fn ($t) => $t['riesgos']['porGerencia']['etiquetas'] === ['Ger. Admin', 'Ger. Prod']
            && $t['riesgos']['porGerencia']['alClic']['valores'] === [$this->gerAdmin->id, $this->gerProd->id]
            && $t['kpis']['total'] === 3);

        // Lo que hace el clic: $wire.set('gerencia', id).
        $componente->set('gerencia', (string) $this->gerProd->id)
            ->assertViewHas('tablero', fn ($t) => $t['kpis']['total'] === 1 && $t['kpis']['pctCriticosInherente'] === 0);
    }

    #[Test]
    public function un_alcance_sin_riesgos_da_cero_por_ciento_sin_dividir_por_cero(): void
    {
        $sinArea = User::factory()->colaborador()->create(['area_id' => null]);

        Livewire::actingAs($sinArea)->test(PanelRiesgos::class)
            ->set('pestana', 'tablero')
            ->assertOk()
            ->assertViewHas('tablero', fn ($t) => $t['kpis']['total'] === 0 && $t['kpis']['pctReduccion'] === 0)
            ->assertSee('Sin datos para este alcance.');
    }

    #[Test]
    public function las_tareas_atrasadas_cuentan_solo_las_comprometidas_del_alcance(): void
    {
        $tarea = fn (Area $area, string $estado, string $fecha, int $avance = 50) => Tarea::factory()->create([
            'area_id' => $area->id, 'estado_id' => Estado::{$estado}()->id, 'fecha' => $fecha, 'porcentaje_avance' => $avance,
        ]);
        $tarea($this->gerAdmin, 'aprobado', today()->subDays(5)->toDateString());          // cuenta
        $tarea($this->gerAdmin, 'aprobado', today()->subDays(5)->toDateString(), 100);     // terminada
        $tarea($this->gerAdmin, 'borrador', today()->subDays(5)->toDateString());          // no comprometida
        $tarea($this->gerProd, 'aprobado', today()->subDays(5)->toDateString());           // otra gerencia
        $tarea($this->gerAdmin, 'validado', today()->addDays(3)->toDateString());          // por vencer

        $this->tablero()->assertViewHas('tablero', fn ($t) => $t['kpis']['tareasVencidas'] === 1
            && $t['planes']['tareasPorMes']['series'][0]['datos'][0] === 1
            && array_sum($t['planes']['tareasPorMes']['series'][0]['datos']) === 2);
    }
}
