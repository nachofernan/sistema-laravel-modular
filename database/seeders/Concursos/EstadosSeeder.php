<?php

namespace Database\Seeders\Concursos;

use App\Models\Concursos\Estado;
use Illuminate\Database\Seeder;

/**
 * Estados del concurso. Los ids son fijos: el código los usa por número (ej. 2 = Activado en
 * API/ConcursoController). Idempotente.
 */
class EstadosSeeder extends Seeder
{
    private const ESTADOS = [
        1 => 'Precarga',
        2 => 'Activado',
        3 => 'En Análisis',
        4 => 'Terminado',
        5 => 'Anulado',
    ];

    public function run(): void
    {
        foreach (self::ESTADOS as $id => $nombre) {
            Estado::updateOrCreate(['id' => $id], ['nombre' => $nombre]);
        }
    }
}
