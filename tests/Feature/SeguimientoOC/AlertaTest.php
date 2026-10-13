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
        'estado_evolutivo' => 'pendiente_entrega_proveedor',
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
        ->and(materialQueVence($cerca, ['estado_evolutivo' => 'se_dio_de_baja'])->alerta($hoy()))->toBeNull()   // dada de baja
        // El resto de los estados evolutivos no la apagan: sigue a la vista hasta que se archive.
        ->and(materialQueVence($cerca, ['estado_evolutivo' => 'cumplida_total'])->alerta($hoy()))->toBe('rojo')
        ->and(materialQueVence($cerca, ['estado_evolutivo' => 'finalizada'])->alerta($hoy()))->toBe('rojo')
        ->and(materialQueVence($cerca, ['estado_evolutivo' => null])->alerta($hoy()))->toBe('rojo')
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
        'rojo-sin-estado' => ['fecha_entrega' => $hoyFecha->copy()->addDays(3), 'estado_evolutivo' => null],
        'archivada' => ['fecha_entrega' => $hoyFecha->copy()->addDays(1), 'estado' => 'archivada'],
        'baja' => ['fecha_entrega' => $hoyFecha->copy()->addDays(1), 'estado_evolutivo' => 'se_dio_de_baja'],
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
