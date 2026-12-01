<?php

use Illuminate\Support\Facades\DB;

test('la conexión seguimientooc apunta a su propia base y no a la de otro módulo', function () {
    $base = DB::connection('seguimientooc')->getDatabaseName();

    expect($base)->not->toBeEmpty()
        ->and($base)->not->toBe(DB::connection('usuarios')->getDatabaseName())
        ->and($base)->not->toBe('forge');
});

test('la conexión seguimientooc responde a una consulta', function () {
    expect(DB::connection('seguimientooc')->select('select 1 as ok')[0]->ok)->toBe(1);
});
