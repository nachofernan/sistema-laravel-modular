<?php

namespace Database\Factories\Auditoria;

use App\Models\Auditoria\Area;
use App\Models\Auditoria\Gerencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Área del organigrama (usuarios.areas) vista desde Auditoría. */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    public function definition(): array
    {
        return [
            'nombre' => $this->faker->unique()->words(2, true),
            'area_id' => null,
        ];
    }

    /** Marcada como gerencia (tope) en Auditoría, sin importar su tipo en el organigrama. */
    public function gerencia(): static
    {
        return $this->afterCreating(fn (Area $area) => Gerencia::create(['area_id' => $area->id]));
    }
}
