<?php

namespace Database\Factories\GestionRiesgos;

use App\Models\GestionRiesgos\TipoRiesgo;
use Illuminate\Database\Eloquent\Factories\Factory;

class TipoRiesgoFactory extends Factory
{
    protected $model = TipoRiesgo::class;

    public function definition(): array
    {
        return [
            'nombre' => $this->faker->word(),
            'descripcion' => $this->faker->sentence(),
        ];
    }

    public function ambiental(): static
    {
        return $this->state(['metodo_evaluacion' => 'ambiental']);
    }
}
