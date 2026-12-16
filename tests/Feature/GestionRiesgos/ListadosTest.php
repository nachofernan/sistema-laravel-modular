<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Control\Index\Search as ControlSearch;
use App\Livewire\GestionRiesgos\Objetivo\Index\Search as ObjetivoSearch;
use App\Livewire\GestionRiesgos\PlanAccion\Index\Search as PlanSearch;
use App\Livewire\GestionRiesgos\Riesgo\Index\Search as RiesgoSearch;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Database\Seeders\GestionRiesgos\SedeSeeder;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Listados de Gestión de Riesgos (D-065, trait FiltraListado): arrancan en la gerencia del
 * usuario y la recuerdan entre listados (D-095; quien ve todo arranca en «Todas»), filtran por
 * gerencia, área y responsable (los PEIS pasan cualquier gerencia), y sólo ordenan por las
 * columnas de su lista blanca.
 */
#[Group('gestionriesgos-listados')]
class ListadosTest extends TestCase
{
    private Area $produccion;

    private Area $sectorProduccion;

    private Area $legales;

    private User $colaborador;

    private User $otro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);

        $this->produccion = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->sectorProduccion = Area::factory()->create(['nombre' => 'Sector Planta', 'area_id' => $this->produccion->id]);
        $this->legales = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales']);
        $this->colaborador = User::factory()->colaborador()->create(['area_id' => $this->sectorProduccion->id]);
        $this->otro = User::factory()->colaborador()->create(['area_id' => $this->legales->id]);
    }

    /** Dos elementos aprobados de cada tipo: uno del sector de Producción (colaborador) y uno de Legales (otro). */
    private function crear(string $tipo): array
    {
        $atributos = fn (Area $area, User $user, string $nombre) => [
            'nombre' => $nombre, 'area_id' => $area->id, 'user_id' => $user->id, 'estado_id' => Estado::aprobado()->id,
        ];

        return match ($tipo) {
            'riesgo' => [
                Riesgo::factory()->aprobado()->create($atributos($this->sectorProduccion, $this->colaborador, 'Alfa')),
                Riesgo::factory()->aprobado()->create($atributos($this->legales, $this->otro, 'Beta')),
            ],
            'control' => [
                Control::factory()->create($atributos($this->sectorProduccion, $this->colaborador, 'Alfa')),
                Control::factory()->create($atributos($this->legales, $this->otro, 'Beta')),
            ],
            'objetivo' => [
                Objetivo::create($atributos($this->sectorProduccion, $this->colaborador, 'Alfa')),
                Objetivo::create($atributos($this->legales, $this->otro, 'Beta')),
            ],
            'plan' => [
                PlanAccion::factory()->create($atributos($this->sectorProduccion, $this->colaborador, 'Alfa')),
                PlanAccion::factory()->create($atributos($this->legales, $this->otro, 'Beta')),
            ],
        };
    }

    public static function listados(): array
    {
        return [
            'riesgos' => ['riesgo', RiesgoSearch::class, 'riesgos'],
            'controles' => ['control', ControlSearch::class, 'controles'],
            'objetivos' => ['objetivo', ObjetivoSearch::class, 'objetivos'],
            'planes' => ['plan', PlanSearch::class, 'planes'],
        ];
    }

    /** Ids que muestra el listado con los filtros dados, partiendo de «Todas» las gerencias. */
    private function ids(string $componente, string $variable, array $filtros = []): array
    {
        $prueba = Livewire::actingAs($this->colaborador)->test($componente);
        foreach (array_merge(['filtroGerencia' => ''], $filtros) as $propiedad => $valor) {
            $prueba->set($propiedad, $valor);
        }

        return collect($prueba->viewData($variable)->items())->pluck('id')->sort()->values()->all();
    }

    #[Test]
    #[DataProvider('listados')]
    public function el_listado_filtra_por_gerencia_area_y_responsable(string $tipo, string $componente, string $variable): void
    {
        [$propio, $ajeno] = $this->crear($tipo);
        if ($tipo === 'riesgo') {
            // El responsable del riesgo es el gerente de su gerencia, no quien lo registró (D-077).
            $this->legales->update(['responsable_id' => $this->otro->id]);
        }

        $this->assertSame([$propio->id, $ajeno->id], $this->ids($componente, $variable));
        $this->assertSame([$propio->id], $this->ids($componente, $variable, ['filtroGerencia' => (string) $this->produccion->id]));
        $this->assertSame([$ajeno->id], $this->ids($componente, $variable, ['filtroArea' => (string) $this->legales->id]));
        $this->assertSame([], $this->ids($componente, $variable, ['filtroArea' => (string) $this->produccion->id, 'mostrarHijos' => false]));
        $this->assertSame([$propio->id], $this->ids($componente, $variable, ['filtroArea' => (string) $this->produccion->id]));
        $this->assertSame([$ajeno->id], $this->ids($componente, $variable, ['filtroResponsable' => (string) $this->otro->id]));
        $this->assertSame([$propio->id], $this->ids($componente, $variable, ['search' => 'alf']));

        // Arranca en la gerencia del usuario, sin tocar nada.
        session()->forget('gestionriesgos.listados.gerencia');
        $this->assertSame([$propio->id], collect(Livewire::actingAs($this->colaborador)->test($componente)
            ->viewData($variable)->items())->pluck('id')->all());

        // Volver a «Todas» desde el select manda '' y no rompe la hidratación.
        $prueba = Livewire::actingAs($this->colaborador)->test($componente)
            ->set('filtroGerencia', '')
            ->set('filtroArea', (string) $this->legales->id)
            ->set('filtroArea', '');
        $this->assertCount(2, $prueba->viewData($variable)->items());
    }

    #[Test]
    #[DataProvider('listados')]
    public function una_columna_fuera_de_la_lista_blanca_no_se_usa_para_ordenar(string $tipo, string $componente, string $variable): void
    {
        $this->crear($tipo);

        Livewire::actingAs($this->colaborador)->test($componente)
            ->set('ordenarPor', 'id; drop table estados')
            ->assertOk()
            ->call('ordenar', 'password')
            ->assertSet('ordenarPor', 'id; drop table estados')
            ->call('limpiarFiltros')
            ->assertOk();
    }

    #[Test]
    public function el_listado_de_riesgos_filtra_por_el_gerente_responsable(): void
    {
        [$propio, $ajeno] = $this->crear('riesgo');
        $gerenteProduccion = User::factory()->responsablePrimario()->create(['area_id' => $this->produccion->id]);

        // El riesgo del sector cae en la gerencia de Producción: su responsable es el gerente.
        $this->assertSame([$propio->id], $this->ids(RiesgoSearch::class, 'riesgos', ['filtroResponsable' => (string) $gerenteProduccion->id]));
        // Quien lo registró ya no es su responsable.
        $this->assertSame([], $this->ids(RiesgoSearch::class, 'riesgos', ['filtroResponsable' => (string) $this->colaborador->id]));

        Livewire::actingAs($this->colaborador)->test(RiesgoSearch::class)
            ->assertViewHas('responsables', fn ($r) => $r->pluck('id')->all() === [$gerenteProduccion->id])
            ->assertSee($gerenteProduccion->realname)
            ->assertSee('Registró: '.$this->colaborador->realname);
    }

    #[Test]
    public function el_listado_de_planes_filtra_y_marca_los_que_tienen_tareas_vencidas(): void
    {
        $plan = fn (string $nombre, array $tareas) => tap(
            PlanAccion::factory()->create(['nombre' => $nombre, 'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::aprobado()->id]),
            fn (PlanAccion $p) => $p->tareas()->attach(collect($tareas)->map(fn (array $t) => Tarea::factory()->create([
                'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::where('nombre', $t[2] ?? 'aprobado')->value('id'),
                'fecha' => $t[0], 'porcentaje_avance' => $t[1],
            ])->id)),
        )->id;

        $vencido = $plan('Alfa vencido', [[today()->subDay(), 40], [today()->addMonth(), 0]]);
        $plan('Beta terminado', [[today()->subDay(), 100]]);
        $plan('Gamma en plazo', [[today()->addDay(), 0], [null, 0]]);
        $plan('Delta con vencida borrada', [[today()->subDay(), 0, 'borrado']]);

        $this->assertSame([$vencido], $this->ids(PlanSearch::class, 'planes', ['soloConVencidas' => true]));

        Livewire::actingAs($this->colaborador)->test(PlanSearch::class)
            ->assertSeeInOrder(['Alfa vencido', 'Tareas vencidas', 'Beta terminado'])
            ->call('limpiarFiltros')
            ->assertSet('soloConVencidas', false);
    }

    #[Test]
    public function los_riesgos_ordenados_por_valor_se_paginan(): void
    {
        foreach (range(1, 17) as $i) {
            Riesgo::factory()->aprobado()->create(['area_id' => $this->sectorProduccion->id, 'impacto' => 1 + $i % 9, 'probabilidad' => 1]);
        }

        $prueba = Livewire::actingAs($this->colaborador)->test(RiesgoSearch::class)->call('ordenar', 'valor_total');
        $this->assertSame(17, $prueba->viewData('riesgos')->total());
        $this->assertCount(15, $prueba->viewData('riesgos')->items());

        $prueba->call('gotoPage', 2);
        $this->assertCount(2, $prueba->viewData('riesgos')->items());
    }

    #[Test]
    public function los_peis_de_otra_area_se_ven_y_se_filtran_por_clasificacion(): void
    {
        $fortalecimiento = Area::factory()->create(['nombre' => 'Fortalecimiento Institucional']);
        $peis = Objetivo::create(['nombre' => 'PEIS 1', 'es_peis' => true, 'area_id' => $fortalecimiento->id, 'estado_id' => Estado::aprobado()->id]);
        $contribuye = Objetivo::create(['nombre' => 'Contribuye', 'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::aprobado()->id]);
        $contribuye->peis()->attach($peis->id);
        $estrategico = Objetivo::create(['nombre' => 'Estratégico', 'estrategico' => true, 'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::aprobado()->id]);
        $otro = Objetivo::create(['nombre' => 'Otro', 'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::aprobado()->id]);

        $todos = $this->ids(ObjetivoSearch::class, 'objetivos');
        $this->assertContains($peis->id, $todos);
        // Con cualquier gerencia elegida, los PEIS se siguen viendo (D-095).
        $this->assertSame([$peis->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroGerencia' => (string) $this->legales->id]));

        $this->assertSame([$peis->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'peis']));
        $this->assertSame([$contribuye->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'contribuye']));
        $this->assertSame([$estrategico->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'estrategico']));
        $this->assertSame([$otro->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'otros']));

        Livewire::actingAs($this->colaborador)->test(ObjetivoSearch::class)
            ->assertSee('Contribuye a')
            ->assertSee('1 objetivo contribuye');
    }

    #[Test]
    public function el_listado_arranca_en_la_gerencia_del_usuario(): void
    {
        Livewire::actingAs($this->colaborador)->test(ControlSearch::class)
            ->assertSet('filtroGerencia', (string) $this->produccion->id);

        // Quien ve todas las áreas (comité, admin, Integridad) arranca en «Todas».
        session()->forget('gestionriesgos.listados.gerencia');
        $comite = User::factory()->comite()->create(['area_id' => $this->legales->id]);
        Livewire::actingAs($comite)->test(ControlSearch::class)->assertSet('filtroGerencia', '');
    }

    #[Test]
    public function la_gerencia_elegida_se_recuerda_entre_listados(): void
    {
        Livewire::actingAs($this->colaborador)->test(RiesgoSearch::class)
            ->set('filtroGerencia', (string) $this->legales->id);
        Livewire::actingAs($this->colaborador)->test(PlanSearch::class)
            ->assertSet('filtroGerencia', (string) $this->legales->id)
            ->set('filtroGerencia', '');
        Livewire::actingAs($this->colaborador)->test(ObjetivoSearch::class)
            ->assertSet('filtroGerencia', '')
            ->set('filtroGerencia', (string) $this->produccion->id)
            ->call('limpiarFiltros');
        Livewire::actingAs($this->colaborador)->test(ControlSearch::class)->assertSet('filtroGerencia', '');

        // Un link con la gerencia en la URL manda, y queda recordada.
        Livewire::withQueryParams(['filtroGerencia' => (string) $this->legales->id])
            ->actingAs($this->colaborador)->test(ControlSearch::class)
            ->assertSet('filtroGerencia', (string) $this->legales->id);
        Livewire::actingAs($this->colaborador)->test(RiesgoSearch::class)
            ->assertSet('filtroGerencia', (string) $this->legales->id);
    }
}
