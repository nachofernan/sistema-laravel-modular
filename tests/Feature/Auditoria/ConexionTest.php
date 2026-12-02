<?php

use Illuminate\Support\Facades\DB;

uses()->group('auditoria-base');

test('la conexión auditoria apunta a su propia base y no a la de otro módulo', function () {
    $base = DB::connection('auditoria')->getDatabaseName();

    expect($base)->not->toBeEmpty()
        ->and($base)->not->toBe(DB::connection('usuarios')->getDatabaseName())
        ->and($base)->not->toBe('forge');
});

test('la conexión auditoria responde a una consulta', function () {
    expect(DB::connection('auditoria')->select('select 1 as ok')[0]->ok)->toBe(1);
});
