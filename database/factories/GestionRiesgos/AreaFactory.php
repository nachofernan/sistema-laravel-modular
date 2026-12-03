<?php

namespace Database\Factories\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Gerencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Área del organigrama (usuarios.areas) vista desde Gestión de Riesgos. */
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

    /** Marcada como gerencia (tope) en Gestión de Riesgos, sin importar su tipo en el organigrama. */
    public function gerencia(): static
    {
        return $this->afterCreating(fn (Area $area) => Gerencia::create(['area_id' => $area->id]));
    }
}
