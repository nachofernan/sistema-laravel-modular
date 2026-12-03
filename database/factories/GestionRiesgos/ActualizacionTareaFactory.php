<?php

namespace Database\Factories\GestionRiesgos;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActualizacionTareaFactory extends Factory
{
    protected $model = Actualizacion::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->sinArea(),
            'mensaje' => $this->faker->sentence(),
            'data' => null,
        ];
    }
}
