<?php

use App\Models\Capacitaciones\Capacitacion;

test('puede crear una capacitación', function () {
    $capacitacion = Capacitacion::factory()->create();

    expect($capacitacion->id)->not->toBeNull()
        ->and($capacitacion->nombre)->toBeString()->not->toBeEmpty();
});

test('una capacitación tiene fecha de inicio y fecha final', function () {
    $capacitacion = Capacitacion::factory()->create();

    expect($capacitacion->fecha_inicio)->not->toBeNull()
        ->and($capacitacion->fecha_final)->not->toBeNull();
});

test('la fecha final es posterior a la fecha de inicio', function () {
    $capacitacion = Capacitacion::factory()->create();

    expect($capacitacion->fecha_final->gte($capacitacion->fecha_inicio))->toBeTrue();
});

test('se puede crear una capacitación sin descripción', function () {
    $usuario = \App\Models\User::factory()->create();
    $usuario->assignRole(\App\Models\Usuarios\Role::firstOrCreate(['name' => 'Capacitaciones/Acceso', 'guard_name' => 'web']));
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($usuario)
        ->post(route('capacitaciones.capacitacions.store'), [
            'nombre' => 'Capacitación sin descripción',
            'fecha_inicio' => '2026-12-01',
            'fecha_final' => '2026-12-02',
            'descripcion' => '',
        ])
        ->assertRedirect();

    $capacitacion = Capacitacion::where('nombre', 'Capacitación sin descripción')->firstOrFail();
    expect($capacitacion->descripcion)->toBe('');
});
