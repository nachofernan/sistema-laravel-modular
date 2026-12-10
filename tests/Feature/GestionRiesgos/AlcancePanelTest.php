<?php

namespace Tests\Feature\GestionRiesgos;

use App\Exports\GestionRiesgos\ReporteExport;
use App\Livewire\GestionRiesgos\PanelRiesgos;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Alcance del Panel de Riesgos (D-086): cada usuario elige si mira su área, su
 * gerencia o toda la empresa (opcionalmente una gerencia). El recorte vale para
 * todas las pestañas y para el Excel, y nunca abre borradores.
 *
 * Árbol: Comité → Ger. Admin → Contaduría; Comité → Ger. Prod.
 * Un riesgo aprobado en cada una de las tres áreas, más un borrador en Ger. Prod.
 */
#[Group('gestionriesgos-panel')]
class AlcancePanelTest extends TestCase
{
    private Area $gerAdmin;

    private Area $contaduria;

    private Area $gerProd;

    private User $contador; // colaborador de Contaduría (sub-área de Ger. Admin)

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $comite = Area::factory()->create(['nombre' => 'Comité', 'area_id' => null]);
        $this->gerAdmin = Area::factory()->gerencia()->create(['nombre' => 'Ger. Admin', 'area_id' => $comite->id]);
        $this->contaduria = Area::factory()->create(['nombre' => 'Contaduría', 'area_id' => $this->gerAdmin->id]);
        $this->gerProd = Area::factory()->gerencia()->create(['nombre' => 'Ger. Prod', 'area_id' => $comite->id]);

        $this->contador = User::factory()->colaborador()->create(['area_id' => $this->contaduria->id]);

        foreach ([$this->gerAdmin, $this->contaduria, $this->gerProd] as $area) {
            Riesgo::factory()->aprobado()->create(['area_id' => $area->id, 'user_id' => $this->contador->id]);
        }
        Riesgo::factory()->borrador()->create(['area_id' => $this->gerProd->id, 'user_id' => $this->contador->id]);
    }

    public static function alcances(): array
    {
        return [
            'mi área: sólo Contaduría' => ['area', 1],
            'mi gerencia: Ger. Admin + Contaduría' => ['gerencia', 2],
            'toda la empresa: las tres, sin el borrador' => ['empresa', 3],
        ];
    }

    #[Test]
    #[DataProvider('alcances')]
    public function el_alcance_recorta_el_panel_segun_lo_elegido(string $alcance, int $total): void
    {
        Livewire::actingAs($this->contador)
            ->test(PanelRiesgos::class)
            ->set('alcance', $alcance)
            ->assertViewHas('total', $total);
    }

    #[Test]
    public function elegir_una_gerencia_mira_la_empresa_acotada_a_ella(): void
    {
        Livewire::actingAs($this->contador)
            ->test(PanelRiesgos::class)
            ->set('gerencia', (string) $this->gerProd->id)
            ->assertSet('alcance', 'empresa')
            ->assertViewHas('total', 1)
            ->assertViewHas('descripcionAlcance', 'Ger. Prod')
            ->set('pestana', 'gerencia')
            ->assertViewHas('reporte', fn ($r) => collect($r['filas'])->pluck('nombre')->all() === ['Ger. Prod']);
    }

    #[Test]
    public function volver_a_mi_gerencia_suelta_la_gerencia_elegida(): void
    {
        Livewire::actingAs($this->contador)
            ->test(PanelRiesgos::class)
            ->set('gerencia', (string) $this->gerProd->id)
            ->set('alcance', 'gerencia')
            ->assertSet('gerencia', '')
            ->assertViewHas('total', 2);
    }

    #[Test]
    public function el_alcance_por_defecto_es_la_gerencia_y_para_el_comite_la_empresa(): void
    {
        Livewire::actingAs($this->contador)
            ->test(PanelRiesgos::class)
            ->assertSet('alcance', 'gerencia')
            ->assertViewHas('descripcionAlcance', 'Ger. Admin');

        Livewire::actingAs(User::factory()->comite()->create(['area_id' => null]))
            ->test(PanelRiesgos::class)
            ->assertSet('alcance', 'empresa')
            ->assertViewHas('total', 3);
    }

    #[Test]
    public function un_alcance_o_una_gerencia_invalidos_caen_al_alcance_por_defecto(): void
    {
        // Contaduría no es gerencia: no se puede usar como recorte "de gerencia".
        Livewire::withQueryParams(['alcance' => 'galaxia', 'gerencia' => (string) $this->contaduria->id])
            ->actingAs($this->contador)
            ->test(PanelRiesgos::class)
            ->assertSet('alcance', 'gerencia')
            ->assertSet('gerencia', '')
            ->assertViewHas('total', 2);
    }

    #[Test]
    public function un_usuario_sin_area_solo_ve_algo_con_alcance_empresa(): void
    {
        $sinArea = User::factory()->colaborador()->create(['area_id' => null]);

        Livewire::actingAs($sinArea)
            ->test(PanelRiesgos::class)
            ->assertViewHas('total', 0)
            ->set('alcance', 'area')
            ->assertViewHas('total', 0)
            ->set('alcance', 'empresa')
            ->assertViewHas('total', 3);
    }

    #[Test]
    public function el_excel_respeta_el_alcance_y_la_gerencia(): void
    {
        Excel::fake();
        $nombre = 'reporte-gerencia-'.now()->format('Ymd').'.xlsx';
        // Las gerencias que aparecen como fila en la primera hoja.
        $gerencias = fn (ReporteExport $e) => collect($e->sheets()[0]->array())->pluck(0)
            ->intersect(['Ger. Admin', 'Ger. Prod'])->sort()->values()->all();

        $this->actingAs($this->contador)
            ->get(route('gestionriesgos.panel.reporte', ['reporte' => 'gerencia', 'alcance' => 'empresa']))
            ->assertOk();
        Excel::assertDownloaded($nombre, fn (ReporteExport $e) => $gerencias($e) === ['Ger. Admin', 'Ger. Prod']);

        $this->actingAs($this->contador)
            ->get(route('gestionriesgos.panel.reporte', ['reporte' => 'gerencia', 'alcance' => 'empresa', 'gerencia' => $this->gerProd->id]))
            ->assertOk();
        Excel::assertDownloaded($nombre, fn (ReporteExport $e) => $gerencias($e) === ['Ger. Prod']);
    }
}
