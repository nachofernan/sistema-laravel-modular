<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\Control\Index\Search as ControlSearch;
use App\Livewire\GestionRiesgos\Objetivo\Index\Search as ObjetivoSearch;
use App\Livewire\GestionRiesgos\PlanAccion\Index\Search as PlanSearch;
use App\Livewire\GestionRiesgos\Riesgo\Index\Search as RiesgoSearch;
use App\Livewire\GestionRiesgos\Tarea\Index\Search as TareaSearch;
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
 * Listados de Gestión de Riesgos (D-065, trait FiltraListado): arrancan sin filtro de área
 * (se ve todo lo visible, también los PEIS de otra área), filtran por gerencia, área y
 * responsable, y sólo ordenan por las columnas de su lista blanca.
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
            'tarea' => [
                Tarea::factory()->create($atributos($this->sectorProduccion, $this->colaborador, 'Alfa')),
                Tarea::factory()->create($atributos($this->legales, $this->otro, 'Beta')),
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
            'tareas' => ['tarea', TareaSearch::class, 'tareas'],
        ];
    }

    /** Ids que muestra el listado con los filtros dados. */
    private function ids(string $componente, string $variable, array $filtros = []): array
    {
        $prueba = Livewire::actingAs($this->colaborador)->test($componente);
        foreach ($filtros as $propiedad => $valor) {
            $prueba->set($propiedad, $valor);
        }

        return collect($prueba->viewData($variable)->items())->pluck('id')->sort()->values()->all();
    }

    #[Test]
    #[DataProvider('listados')]
    public function el_listado_arranca_sin_filtro_de_area_y_filtra_por_gerencia_area_y_responsable(string $tipo, string $componente, string $variable): void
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

        // Volver a «Todas» desde el select manda '' y no rompe la hidratación.
        $prueba = Livewire::actingAs($this->colaborador)->test($componente)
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
    public function las_tareas_se_filtran_por_vencimiento(): void
    {
        $tarea = fn (?string $fecha, int $avance = 0) => Tarea::factory()->create([
            'area_id' => $this->sectorProduccion->id, 'estado_id' => Estado::aprobado()->id,
            'fecha' => $fecha, 'porcentaje_avance' => $avance,
        ])->id;
        $vencida = $tarea(today()->subDay()->toDateString());
        $vencidaCompleta = $tarea(today()->subDay()->toDateString(), 100);
        $porVencer = $tarea(today()->addDays(10)->toDateString());
        $enPlazo = $tarea(today()->addDays(90)->toDateString());
        $sinFecha = $tarea(null);

        $this->assertSame([$vencida], $this->ids(TareaSearch::class, 'tareas', ['filtroVencimiento' => 'vencidas']));
        $this->assertSame([$porVencer], $this->ids(TareaSearch::class, 'tareas', ['filtroVencimiento' => 'por_vencer']));
        $this->assertSame([$vencidaCompleta, $enPlazo], $this->ids(TareaSearch::class, 'tareas', ['filtroVencimiento' => 'en_plazo']));
        $this->assertSame([$sinFecha], $this->ids(TareaSearch::class, 'tareas', ['filtroVencimiento' => 'sin_fecha']));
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

        $this->assertSame([$peis->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'peis']));
        $this->assertSame([$contribuye->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'contribuye']));
        $this->assertSame([$estrategico->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'estrategico']));
        $this->assertSame([$otro->id], $this->ids(ObjetivoSearch::class, 'objetivos', ['filtroClasificacion' => 'otros']));

        Livewire::actingAs($this->colaborador)->test(ObjetivoSearch::class)
            ->assertSee('Contribuye a')
            ->assertSee('1 objetivo contribuye');
    }
}
