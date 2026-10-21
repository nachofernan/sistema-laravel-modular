<?php

namespace Database\Seeders;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Sede;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos de EJEMPLO para ver el módulo Seguimiento de OC con contenido (no son datos reales).
 * Solo desarrollo: no está en DatabaseSeeder y se niega a correr en producción.
 *
 * Uso: php artisan db:seed --class=SeguimientoOCEjemploSeeder
 *
 * Carga dos juegos completos: uno en el área del usuario 156 y otro en el área de los usuarios 441, 289 y 440
 * (repartido entre ellos como creadores). Se pueden volver a generar: antes de crear, borra las que este seeder creó antes.
 *
 * Los textos escritos a mano (lugares, pesos, teléfonos, mails, horarios) siguen el estilo argentino.
 */
class SeguimientoOCEjemploSeeder extends Seeder
{
    /** Usuario propio (desarrollo) y usuarios que van a revisar la propuesta (comparten área). */
    private const USUARIO_PROPIO = 156;

    private const USUARIOS_REVISORES = [441, 289, 440];

    /** Prefijo de las observaciones de ejemplo: así se reconocen para borrarlas antes de volver a generar. */
    private const MARCA = '[Ejemplo] ';

    private const DESCRIPCIONES_SERVICIO = [
        'Mantenimiento preventivo de turbinas',
        'Servicio de limpieza de condensadores',
        'Reparación de tableros eléctricos de la sala de control',
        'Calibración de instrumentos de medición',
        'Pintura y señalización del sector de calderas',
        'Inspección de grúas puente',
        'Balanceo dinámico de rotores',
        'Ensayos no destructivos en tuberías de vapor',
        'Obra civil: reparación de la cámara de bombas',
        'Mantenimiento de transformadores de potencia',
        'Limpieza hidrodinámica de intercambiadores',
        'Servicio de aislación térmica en líneas de vapor',
        'Readecuación del sistema contra incendios',
        'Mantenimiento de la playa de maniobras de 132 kV',
    ];

    private const DESCRIPCIONES_MATERIAL = [
        'Provisión de repuestos para bombas de circulación',
        'Provisión de insumos de laboratorio',
        'Cojinetes y juntas para turbogrupo',
        'Aceite dieléctrico para transformadores (tambores de 200 l)',
        'Válvulas esclusa y de retención de acero forjado',
        'Cable de potencia de 13,2 kV',
        'Filtros de aire y de aceite para turbinas',
        'Elementos de protección personal (EPP)',
        'Rodamientos y retenes para motores de 6,6 kV',
        'Tubos de acero sin costura para caldera',
        'Reactivos para el tratamiento de agua de caldera',
        'Interruptores y seccionadores de media tensión',
        'Bulonería y fijaciones de alta resistencia',
        'Lubricantes y grasas para equipos rotantes',
    ];

    private const OBSERVACIONES_POLIZA = [
        'Se consulta si la documentación está OK',
        'El proveedor presentó la póliza con una cobertura menor: se pidió corregirla',
        'Renovación a cargo del proveedor antes del vencimiento',
        'Pendiente que Legales valide la aseguradora',
    ];

    private const NOMBRES = ['Martín', 'Lucas', 'Matías', 'Federico', 'Nicolás', 'Sebastián', 'Gustavo', 'Diego', 'Claudia', 'Laura', 'Verónica', 'Romina', 'Mariana', 'Silvina', 'Pablo', 'Marcelo'];

    private const APELLIDOS = ['González', 'Rodríguez', 'Fernández', 'López', 'Martínez', 'Pérez', 'Gómez', 'Sánchez', 'Romero', 'Díaz', 'Álvarez', 'Benítez', 'Acosta', 'Medina', 'Suárez', 'Ferreyra', 'Giménez', 'Ledesma'];

    private const DOMINIOS = ['metalurgicaaustral.com.ar', 'electromecanicadelsur.com.ar', 'ingenieriarioplatense.com.ar', 'suministrosindustriales.com.ar', 'tecnoserv.com.ar', 'grupopampa.com.ar', 'insumosdelparana.com.ar', 'industriasdelplata.com', 'servicioselectricosba.com.ar'];

