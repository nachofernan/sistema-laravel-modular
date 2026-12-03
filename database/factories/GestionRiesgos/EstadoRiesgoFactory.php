<?php

namespace Database\Factories\GestionRiesgos;

use App\Models\GestionRiesgos\EstadoRiesgo;
use Illuminate\Database\Eloquent\Factories\Factory;

class EstadoRiesgoFactory extends Factory
{
    protected $model = EstadoRiesgo::class;

    public function definition(): array
    {
        return [
            'nombre' => $this->faker->unique()->word(),
            'color' => $this->faker->safeColorName(),
        ];
    }
}
