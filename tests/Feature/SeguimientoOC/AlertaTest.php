<?php

use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\Usuarios\Area;
use Illuminate\Support\Carbon;

/**
 * Una OC de servicios en curso, con los cinco OK necesarios y pendientes, sin guardar en la base.
 * Se le pisa lo que haga falta para cada caso.
 */
function ocEnCurso(Carbon $inicio, array $extra = []): OrdenCompra
{
    return OrdenCompra::factory()->servicio()->make(array_merge([
        'tipo' => 'servicio',
        'estado' => 'activa',
        'fecha_inicio_obra' => $inicio,
        'fecha_fin_real_obra' => null,
        'fecha_ok_rrhh' => null, 'requiere_ok_rrhh' => true,
        'fecha_ok_seh' => null, 'requiere_ok_seh' => true,
        'fecha_ok_ma' => null, 'requiere_ok_ma' => true,
        'fecha_ok_tesoreria' => null, 'requiere_ok_tesoreria' => true,
        'fecha_ok_legales' => null, 'requiere_ok_legales' => true,
    ], $extra));
}

$hoy = fn () => Carbon::parse('2026-10-10');

test('la alerta pasa de nada a amarillo y a rojo segun los dias al inicio de obra', function () use ($hoy) {
    $dias = fn (int $d) => ocEnCurso($hoy()->copy()->addDays($d))->alerta($hoy());

    expect($dias(40))->toBeNull()
        ->and($dias(16))->toBeNull()          // un día antes de entrar en amarillo
        ->and($dias(15))->toBe('amarillo')    // justo 15 días
        ->and($dias(4))->toBe('amarillo')     // un día antes de entrar en rojo
        ->and($dias(3))->toBe('rojo')         // justo 3 días
        ->and($dias(0))->toBe('rojo')         // empieza hoy
        ->and($dias(-5))->toBe('rojo');       // la obra ya empezó y falta el OK
});

test('no hay alerta sin inicio de obra ni archivada ni con la obra terminada', function () use ($hoy) {
    $cerca = $hoy()->copy()->addDays(2);

    expect(ocEnCurso($cerca)->alerta($hoy()))->toBe('rojo')                                   // control: sí alerta
        ->and(ocEnCurso($cerca, ['fecha_inicio_obra' => null])->alerta($hoy()))->toBeNull()   // sin fecha de inicio
        ->and(ocEnCurso($cerca, ['tipo' => 'material'])->alerta($hoy()))->toBeNull()          // un material no mira el inicio de obra
        ->and(ocEnCurso($cerca, ['estado' => 'archivada'])->alerta($hoy()))->toBeNull()       // archivada
        ->and(ocEnCurso($cerca, ['fecha_fin_real_obra' => $hoy()->copy()->subDay()])->alerta($hoy()))->toBeNull(); // terminada
});

test('no hay alerta si no falta ningun ok que se necesite', function () use ($hoy) {
    $cerca = $hoy()->copy()->addDays(2);
    $todosOk = [
        'fecha_ok_rrhh' => '2026-09-01', 'fecha_ok_seh' => '2026-09-01', 'fecha_ok_ma' => '2026-09-01',
        'fecha_ok_tesoreria' => '2026-09-01', 'fecha_ok_legales' => '2026-09-01',
    ];

    // Todos dieron el OK.
    expect(ocEnCurso($cerca, $todosOk)->alerta($hoy()))->toBeNull();

    // Falta Legales, pero no se necesita: no alerta. Si se necesita, sí.
    expect(ocEnCurso($cerca, array_merge($todosOk, ['fecha_ok_legales' => null, 'requiere_ok_legales' => false]))->alerta($hoy()))->toBeNull()
        ->and(ocEnCurso($cerca, array_merge($todosOk, ['fecha_ok_legales' => null, 'requiere_ok_legales' => true]))->alerta($hoy()))->toBe('rojo');
});

test('ok pendientes lista solo los que se necesitan y no tienen fecha', function () use ($hoy) {
    $oc = ocEnCurso($hoy()->copy()->addDays(10), [
        'fecha_ok_rrhh' => '2026-09-01',                          // ya dio el OK
        'requiere_ok_tesoreria' => false,                         // no se necesita
        'requiere_ok_legales' => false, 'fecha_ok_legales' => null,
    ]);

    expect($oc->okPendientes())->toBe(['seh' => 'Seguridad e Higiene', 'ma' => 'Medio Ambiente']);
});

