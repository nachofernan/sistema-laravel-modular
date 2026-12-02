<?php

use App\Models\Auditoria\Area;
use App\Models\Auditoria\Riesgo;
use App\Models\User;
use App\Models\Usuarios\Role;
use Database\Seeders\Auditoria\EstadoRiesgoSeeder;
use Spatie\Permission\PermissionRegistrar;

uses()->group('auditoria-acceso');

/*
 * Núcleo de la integración con plataforma: permisos (qué acción) + jerarquía de área (dónde),
 * "sin área" ya no es superusuario, el tope de Auditoría sale de la tabla `gerencias` y el
 * superadmin de plataforma no se saltea el ciclo de estados. Ver UsuarioAuditoria.
 */

beforeEach(function () {
    $this->seed(EstadoRiesgoSeeder::class);

    $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia A']);
    $this->subarea = Area::factory()->create(['nombre' => 'Sub A', 'area_id' => $this->gerencia->id]);
    $this->otraGerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia B']);
});

function riesgoEn(Area $area, string $estado = 'borrador'): Riesgo
{
    return Riesgo::factory()->{$estado}()->create(['area_id' => $area->id]);
}

test('un usuario sin area no gestiona ningun area', function () {
    $usuario = User::factory()->colaborador()->create();

    expect($usuario->puedeGestionarArea($this->gerencia->id))->toBeFalse()
        ->and($usuario->idsAreasGestionables())->toBe([])
        ->and($usuario->can('update', riesgoEn($this->gerencia)))->toBeFalse();
});

test('un usuario sin area y sin rol no entra al modulo ni ve borradores', function () {
    $usuario = User::factory()->sinArea()->create(['legajo' => null]);
    $borrador = riesgoEn($this->gerencia);

    $this->actingAs($usuario)->get(route('auditoria.riesgos.index'))->assertForbidden();
    expect($usuario->can('view', $borrador))->toBeFalse()
        ->and(Riesgo::visiblePara($usuario)->pluck('id'))->not->toContain($borrador->id);
});

test('el admin de auditoria gestiona todas', function () {
    $admin = User::factory()->adminAuditoria()->create();
    $borrador = riesgoEn($this->otraGerencia);

    expect($admin->puedeGestionarArea($this->otraGerencia->id))->toBeTrue()
        ->and($admin->can('view', $borrador))->toBeTrue()
        ->and($admin->can('validar', $borrador))->toBeTrue()
        ->and(Riesgo::visiblePara($admin)->pluck('id'))->toContain($borrador->id);
});

test('con solo acceso ve pero no muta', function () {
    $lector = User::factory()->sinArea()->create(['legajo' => null, 'area_id' => $this->gerencia->id]);
    $lector->assignRole(User::ROL_AUDITORIA_ACCESO);
    $riesgo = riesgoEn($this->gerencia);

    expect($lector->can('view', $riesgo))->toBeTrue()
        ->and($lector->can('update', $riesgo))->toBeFalse()
        ->and($lector->can('create', [Riesgo::class, $this->gerencia->id]))->toBeFalse();

    $this->actingAs($lector)->post(route('auditoria.riesgos.validar', $riesgo))->assertForbidden();
});

test('un colaborador edita en su area pero no valida', function () {
    $colaborador = User::factory()->colaborador()->create(['area_id' => $this->subarea->id]);
    $riesgo = riesgoEn($this->subarea);

    expect($colaborador->can('update', $riesgo))->toBeTrue()
        ->and($colaborador->can('validar', $riesgo))->toBeFalse();
});

test('un responsable primario no valida fuera de su subarbol', function () {
    $rp = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);

    expect($rp->can('validar', riesgoEn($this->subarea)))->toBeTrue()
        ->and($rp->can('validar', riesgoEn($this->otraGerencia)))->toBeFalse();
});

test('quitar un permiso del rol corta la accion aunque la jerarquia la permita', function () {
    $rp = User::factory()->responsablePrimario()->create(['area_id' => $this->gerencia->id]);
    $riesgo = riesgoEn($this->gerencia);
    expect($rp->can('validar', $riesgo))->toBeTrue();

    Role::findByName(User::ROL_AUDITORIA_RESPONSABLE_PRIMARIO)->revokePermissionTo('Auditoria/Riesgos/Validar');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($rp->fresh()->can('validar', $riesgo))->toBeFalse()
        ->and($rp->fresh()->can('validar', Riesgo::factory()->borrador()->create(['area_id' => $this->gerencia->id])))->toBeFalse();
});

test('un area marcada como gerencia es tope aunque su tipo sea coordinacion', function () {
    // Prensa: Coordinación en el organigrama, gerencia para Auditoría.
    $raiz = Area::factory()->create(['nombre' => 'Gerencia General']);
    $prensa = Area::factory()->gerencia()->create(['nombre' => 'Prensa', 'area_id' => $raiz->id]);
    $sector = Area::factory()->create(['nombre' => 'Sector de Prensa', 'area_id' => $prensa->id]);

    expect($sector->gerencia()?->is($prensa))->toBeTrue()
        ->and($prensa->esGerencia())->toBeTrue()
        ->and($raiz->esGerencia())->toBeFalse()
        // El tope corta la cadena de responsables: no se sube a Gerencia General.
        ->and($sector->idsAreasDeResponsables())->not->toContain($raiz->id);
});

test('el superadmin no saltea el ciclo de estados de auditoria', function () {
    $superadmin = User::factory()->sinArea()->create(['legajo' => null]);
    $superadmin->assignRole(Role::firstOrCreate(['name' => 'Plataforma/Admin', 'guard_name' => 'web']));

    // Como admin de Auditoría valida un borrador de cualquier área…
    expect($superadmin->can('validar', riesgoEn($this->otraGerencia)))->toBeTrue()
        // …pero no lo aprobado: la policy decide, el Gate::before no le da un true ciego.
        ->and($superadmin->can('validar', riesgoEn($this->otraGerencia, 'aprobado')))->toBeFalse()
        ->and($superadmin->can('aprobar', riesgoEn($this->otraGerencia, 'borrador')))->toBeFalse();
});

test('el comite ve el panorama de todas las areas', function () {
    $comite = User::factory()->comite()->create(['area_id' => $this->subarea->id]);
    $ajeno = riesgoEn($this->otraGerencia, 'aprobado');

    expect($comite->veTodasLasAreas())->toBeTrue()
        ->and(Riesgo::deCascadaArea($comite)->pluck('id'))->toContain($ajeno->id)
        // El panorama no le abre los borradores ajenos.
        ->and($comite->can('view', riesgoEn($this->otraGerencia)))->toBeFalse();
});
