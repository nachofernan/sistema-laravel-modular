<?php

use Illuminate\Support\Facades\DB;

uses()->group('gestionriesgos-base');

test('la conexión de gestión de riesgos apunta a su propia base y no a la de otro módulo', function () {
    $base = DB::connection('gestionriesgos')->getDatabaseName();

    expect($base)->not->toBeEmpty()
        ->and($base)->not->toBe(DB::connection('usuarios')->getDatabaseName())
        ->and($base)->not->toBe('forge');
});

test('la conexión de gestión de riesgos responde a una consulta', function () {
    expect(DB::connection('gestionriesgos')->select('select 1 as ok')[0]->ok)->toBe(1);
});
