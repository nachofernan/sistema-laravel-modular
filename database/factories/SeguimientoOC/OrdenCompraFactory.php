<?php

namespace Database\Factories\SeguimientoOC;

use App\Models\SeguimientoOC\OrdenCompra;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrdenCompraFactory extends Factory
{
    protected $model = OrdenCompra::class;

    /** Lugares de retiro del material (OC de materiales con entrega a cargo de BAESA). */
    private const LUGARES_DE_RETIRO = [
        'Parque Industrial Pilar, Pilar (Buenos Aires)',
        'Zárate (Buenos Aires)',
        'Av. Mitre 1250, Avellaneda',
        'Ruta 9 km 52, Campana',
        'Puerto de Dock Sud, Avellaneda',
        'Villa Martelli, Vicente López',
        'Parque Industrial Burzaco, Almirante Brown',
        'Parque Industrial Tortuguitas, Malvinas Argentinas',
        'Av. Circunvalación 2300, Rosario (Santa Fe)',
        'Barrio Ferreyra, Córdoba capital',
        'San Nicolás de los Arroyos (Buenos Aires)',
        'Parque Industrial Mar del Plata (Buenos Aires)',
        'Ingeniero White, Bahía Blanca',
        'Depósito del proveedor en Gral. Rodríguez (Buenos Aires)',
        'Ruta 8 km 61, Pilar',
        'Barracas, CABA',
        'Parque Industrial de Ezeiza (Buenos Aires)',
    ];

    public function definition(): array
    {
        return [
            'numero_oc' => '45'.$this->faker->numerify('########'),
            // Servicio por defecto (es lo que muestra el listado al entrar); los materiales, con ->material().
            'tipo' => 'servicio',
            'entrega_a_cargo_de' => $this->faker->randomElement(['proveedor', 'baesa']),
            'fecha_oc_suscripta' => $this->faker->date(),
        ];
    }

    /**
     * OC de servicio con fechas, OK de las áreas y pólizas verosímiles (datos de ejemplo).
     */
    public function servicio(): static
    {
        return $this->state(function () {
            $suscripta = Carbon::instance($this->faker->dateTimeBetween('-9 months', '-3 days'));
            $inicio = $suscripta->copy()->addDays($this->faker->numberBetween(1, 30));
            $fin = $inicio->copy()->addDays($this->faker->numberBetween(15, 120));
            $pedido = $this->faker->boolean(80) ? $suscripta->copy()->addDays($this->faker->numberBetween(0, 5)) : null;
            $ok = fn () => $pedido && $this->faker->boolean(60) ? $pedido->copy()->addDays($this->faker->numberBetween(1, 30)) : null;

            $okRrhh = $ok();
            $reparo = $this->faker->boolean(40);
            $fechaReparo = $inicio->copy()->subDays($this->faker->numberBetween(0, 10));
            $adjudicacion = $this->faker->boolean(15);
            $fechaAdjudicacion = $suscripta->copy()->addDays($this->faker->numberBetween(1, 15));

            return [
                'numero_oc' => $this->faker->randomElement(['4500', '4800', '4900']).$this->faker->numerify('00####'),
                'tipo' => 'servicio',
                'entrega_a_cargo_de' => $this->faker->randomElement(['proveedor', 'proveedor', 'baesa']),
                'fecha_oc_suscripta' => $suscripta,
                'fecha_inicio_obra' => $inicio,
                'fecha_inicio_real_obra' => $inicio->isPast() && $this->faker->boolean(70) ? $inicio->copy()->addDays($this->faker->numberBetween(0, 6)) : null,
                'fecha_fin_obra' => $fin,
                'fecha_fin_real_obra' => $fin->isPast() && $this->faker->boolean(50) ? $fin->copy()->addDays($this->faker->numberBetween(-5, 10)) : null,
                'fecha_pedido_documentacion' => $pedido,
                'fecha_ok_rrhh' => $okRrhh,
                // RRHH avisa hasta cuándo puede entrar el personal: alrededor del fin de obra.
                'fecha_limite_ingreso_planta' => $okRrhh ? $fin->copy()->addDays($this->faker->numberBetween(-10, 15)) : null,
                'fecha_ok_seh' => $ok(),
                'fecha_ok_ma' => $ok(),
                'fecha_ok_tesoreria' => $reparo || $adjudicacion ? $ok() : null,
                'fecha_ok_legales' => $reparo || $adjudicacion ? $ok() : null,
                // Tesorería y Legales suelen hacer falta solo cuando hay póliza; en el resto, a veces no.
                'requiere_ok_tesoreria' => $reparo || $adjudicacion || $this->faker->boolean(40),
                'requiere_ok_legales' => $reparo || $adjudicacion || $this->faker->boolean(40),
                'poliza_adjudicacion' => $adjudicacion,
                'poliza_adjudicacion_numero' => $adjudicacion ? $this->faker->numerify('######') : null,
                'poliza_adjudicacion_fecha' => $adjudicacion ? $fechaAdjudicacion : null,
                'poliza_adjudicacion_vencimiento' => $adjudicacion ? $fechaAdjudicacion->copy()->addMonths(6) : null,
                'poliza_adjudicacion_observaciones' => $adjudicacion && $this->faker->boolean(30) ? 'Se consulta si la documentación está OK' : null,
                'poliza_reparo' => $reparo,
                'poliza_reparo_numero' => $reparo ? $this->faker->numerify('#######') : null,
                'poliza_reparo_fecha' => $reparo ? $fechaReparo : null,
                'poliza_reparo_devolucion_ok_proveedor' => null,
                'poliza_reparo_observaciones' => $reparo && $this->faker->boolean(20) ? 'Pendiente de confirmación del proveedor' : null,
            ];
        });
    }

    /**
     * OC de materiales con entrega, estado de seguimiento, anticipo y, si la entrega es de BAESA, su traslado (datos de ejemplo).
     */
    public function material(): static
    {
        return $this->state(function () {
            $suscripta = Carbon::instance($this->faker->dateTimeBetween('-9 months', '-3 days'));
            $entrega = $suscripta->copy()->addDays($this->faker->numberBetween(20, 120));
            $baesa = $this->faker->boolean(35);
            $retiro = $baesa && $entrega->isPast() ? $entrega->copy()->addDays($this->faker->numberBetween(0, 5)) : null;
            $anticipo = $this->faker->boolean(25);

            return [
                'numero_oc' => $this->faker->randomElement(['4500', '4800', '4900']).$this->faker->numerify('00####'),
                'tipo' => 'material',
                'entrega_a_cargo_de' => $baesa ? 'baesa' : 'proveedor',
                'fecha_oc_suscripta' => $suscripta,
                'fecha_entrega' => $entrega,
                'estado_seguimiento' => $baesa ? 'pendiente_retiro_proveedor' : 'pendiente_entrega_del_proveedor',
                'lugar_retiro' => $baesa ? $this->faker->randomElement(self::LUGARES_DE_RETIRO) : null,
                'peso_dimensiones' => $this->faker->boolean(60) ? $this->pesoYDimensiones() : null,
                'traslado_baesa' => $baesa ? $this->faker->randomElement(array_keys(OrdenCompra::TRASLADOS_BAESA)) : null,
                'fecha_retiro' => $retiro,
                'fecha_entrega_central' => $retiro && $this->faker->boolean(60) ? $retiro->copy()->addDays($this->faker->numberBetween(1, 7)) : null,
                'anticipo_financiero' => $anticipo,
                'anticipo_fecha_pago' => $anticipo && $this->faker->boolean(60) ? $suscripta->copy()->addDays($this->faker->numberBetween(1, 15)) : null,
            ];
        });
    }

    /**
     * Peso y dimensiones como se escriben acá: sistema métrico, coma decimal y punto de miles, con pallets, bultos, tambores y bobinas.
     */
    private function pesoYDimensiones(): string
    {
        $kilos = fn (int $desde, int $hasta) => number_format($this->faker->numberBetween($desde, $hasta), 0, ',', '.');
        $metros = fn (int $desde, int $hasta) => number_format($this->faker->numberBetween($desde, $hasta) / 100, 2, ',', '.');

        return $this->faker->randomElement([
            fn () => $kilos(80, 1800).' kg, 1 pallet de '.$metros(100, 120).' x '.$metros(80, 100).' x '.$metros(60, 160).' m',
            fn () => number_format($this->faker->numberBetween(12, 95) / 10, 1, ',', '.').' tn, '.$this->faker->numberBetween(2, 6).' bultos',
            fn () => $kilos(5, 60).' kg, caja de '.$this->faker->numberBetween(30, 80).' x '.$this->faker->numberBetween(30, 60).' x '.$this->faker->numberBetween(20, 60).' cm',
            fn () => $kilos(180, 260).' kg, tambor de '.$this->faker->randomElement([200, 205]).' l',
            fn () => $this->faker->numberBetween(3, 24).' m³, '.$this->faker->numberBetween(2, 8).' pallets',
            fn () => 'Bobina de '.$metros(120, 220).' m de diámetro, '.number_format($this->faker->numberBetween(12, 60) / 10, 1, ',', '.').' tn',
            fn () => $kilos(300, 3500).' kg, '.'cajón de madera de '.$metros(120, 300).' x '.$metros(80, 120).' x '.$metros(80, 140).' m',
            fn () => 'Sin dato, a confirmar con el proveedor',
        ])();
    }
}
