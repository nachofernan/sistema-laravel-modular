<?php

namespace Database\Seeders\Auditoria\CargaInicial;

use App\Models\Auditoria\Estado;
use Database\Seeders\Auditoria\DimensionSeeder;
use Database\Seeders\Auditoria\EstadoRiesgoSeeder;
use Database\Seeders\Auditoria\SedeSeeder;
use Illuminate\Database\Seeder;

/**
 * Orquesta la primera carga real de datos de auditoría, a partir del Excel
 * exportado a datos/*.csv (ver docs/modulos/14-AUDITORIA.md). Las áreas y los
 * usuarios no se crean: son los reales de plataforma, resueltos por
 * MapeoCargaInicial, y requieren que antes corra OrganigramaSeeder.
 *
 * Lo corre `php artisan auditoria:instalar` (paso de carga inicial), una sola vez
 * sobre la base del módulo recién migrada.
 */
class CargaInicialSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([EstadoRiesgoSeeder::class, SedeSeeder::class, DimensionSeeder::class]);
        MapeoCargaInicial::$estadoIdPorNombre = Estado::pluck('id', 'nombre')->all();

        $this->call([
            TipoRiesgoCargaInicialSeeder::class,
            RiesgoCargaInicialSeeder::class,
            PeisCargaInicialSeeder::class,
            ObjetivoCargaInicialSeeder::class,
            ControlCargaInicialSeeder::class,
            PlanAccionCargaInicialSeeder::class,
            TareaCargaInicialSeeder::class,
            PlanAccionTareaCargaInicialSeeder::class,
        ]);
    }
}
