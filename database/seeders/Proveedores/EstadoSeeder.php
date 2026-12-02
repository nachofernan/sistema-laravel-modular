<?php

namespace Database\Seeders\Proveedores;

use App\Models\Proveedores\Estado;
use Illuminate\Database\Seeder;

/** Estados (niveles) del proveedor, con ids fijos. Idempotente. */
class EstadoSeeder extends Seeder
{
    private const ESTADOS = [
        1 => 'Nivel 1',
        2 => 'Nivel 2',
        3 => 'Nivel 3',
        4 => 'Eliminado',
    ];

    public function run(): void
    {
        foreach (self::ESTADOS as $id => $estado) {
            Estado::updateOrCreate(['id' => $id], ['estado' => $estado]);
        }
    }
}