test('el orden por urgencia en la base coincide con la alerta', function () use ($hoy) {
    $area = Area::factory()->create();
    $hoyFecha = $hoy();

    $casos = [
        'sin-inicio' => ['fecha_inicio_obra' => null],
        'lejos' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(60)],
        'amarillo-10' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(10)],
        'amarillo-14' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(14)],
        'rojo-2' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(2)],
        'rojo-ya-empezo' => ['fecha_inicio_obra' => $hoyFecha->copy()->subDays(4)],
        'archivada' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(1), 'estado' => 'archivada'],
        'terminada' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(1), 'fecha_fin_real_obra' => $hoyFecha->copy()->subDay()],
        'sin-pendientes' => ['fecha_inicio_obra' => $hoyFecha->copy()->addDays(1), 'fecha_ok_rrhh' => '2026-09-01', 'fecha_ok_seh' => '2026-09-01', 'fecha_ok_ma' => '2026-09-01', 'fecha_ok_tesoreria' => '2026-09-01', 'fecha_ok_legales' => '2026-09-01'],
        'material' => ['tipo' => 'material', 'fecha_inicio_obra' => $hoyFecha->copy()->addDays(1)],
    ];

    foreach ($casos as $nombre => $extra) {
        $oc = ocEnCurso($hoyFecha, $extra);
        $oc->fill(['area_id' => $area->id, 'numero_oc' => "ZZQ-$nombre"])->save();
    }

    $ordenadas = OrdenCompra::where('area_id', $area->id)->ordenadasPorUrgencia($hoyFecha)->get();
    $rango = fn (OrdenCompra $oc) => ['rojo' => 0, 'amarillo' => 1][$oc->alerta($hoyFecha)] ?? 2;

    // Los rangos salen en orden creciente: primero lo rojo, después lo amarillo, al final el resto.
    expect($ordenadas->map($rango)->all())->toBe($ordenadas->map($rango)->sort()->values()->all())
        ->and($ordenadas->map($rango)->countBy()->all())->toBe([0 => 2, 1 => 2, 2 => 6]);

    // Dentro de cada grupo, por inicio de obra: el que ya empezó antes que el que empieza en 2 días; el de 10 antes que el de 14.
    $numeros = $ordenadas->pluck('numero_oc');
    expect($numeros->search('ZZQ-rojo-ya-empezo'))->toBeLessThan($numeros->search('ZZQ-rojo-2'))
        ->and($numeros->search('ZZQ-amarillo-10'))->toBeLessThan($numeros->search('ZZQ-amarillo-14'))
        ->and($numeros->search('ZZQ-rojo-2'))->toBeLessThan($numeros->search('ZZQ-amarillo-10'))
        // Sin fecha de inicio va al final de todo.
        ->and($numeros->last())->toBe('ZZQ-sin-inicio');
});

// --- Materiales: la fecha de entrega ----------------------------------------

/**
 * Una OC de materiales activa cuya entrega vence en la fecha dada, sin guardar en la base.
 */
function materialQueVence(?Carbon $entrega, array $extra = []): OrdenCompra
{
    return OrdenCompra::factory()->material()->make(array_merge([
        'estado' => 'activa',
        'fecha_entrega' => $entrega,
        'estado_seguimiento' => 'pendiente_entrega_del_proveedor',
    ], $extra));
}

test('la alerta de materiales pasa a amarillo y a rojo segun los dias a la fecha de entrega', function () use ($hoy) {
    $dias = fn (int $d) => materialQueVence($hoy()->copy()->addDays($d))->alerta($hoy());

    expect($dias(40))->toBeNull()
        ->and($dias(11))->toBeNull()          // un día antes de entrar en amarillo
        ->and($dias(10))->toBe('amarillo')    // justo 10 días
        ->and($dias(4))->toBe('amarillo')     // un día antes de entrar en rojo
        ->and($dias(3))->toBe('rojo')         // justo 3 días
        ->and($dias(0))->toBe('rojo')         // vence hoy
        ->and($dias(-5))->toBe('rojo');       // ya venció
});

test('la alerta de materiales se apaga solo archivada dada de baja o sin fecha', function () use ($hoy) {
    $cerca = $hoy()->copy()->addDays(2);

    expect(materialQueVence($cerca)->alerta($hoy()))->toBe('rojo')                                              // control: sí alerta
        ->and(materialQueVence(null)->alerta($hoy()))->toBeNull()                                               // sin fecha de entrega
        ->and(materialQueVence($cerca, ['estado' => 'archivada'])->alerta($hoy()))->toBeNull()                  // archivada
        ->and(materialQueVence($cerca, ['estado_seguimiento' => 'se_dio_de_baja'])->alerta($hoy()))->toBeNull()   // dada de baja
        // El resto de los estados evolutivos no la apagan: sigue a la vista hasta que se archive.
        ->and(materialQueVence($cerca, ['estado_seguimiento' => 'cumplida_total'])->alerta($hoy()))->toBe('rojo')
        ->and(materialQueVence($cerca, ['estado_seguimiento' => 'finalizada'])->alerta($hoy()))->toBe('rojo')
        ->and(materialQueVence($cerca, ['estado_seguimiento' => null])->alerta($hoy()))->toBe('rojo')
        ->and(materialQueVence($cerca, ['fecha_entrega_central' => $hoy()->copy()->subDay()])->alerta($hoy()))->toBe('rojo');
});