    private const HORARIOS_DE_ENTREGA = [
        'Lunes a viernes de 8 a 15 hs',
        'Lunes a viernes de 9 a 12 y de 14 a 16 hs',
        'Lunes a jueves de 7:30 a 14:30 hs',
        'Previa coordinación telefónica',
        'Martes y jueves de 8 a 12 hs',
        'Lunes a viernes de 8 a 16 hs, con turno previo',
    ];

    /** Cuántas OC de materiales de cada caso se generan. */
    private const CASOS_DE_MATERIAL = [
        'rojo' => 4,         // la entrega vence dentro de 3 días (o ya venció)
        'amarillo' => 7,     // la entrega vence entre 4 y 10 días
        'lejano' => 16,      // falta para la entrega: sin alerta
        'sin_fecha' => 3,    // todavía sin fecha de entrega acordada
        'entregado' => 8,    // ya entregadas (total o parcialmente) y archivadas
        'baja' => 2,         // se dieron de baja: archivadas, sin entrega
        'finalizada' => 6,   // estado «Finalizada» pero todavía activas (sin archivar)
        'finalizada_archivada' => 5, // finalizadas o cumplidas hace unos meses, ya archivadas
        'parcial' => 4,      // cumplidas (parcial), activas: falta completar la entrega
        'baja_activa' => 2,  // dadas de baja pero sin archivar todavía
        'antiguo' => 8,      // de años anteriores (2 a 3 años atrás), archivadas: para probar el filtro por año del reporte
    ];

    /** Cuántas OC de servicios de cada caso se generan. */
    private const CASOS_DE_SERVICIO = [
        'rojo' => 6,         // inicio dentro de 3 días (o ya empezó) y falta algún OK
        'amarillo' => 12,    // inicio entre 4 y 15 días y falta algún OK
        'lejano' => 12,      // inicio lejano, con OK pendientes: sin alerta todavía
        'completo' => 6,     // todos los OK necesarios dados: sin alerta
        'terminado' => 19,   // obra terminada (casi todas archivadas)
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Este seeder es solo para desarrollo. No se ejecuta en producción.');

            return;
        }

        $propio = User::with('area')->find(self::USUARIO_PROPIO);
        $revisores = User::with('area')->findMany(self::USUARIOS_REVISORES);

        if (! $propio?->area || $revisores->count() !== count(self::USUARIOS_REVISORES) || $revisores->contains(fn (User $u) => ! $u->area)) {
            $this->command->error('Faltan usuarios (o su área) entre: '.implode(', ', [self::USUARIO_PROPIO, ...self::USUARIOS_REVISORES]).'.');

            return;
        }

        OrdenCompra::where('observaciones', 'like', self::MARCA.'%')->delete();

        // Un juego completo para el usuario propio, en su área...
        $this->cargarJuego([$propio], $propio->area);

