<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use App\Services\GestionRiesgos\ContadoresMenu;
use App\Services\GestionRiesgos\PendientesService;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Contadores de Gestión de Riesgos en el menú lateral: Pendientes (lo mismo que la pantalla) y
 * Vencimientos (rojo con vencidas, amarillo con por vencer).
 */
#[Group('gestionriesgos-panel')]
class ContadoresMenuTest extends TestCase
{
    private Area $gerencia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales']);
    }

    private function usuario(string $estado): User
    {
        return User::factory()->{$estado}()->create(['area_id' => $this->gerencia->id]);
    }

    private function tarea(?string $fecha, string $estado = 'aprobado', int $avance = 50): Tarea
    {
        return Tarea::factory()->create([
            'area_id' => $this->gerencia->id, 'estado_id' => Estado::{$estado}()->id,
            'fecha' => $fecha, 'porcentaje_avance' => $avance,
        ]);
    }

    #[Test]
    public function el_contador_de_pendientes_cuenta_lo_mismo_que_la_pantalla(): void
    {
        $gerente = $this->usuario('responsablePrimario');
        $contadores = app(ContadoresMenu::class);

        $this->assertNull($contadores->pendientes($gerente));

        Control::factory()->valorado()->count(2)->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::borrador()->id]);
        Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::borrador()->id, 'interno' => true]);
        $aprobado = Control::factory()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::aprobado()->id]);
        $aprobado->actualizaciones()->create([
            'user_id' => $gerente->id, 'mensaje' => 'Cambio', 'estado_id' => Estado::borrador()->id,
            'data' => ['tipo' => 'cambio', 'diff' => ['campos' => ['nombre' => ['antes' => 'A', 'despues' => 'B']]]],
        ]);

        $enPantalla = count(app(PendientesService::class)->paraUsuario($gerente)['detalles']);
        $this->assertSame(3, $enPantalla);
        $this->assertSame(['valor' => 3, 'color' => 'violeta', 'titulo' => 'Pendientes de decidir'], $contadores->pendientes($gerente));

        // El comité cuenta lo que espera su aprobación, no los borradores.
        $this->assertNull($contadores->pendientes($this->usuario('comite')));
    }

    #[Test]
    public function el_contador_de_vencimientos_es_rojo_con_vencidas_y_amarillo_con_por_vencer(): void
    {
        $gerente = $this->usuario('responsablePrimario');
        $contadores = app(ContadoresMenu::class);

        // Fuera del universo de Vencimientos o lejos del plazo: nada.
        $this->tarea(today()->addDays(60)->toDateString());
        $this->tarea(today()->subDay()->toDateString(), 'borrador');
        $this->tarea(today()->subDay()->toDateString(), 'aprobado', 100);
        $this->tarea(null);
        $this->assertNull($contadores->vencimientos($gerente));

        $this->tarea(today()->toDateString());
        $this->tarea(today()->addDays(30)->toDateString(), 'validado');
        $this->assertSame('amarillo', $contadores->vencimientos($gerente)['color']);
        $this->assertSame(2, $contadores->vencimientos($gerente)['valor']);

        $this->tarea(today()->subDay()->toDateString());
        $this->assertSame(['valor' => 1, 'color' => 'rojo', 'titulo' => 'Tarea vencida'], $contadores->vencimientos($gerente));

        // Otra gerencia no ve las de Legales.
        $otra = Area::factory()->gerencia()->create();
        $this->assertNull($contadores->vencimientos(User::factory()->responsablePrimario()->create(['area_id' => $otra->id])));
    }

    #[Test]
    public function el_menu_muestra_los_contadores(): void
    {
        $gerente = $this->usuario('responsablePrimario');
        Control::factory()->valorado()->create(['area_id' => $this->gerencia->id, 'estado_id' => Estado::borrador()->id]);
        $this->tarea(today()->subDays(3)->toDateString());

        $this->actingAs($gerente)->get(route('gestionriesgos.reuniones-comite.index'))
            ->assertOk()
            ->assertSee('title="Pendientes de decidir">1</span>', false)
            ->assertSee('title="Tarea vencida">1</span>', false)
            ->assertSee('bg-red-500', false);
    }
}