test('el orden por urgencia de entrega en la base coincide con la alerta', function () use ($hoy) {
    $area = Area::factory()->create();
    $hoyFecha = $hoy();

    $casos = [
        'sin-fecha' => ['fecha_entrega' => null],
        'lejos' => ['fecha_entrega' => $hoyFecha->copy()->addDays(60)],
        'amarillo-6' => ['fecha_entrega' => $hoyFecha->copy()->addDays(6)],
        'amarillo-9' => ['fecha_entrega' => $hoyFecha->copy()->addDays(9)],
        'rojo-2' => ['fecha_entrega' => $hoyFecha->copy()->addDays(2)],
        'rojo-vencida' => ['fecha_entrega' => $hoyFecha->copy()->subDays(4)],
        'rojo-sin-estado' => ['fecha_entrega' => $hoyFecha->copy()->addDays(3), 'estado_seguimiento' => null],
        'archivada' => ['fecha_entrega' => $hoyFecha->copy()->addDays(1), 'estado' => 'archivada'],
        'baja' => ['fecha_entrega' => $hoyFecha->copy()->addDays(1), 'estado_seguimiento' => 'se_dio_de_baja'],
    ];

    foreach ($casos as $nombre => $extra) {
        $oc = materialQueVence($hoyFecha, $extra);
        $oc->fill(['area_id' => $area->id, 'numero_oc' => "ZZQ-$nombre"])->save();
    }

    $ordenadas = OrdenCompra::where('area_id', $area->id)->ordenadasPorUrgenciaDeEntrega($hoyFecha)->get();
    $rango = fn (OrdenCompra $oc) => ['rojo' => 0, 'amarillo' => 1][$oc->alerta($hoyFecha)] ?? 2;

    expect($ordenadas->map($rango)->all())->toBe($ordenadas->map($rango)->sort()->values()->all())
        ->and($ordenadas->map($rango)->countBy()->all())->toBe([0 => 3, 1 => 2, 2 => 4]);

    $numeros = $ordenadas->pluck('numero_oc');
    expect($numeros->search('ZZQ-rojo-vencida'))->toBeLessThan($numeros->search('ZZQ-rojo-2'))
        ->and($numeros->search('ZZQ-amarillo-6'))->toBeLessThan($numeros->search('ZZQ-amarillo-9'))
        ->and($numeros->search('ZZQ-rojo-sin-estado'))->toBeLessThan($numeros->search('ZZQ-amarillo-6'))
        ->and($numeros->last())->toBe('ZZQ-sin-fecha');
});

// --- Servicios: días de cada OK, tramos de Legales y póliza de reparo --------

test('los dias de cada ok se cuentan desde el pedido de documentacion', function () use ($hoy) {
    $oc = ocEnCurso($hoy()->copy()->addDays(30), [
        'fecha_pedido_documentacion' => '2026-10-01',
        'fecha_ok_rrhh' => '2026-10-07',                              // tardó 6 días
        'fecha_ok_seh' => null,                                       // pendiente: van 9 días al 10/10
        'fecha_ok_ma' => null, 'requiere_ok_ma' => false,             // no se necesita y no se dio
        'fecha_ok_tesoreria' => '2026-10-03', 'requiere_ok_tesoreria' => false, // no se necesitaba, pero contestó
    ]);

    expect($oc->diasDeOk('rrhh', $hoy()))->toBe(6)
        ->and($oc->diasDeOk('seh', $hoy()))->toBe(9)
        ->and($oc->diasDeOk('ma', $hoy()))->toBeNull()
        ->and($oc->diasDeOk('tesoreria', $hoy()))->toBe(2);

    // Sin pedido de documentación no hay desde dónde contar.
    expect($oc->fill(['fecha_pedido_documentacion' => null])->diasDeOk('rrhh', $hoy()))->toBeNull();
});

