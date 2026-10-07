<?php

namespace Database\Factories\SeguimientoOC;

use App\Models\SeguimientoOC\OrdenCompra;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrdenCompraFactory extends Factory
{
    protected $model = OrdenCompra::class;

    public function definition(): array
    {
        return [
            'numero_oc' => '45'.$this->faker->numerify('########'),
            'tipo' => $this->faker->randomElement(['servicio', 'material']),
            'entrega_a_cargo_de' => $this->faker->randomElement(['proveedor', 'baesa']),
            'fecha_oc_suscripta' => $this->faker->date(),
        ];
    }
}
