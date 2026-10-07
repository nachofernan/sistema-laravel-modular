<?php

namespace Database\Seeders;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Sede;
use Illuminate\Database\Seeder;

/**
 * Datos de EJEMPLO para ver el módulo Seguimiento de OC con contenido (no son datos reales).
 * Solo desarrollo: no está en DatabaseSeeder y se niega a correr en producción.
 *
 * Uso: php artisan db:seed --class=SeguimientoOCEjemploSeeder
 *
 * Las OC quedan en el área de un usuario con el rol SeguimientoOC/OC/Administrar (y repartidas en sus
 * subáreas). Se pueden volver a generar: antes de crear, borra las que este seeder creó antes.
 */
class SeguimientoOCEjemploSeeder extends Seeder
{
    /** Prefijo de las observaciones de ejemplo: así se reconocen para borrarlas antes de volver a generar. */
    private const MARCA = '[Ejemplo] ';

    private const DESCRIPCIONES = [
        'Mantenimiento preventivo de turbinas',
        'Provisión de repuestos para bombas de circulación',
        'Servicio de limpieza de condensadores',
        'Reparación de tableros eléctricos de la sala de control',
        'Calibración de instrumentos de medición',
        'Pintura y señalización del sector de calderas',
        'Provisión de insumos de laboratorio',
        'Inspección de grúas puente',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Este seeder es solo para desarrollo. No se ejecuta en producción.');

            return;
        }

        $usuario = User::role('SeguimientoOC/OC/Administrar')->whereNotNull('area_id')->first();

        if (! $usuario) {
            $this->command->error('No hay ningún usuario con el rol SeguimientoOC/OC/Administrar y un área asignada.');

            return;
        }

        $areaIds = [$usuario->area->id, ...$usuario->area->descendantIds()];
        $proveedorIds = Proveedor::inRandomOrder()->limit(30)->pluck('id')->all();
        $sedeIds = Sede::pluck('id')->all();

        OrdenCompra::where('observaciones', 'like', self::MARCA.'%')->delete();

        $ordenes = OrdenCompra::factory()->servicio()->count(55)->make()
            ->concat(OrdenCompra::factory()->material()->count(35)->make());

        foreach ($ordenes as $orden) {
            $orden->fill([
                'area_id' => fake()->randomElement($areaIds),
                'user_id' => $usuario->id,
                'proveedor_id' => $proveedorIds ? fake()->randomElement($proveedorIds) : null,
                'proveedor_contacto_email' => fake()->boolean(70) ? fake()->safeEmail() : null,
                'legajo_electronico' => fake()->boolean(80) ? 'LE-'.fake()->numerify('####').'/26' : null,
                'observaciones' => self::MARCA.fake()->randomElement(self::DESCRIPCIONES),
                // Las obras ya terminadas se archivan casi siempre, como en la práctica.
                'estado' => $orden->fecha_fin_real_obra && fake()->boolean(70) ? 'archivada' : 'activa',
            ])->save();

            if ($sedeIds) {
                $cantidad = fake()->boolean(15) ? fake()->numberBetween(2, min(3, count($sedeIds))) : 1;
                $orden->asignarSedes(fake()->randomElements($sedeIds, $cantidad));
            }
        }

        $this->command->info('Se crearon '.$ordenes->count().' OC de ejemplo en el área "'.$usuario->area->nombre.'" y sus subáreas.');
    }
}