test('los tramos de legales cuentan los dias entre cada paso', function () use ($hoy) {
    $oc = ocEnCurso($hoy()->copy()->addDays(30), [
        'fecha_pedido_documentacion' => '2026-09-01',
        'fecha_legales_proveedor_produccion' => '2026-09-05',
        'fecha_legales_produccion_legales' => '2026-09-06',
        'fecha_ok_legales' => '2026-09-16',
    ]);

    expect(collect($oc->tramosDeLegales())->pluck('dias', 'nombre')->all())->toBe([
        'Proveedor → Producción' => 4,
        'Producción → Legales' => 1,
        'Legales → Producción' => 10,
    ])->and($oc->diasDeOk('legales', $hoy()))->toBe(15);

    // Si falta un paso, ni ese tramo ni el siguiente tienen días.
    $oc->fill(['fecha_legales_produccion_legales' => null]);

    expect(collect($oc->tramosDeLegales())->pluck('dias')->all())->toBe([4, null, null]);
});

test('el aviso de la poliza de adjudicacion depende de los dias que faltan para devolverla', function () use ($hoy) {
    // Se devuelve 30 días después del fin real de la obra.
    $adjudicacion = fn (int $diasParaDevolver, array $extra = []) => ocEnCurso($hoy()->copy()->subYear(), array_merge([
        'poliza_adjudicacion' => true,
        'poliza_adjudicacion_devolucion_ok_proveedor' => null,
        'fecha_fin_real_obra' => $hoy()->copy()->subDays(30)->addDays($diasParaDevolver),
    ], $extra));

    expect($adjudicacion(20)->fechaDevolucionAdjudicacion()->format('Y-m-d'))->toBe($hoy()->copy()->addDays(20)->format('Y-m-d'));

    expect($adjudicacion(16)->alertaDeAdjudicacion($hoy()))->toBeNull()
        ->and($adjudicacion(15)->alertaDeAdjudicacion($hoy()))->toBe('amarillo')
        ->and($adjudicacion(4)->alertaDeAdjudicacion($hoy()))->toBe('amarillo')
        ->and($adjudicacion(3)->alertaDeAdjudicacion($hoy()))->toBe('rojo')
        ->and($adjudicacion(-10)->alertaDeAdjudicacion($hoy()))->toBe('rojo')                       // ya venció
        ->and($adjudicacion(2, ['estado' => 'archivada'])->alertaDeAdjudicacion($hoy()))->toBe('rojo')
        // No avisa si la póliza no es requerida (o no se definió), si ya se confirmó la devolución o sin fin real de obra.
        ->and($adjudicacion(2, ['poliza_adjudicacion' => false])->alertaDeAdjudicacion($hoy()))->toBeNull()
        ->and($adjudicacion(2, ['poliza_adjudicacion' => null])->alertaDeAdjudicacion($hoy()))->toBeNull()
        ->and($adjudicacion(2, ['poliza_adjudicacion_devolucion_ok_proveedor' => '2026-10-01'])->alertaDeAdjudicacion($hoy()))->toBeNull()
        ->and($adjudicacion(2, ['fecha_fin_real_obra' => null])->alertaDeAdjudicacion($hoy()))->toBeNull()
        ->and($adjudicacion(2, ['fecha_fin_real_obra' => null])->fechaDevolucionAdjudicacion())->toBeNull();
});

test('el aviso de la poliza de reparo depende de los dias que faltan para devolverla', function () use ($hoy) {
    // Se devuelve un año después del fin real de la obra.
    $reparo = fn (int $diasParaDevolver, array $extra = []) => ocEnCurso($hoy()->copy()->subYears(2), array_merge([
        'poliza_reparo' => true,
        'poliza_reparo_devolucion_ok_proveedor' => null,
        'fecha_fin_real_obra' => $hoy()->copy()->subYear()->addDays($diasParaDevolver),
    ], $extra));

    expect($reparo(40)->fechaDevolucionReparo()->format('Y-m-d'))->toBe($hoy()->copy()->addDays(40)->format('Y-m-d'));

    expect($reparo(40)->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(16)->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(15)->alertaDeReparo($hoy()))->toBe('amarillo')
        ->and($reparo(4)->alertaDeReparo($hoy()))->toBe('amarillo')
        ->and($reparo(3)->alertaDeReparo($hoy()))->toBe('rojo')
        ->and($reparo(-10)->alertaDeReparo($hoy()))->toBe('rojo')                                   // ya venció
        // Avisa aunque la OC esté archivada: vence un año después de terminada la obra.
        ->and($reparo(2, ['estado' => 'archivada'])->alertaDeReparo($hoy()))->toBe('rojo')
        // No avisa si la póliza no es requerida (o no se definió), si ya se confirmó la devolución o sin fin real de obra.
        ->and($reparo(2, ['poliza_reparo' => false])->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(2, ['poliza_reparo' => null])->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(2, ['poliza_reparo_devolucion_ok_proveedor' => '2026-10-01'])->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(2, ['fecha_fin_real_obra' => null])->alertaDeReparo($hoy()))->toBeNull()
        ->and($reparo(2, ['fecha_fin_real_obra' => null])->fechaDevolucionReparo())->toBeNull();
});
