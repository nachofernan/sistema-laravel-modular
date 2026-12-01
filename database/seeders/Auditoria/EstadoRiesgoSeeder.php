<?php

namespace Database\Seeders\Auditoria;

use App\Models\Auditoria\Estado;
use Illuminate\Database\Seeder;

class EstadoRiesgoSeeder extends Seeder
{
    public function run(): void
    {
        $estados = [
            ['nombre' => 'borrador', 'color' => 'gray'],
            ['nombre' => 'validado', 'color' => 'blue'],
            ['nombre' => 'aprobado', 'color' => 'green'],
            ['nombre' => 'borrado',  'color' => 'red'],
        ];

        foreach ($estados as $estado) {
            Estado::updateOrCreate(['nombre' => $estado['nombre']], $estado);
        }
    }
}
