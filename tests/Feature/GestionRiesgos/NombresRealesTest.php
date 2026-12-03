<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Tarea;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-063: el módulo graba y muestra `realname`, no `name` (username interno, null en muchos
 * usuarios). Con `name` null, `activated_by` quedaba null y una propuesta aplicada seguía
 * figurando como pendiente.
 */
#[Group('gestionriesgos-flujo')]
class NombresRealesTest extends TestCase
{
    private Area $gerencia;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Producción']);
        $this->tarea = Tarea::factory()->create([
            'porcentaje_avance' => 10,
            'estado_id' => Estado::aprobado()->id,
            'area_id' => $this->gerencia->id,
        ]);
    }

    #[Test]
    public function una_propuesta_aplicada_por_un_usuario_sin_name_no_queda_pendiente(): void
    {
        $empleado = User::factory()->colaborador()->create(['area_id' => $this->gerencia->id, 'name' => null]);
        $comite = User::factory()->comite()->create(['area_id' => null, 'name' => null, 'realname' => 'Ana Comité']);

        $propuesta = Actualizacion::registrarCambioCampos($this->tarea, $empleado, 'Avance', ['porcentaje_avance' => 50]);
        $this->assertCount(1, $this->tarea->actualizaciones()->propuestasPendientes()->get());

        $propuesta->marcarAprobada($comite);

        $this->assertCount(0, $this->tarea->actualizaciones()->propuestasPendientes()->get());
        $this->assertSame('Ana Comité', $propuesta->fresh()->data['activated_by']);
        $this->assertEquals(50, $this->tarea->fresh()->porcentaje_avance);
    }

    #[Test]
    public function la_migracion_de_nombres_completa_activated_by_y_reescribe_los_mensajes(): void
    {
        $sinName = User::factory()->comite()->create(['name' => null, 'realname' => 'Ana Comité']);
        $conName = User::factory()->comite()->create(['name' => 'jperez', 'realname' => 'Juan Pérez']);

        $insertar = fn (User $autor, string $mensaje, ?array $data, array $extra = []) => DB::connection('gestionriesgos')
            ->table('actualizaciones')->insertGetId([
                'actualizable_type' => Tarea::class,
                'actualizable_id' => $this->tarea->id,
                'user_id' => $autor->id,
                'mensaje' => $mensaje,
                'estado_id' => Estado::aprobado()->id,
                'data' => $data === null ? null : json_encode($data),
                'created_at' => now(),
            ] + $extra);

        $aplicadaSinNombre = $insertar($sinName, 'Avance', ['tipo' => 'cambio', 'activated_by' => null], ['aprobado_por_id' => $sinName->id]);
        $aplicadaConName = $insertar($conName, 'Avance', ['tipo' => 'cambio', 'activated_by' => 'jperez']);
        $pendiente = $insertar($conName, 'Avance', ['tipo' => 'cambio']);
        $validado = $insertar($conName, 'Validado por jperez', ['tipo' => 'validacion']);
        $validadoSinName = $insertar($sinName, 'Validado por ', ['tipo' => 'validacion']);
        $rechazado = $insertar($conName, 'Rechazado por jperez: falta evidencia', ['tipo' => 'rechazo']);
        $enPlan = $insertar($conName, 'La tarea «Relevar» fue aprobada por jperez', null);
        $nota = $insertar($conName, 'Aprobado por jperezz, según lo hablado', null);

        (require database_path('migrations/GestionRiesgos/2026_12_03_100000_nombres_reales_en_actualizaciones.php'))->up();

        $fila = fn (int $id) => DB::connection('gestionriesgos')->table('actualizaciones')->find($id);
        $data = fn (int $id) => json_decode($fila($id)->data, true);

        $this->assertSame('Ana Comité', $data($aplicadaSinNombre)['activated_by']);
        $this->assertSame('Juan Pérez', $data($aplicadaConName)['activated_by']);
        $this->assertArrayNotHasKey('activated_by', $data($pendiente));
        $this->assertSame('Validado por Juan Pérez', $fila($validado)->mensaje);
        $this->assertSame('Validado por Ana Comité', $fila($validadoSinName)->mensaje);
        $this->assertSame('Rechazado por Juan Pérez: falta evidencia', $fila($rechazado)->mensaje);
        $this->assertSame('La tarea «Relevar» fue aprobada por Juan Pérez', $fila($enPlan)->mensaje);
        $this->assertSame('Aprobado por jperezz, según lo hablado', $fila($nota)->mensaje);
    }
}