        // ...y otro juego completo para el área de los revisores, repartido entre ellos (queda como «Cargada por»).
        // Visibilidad: se ve por área, así que los revisores que comparten área ven el juego entero.
        $this->cargarJuego($revisores->all(), $revisores->first()->area);
    }

    /**
     * Crea un juego completo de OC (servicios y materiales, cada uno con sus casos de alerta) en el área y sus subáreas;
     * el usuario creador de cada OC se alterna entre $usuarios.
     */
    private function cargarJuego(array $usuarios, Area $area): void
    {
        $areaIds = [$area->id, ...$area->descendantIds()];
        $proveedorIds = Proveedor::inRandomOrder()->limit(30)->pluck('id')->all();
        $sedeIds = Sede::pluck('id')->all();

        $servicios = collect(self::CASOS_DE_SERVICIO)
            ->flatMap(fn (int $cantidad, string $caso) => OrdenCompra::factory()->servicio()->count($cantidad)->make()
                ->map(fn (OrdenCompra $orden) => $this->ajustarPolizaDeAdjudicacion($orden->fill($this->fechasDelCaso($caso)))));

        $materiales = collect(self::CASOS_DE_MATERIAL)
            ->flatMap(fn (int $cantidad, string $caso) => OrdenCompra::factory()->material()->count($cantidad)->make()
                ->map(fn (OrdenCompra $orden) => $orden->fill($this->entregaDelCaso($caso, $orden->entrega_a_cargo_de === 'baesa', (bool) $orden->anticipo_financiero))));

        $ordenes = $servicios->concat($materiales)->shuffle()->values();

        foreach ($ordenes as $i => $orden) {
            $orden->fill([
                'area_id' => fake()->randomElement($areaIds),
                'user_id' => $usuarios[$i % count($usuarios)]->id,
                'proveedor_id' => $proveedorIds ? fake()->randomElement($proveedorIds) : null,
                'proveedor_contacto_email' => fake()->boolean(70) ? $this->mailArgentino() : null,
                'importe' => fake()->boolean(85) ? fake()->numberBetween(500, 90000) : null,
                'legajo_electronico' => fake()->boolean(80) ? 'LE-'.fake()->numerify('####').'/26' : null,
                'observaciones' => self::MARCA.fake()->randomElement($orden->tipo === 'material' ? self::DESCRIPCIONES_MATERIAL : self::DESCRIPCIONES_SERVICIO),
                // Las obras ya terminadas se archivan casi siempre, como en la práctica; los materiales entregados ya vienen archivados.
                'estado' => $orden->estaArchivada() || ($orden->fecha_fin_real_obra && fake()->boolean(70)) ? 'archivada' : 'activa',
            ])->save();

            if ($sedeIds) {
                $cantidad = fake()->boolean(15) ? fake()->numberBetween(2, min(3, count($sedeIds))) : 1;
                $orden->asignarSedes(fake()->randomElements($sedeIds, $cantidad));
            }
        }

        $this->command->info('Se crearon '.$ordenes->count().' OC de ejemplo en "'.$area->nombre.'" y sus subáreas, cargadas por '.collect($usuarios)->pluck('name')->implode(' y ').'.');
    }

    /**
     * Fecha de entrega, estado de seguimiento, contacto de envío y (si entrega BAESA) fechas del traslado de una OC de
     * materiales según el caso, para que la alerta (OrdenCompra::alerta) dé justo lo que dice el caso.
     */
    private function entregaDelCaso(string $caso, bool $baesa, bool $anticipo): array
    {
        $hoy = Carbon::today();

        $entrega = match ($caso) {
            'sin_fecha' => null,
            default => $hoy->copy()->addDays(match ($caso) {
                'rojo' => fake()->numberBetween(-8, OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS),
                'amarillo' => fake()->numberBetween(OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS + 1, OrdenCompra::ALERTA_ENTREGA_AMARILLO_DIAS),
                'lejano' => fake()->numberBetween(OrdenCompra::ALERTA_ENTREGA_AMARILLO_DIAS + 5, 120),
                'entregado' => fake()->numberBetween(-200, -30),
                'baja' => fake()->numberBetween(-120, 60),
                'finalizada' => fake()->numberBetween(-60, -5),
                'finalizada_archivada' => fake()->numberBetween(-150, -10),
                'parcial' => fake()->numberBetween(-45, -3),
                'baja_activa' => fake()->numberBetween(-20, 60),
                'antiguo' => fake()->numberBetween(-1000, -250),
            }),
        };
        $suscripta = $entrega
            ? $entrega->copy()->subDays(fake()->numberBetween(20, 90))
            : $hoy->copy()->subDays(fake()->numberBetween(3, 40));
        $entregado = in_array($caso, ['entregado', 'finalizada', 'finalizada_archivada', 'parcial', 'antiguo'], true);
        $archivada = in_array($caso, ['entregado', 'finalizada_archivada', 'baja', 'antiguo'], true);
        $baja = in_array($caso, ['baja', 'baja_activa'], true);
        // BAESA ya retiró: en las entregadas siempre; en las vencidas que siguen en rojo, a veces (falta llevarlo a la Central).
        $retiro = $baesa && ($entregado || ($entrega?->isPast() && ! $baja && fake()->boolean(50)))
            ? $entrega->copy()->addDays(fake()->numberBetween(0, 3))->min($hoy)
            : null;
        // A veces BAESA tiene que llevarle algo al proveedor (una muestra, un plano) antes de que éste entregue.
        $llevaAlProveedor = $baesa && ! $retiro && in_array($caso, ['amarillo', 'lejano'], true) && fake()->boolean(25);

        $datos = [
            'fecha_oc_suscripta' => $suscripta,
            'fecha_entrega' => $entrega,
            'estado' => $archivada ? 'archivada' : 'activa',
            'estado_seguimiento' => match (true) {
                $caso === 'sin_fecha' => 'pendiente_fecha',
                $baja => 'se_dio_de_baja',
                $caso === 'finalizada' => 'finalizada',
                $caso === 'parcial' => 'cumplida_parcial',
                $entregado => fake()->randomElement(['cumplida_total', 'cumplida_total', 'cumplida_parcial', 'finalizada']),
                $retiro !== null => 'pendiente_entrega_central',
                $llevaAlProveedor => 'pendiente_entrega_al_proveedor',
                $baesa => 'pendiente_retiro_proveedor',
                default => 'pendiente_entrega_del_proveedor',
            },
            'fecha_retiro' => $retiro,
            'fecha_entrega_central' => $entregado && $retiro ? $retiro->copy()->addDays(fake()->numberBetween(1, 7))->min($hoy) : null,
            'anticipo_fecha_pago' => $anticipo && $caso !== 'sin_fecha' && fake()->boolean(60) ? $suscripta->copy()->addDays(fake()->numberBetween(1, 15))->min($hoy) : null,
            'horario_entrega' => fake()->boolean(65) ? fake()->randomElement(self::HORARIOS_DE_ENTREGA) : null,
        ];

        // Contacto de envío: en la mayoría están los dos datos, en algunas uno solo y en otras ninguno.
        $contacto = fake()->randomElement(['ambos', 'ambos', 'ambos', 'telefono', 'mail', 'ninguno']);
        $datos['contacto_envio_telefono'] = in_array($contacto, ['ambos', 'telefono'], true) ? $this->telefonoArgentino() : null;
        $datos['contacto_envio_email'] = in_array($contacto, ['ambos', 'mail'], true) ? $this->mailArgentino() : null;

        return $datos;
    }

    /**
     * Alinea las fechas de la póliza de adjudicación con la fecha de la OC (la factory las arma con otra fecha), con vencimientos
     * de 3 a 12 meses y observaciones variadas.
     */
    private function ajustarPolizaDeAdjudicacion(OrdenCompra $orden): OrdenCompra
    {
        if (! $orden->poliza_adjudicacion) {
            return $orden;
        }

        $fecha = $orden->fecha_oc_suscripta->copy()->addDays(fake()->numberBetween(1, 15));

        return $orden->fill([
            'poliza_adjudicacion_fecha' => $fecha,
            'poliza_adjudicacion_vencimiento' => $fecha->copy()->addMonths(fake()->numberBetween(3, 12)),
            'poliza_adjudicacion_observaciones' => fake()->boolean(40) ? fake()->randomElement(self::OBSERVACIONES_POLIZA) : null,
        ]);
    }

    /** Un mail con nombre.apellido de un dominio de empresa argentina, sin tildes ni eñes. */
    private function mailArgentino(): string
    {
        $usuario = Str::ascii(mb_strtolower(fake()->randomElement(self::NOMBRES).'.'.fake()->randomElement(self::APELLIDOS)));

        return $usuario.'@'.fake()->randomElement(self::DOMINIOS);
    }

    /** Un teléfono como se escribe acá: fijo de AMBA, celular con +54 9, o fijo del interior con su característica. */
    private function telefonoArgentino(): string
    {
        return match (fake()->numberBetween(1, 4)) {
            1 => '011 4'.fake()->numerify('###-####'),
            2 => '+54 9 11 '.fake()->numerify('####-####'),
            3 => '011 15-'.fake()->numerify('####-####'),
            default => fake()->randomElement(['0221', '0341', '0351', '0291', '02323']).' '.fake()->numerify('4##-####'),
        };
    }

    /**
     * Fechas, OK de las áreas y «se necesita» de una OC de servicios según el caso, para que la alerta
     * (OrdenCompra::alerta) dé justo lo que dice el caso.
     */
    private function fechasDelCaso(string $caso): array
    {
        $hoy = Carbon::today();

        $inicio = $hoy->copy()->addDays(match ($caso) {
            'rojo' => fake()->numberBetween(-10, OrdenCompra::ALERTA_ROJO_DIAS),
            'amarillo' => fake()->numberBetween(OrdenCompra::ALERTA_ROJO_DIAS + 1, OrdenCompra::ALERTA_AMARILLO_DIAS),
            'lejano' => fake()->numberBetween(OrdenCompra::ALERTA_AMARILLO_DIAS + 5, 90),
            'completo' => fake()->numberBetween(-20, 40),
            'terminado' => fake()->numberBetween(-200, -60),
        });
        // Algunas obras terminadas hace casi un año con póliza de reparo sin devolver: para ver su aviso en el detalle.
        $reparoPorVencer = $caso === 'terminado' && fake()->boolean(25);
        $finReal = match (true) {
            $reparoPorVencer => $hoy->copy()->subYear()->addDays(fake()->numberBetween(-4, OrdenCompra::ALERTA_REPARO_AMARILLO_DIAS)),
            $caso === 'terminado' => null, // se calcula abajo, a partir del fin según OC
            default => null,
        };

        if ($reparoPorVencer) {
            $inicio = $finReal->copy()->subDays(fake()->numberBetween(20, 90));
        }

        $suscripta = $inicio->copy()->subDays(fake()->numberBetween(10, 40));
        $pedido = $suscripta->copy()->addDays(fake()->numberBetween(0, 5));
        $fin = $reparoPorVencer ? $finReal->copy()->subDays(fake()->numberBetween(0, 8)) : $inicio->copy()->addDays(fake()->numberBetween(15, 90));

        if ($caso === 'terminado' && ! $reparoPorVencer) {
            $finReal = $fin->copy()->addDays(fake()->numberBetween(-5, 10))->min($hoy->copy()->subDay());
        }

        $datos = [
            'fecha_oc_suscripta' => $suscripta,
            'fecha_pedido_documentacion' => $pedido,
            'fecha_inicio_obra' => $inicio,
            'fecha_inicio_real_obra' => $inicio->lte($hoy) ? $inicio->copy()->addDays(fake()->numberBetween(0, 5))->min($hoy) : null,
            'fecha_fin_obra' => $fin,
            'fecha_fin_real_obra' => $finReal,
        ];

        if ($reparoPorVencer) {
            $datos += [
                'poliza_reparo' => true,
                'poliza_reparo_numero' => fake()->numerify('#######'),
                'poliza_reparo_fecha' => $inicio->copy()->subDays(fake()->numberBetween(0, 10)),
                'poliza_reparo_devolucion_ok_proveedor' => null,
            ];
        }

        // Los casos con alerta (o que pueden tenerla) dejan de 1 a 3 OK necesarios sin dar; los demás los dan todos.
        $areas = array_keys(OrdenCompra::AREAS_OK);
        $pendientes = in_array($caso, ['rojo', 'amarillo', 'lejano'], true)
            ? fake()->randomElements($areas, fake()->numberBetween(1, 3))
            : [];

        foreach ($areas as $area) {
            $pendiente = in_array($area, $pendientes, true);
            $necesita = $pendiente || fake()->boolean(85);

            $datos["requiere_ok_$area"] = $necesita;
            $datos["fecha_ok_$area"] = $pendiente || ! $necesita
                ? null
                : $pedido->copy()->addDays(fake()->numberBetween(1, 30))->min($hoy);
        }

        // RRHH avisa hasta cuándo puede entrar el personal: alrededor del fin de obra (vencido en algunas).
        $datos['fecha_limite_ingreso_planta'] = $datos['fecha_ok_rrhh']
            ? $fin->copy()->addDays(fake()->numberBetween(-10, 15))
            : null;

        // Legales: los dos pasos previos a su OK (proveedor → Producción → Legales), sin pasarse del OK ni de hoy.
        if ($datos['requiere_ok_legales']) {
            $tope = $datos['fecha_ok_legales'] ?? $hoy;
            $aProduccion = $pedido->copy()->addDays(fake()->numberBetween(1, 6))->min($tope);

            $datos['fecha_legales_proveedor_produccion'] = $aProduccion;
            $datos['fecha_legales_produccion_legales'] = $datos['fecha_ok_legales'] || fake()->boolean(60)
                ? $aProduccion->copy()->addDays(fake()->numberBetween(0, 3))->min($tope)
                : null;
        }

        return $datos;
    }
}
