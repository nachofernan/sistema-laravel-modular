<?php

use App\Exports\SeguimientoOC\MaterialesExport;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;

function usuarioDeExportMateriales(?Area $area, bool $conPermiso = true): User
{
    $user = User::factory()->create(['area_id' => $area?->id]);
    $rol = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);

    // El rol puede existir ya en la base con sus permisos: se fija explícitamente si tiene o no el de Ver.
    $permiso = Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']);
    $conPermiso ? $rol->givePermissionTo($permiso) : $rol->revokePermissionTo($permiso);

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $user->assignRole($rol);

    return $user;
}

function exportarMaterialesComo(User $user, array $consulta): array
{
    Excel::fake();
    test()->actingAs($user)->get(route('seguimientooc.materiales.exportar', $consulta))->assertOk();

    $filas = [];
    Excel::assertDownloaded('seguimiento-oc-materiales-'.now()->format('Y-m-d').'.xlsx', function (MaterialesExport $export) use (&$filas) {
        $filas = $export->collection()->all();

        return true;
    });

    return $filas;
}

test('un_usuario_sin_permiso_no_puede_exportar_materiales', function () {
    $user = usuarioDeExportMateriales(Area::factory()->create(), conPermiso: false);

    $this->actingAs($user)->get(route('seguimientooc.materiales.exportar', ['todos' => 1]))->assertForbidden();
});

test('el_reporte_solo_incluye_materiales_del_area_del_usuario_activos_y_archivados', function () {
    $area = Area::factory()->create();
    $otraArea = Area::factory()->create();
    $material = OrdenCompra::factory()->material()->create(['area_id' => $area->id]);
    $archivado = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'estado' => 'archivada']);
    OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    OrdenCompra::factory()->material()->create(['area_id' => $otraArea->id]);

    $filas = exportarMaterialesComo(usuarioDeExportMateriales($area), ['todos' => 1]);

    expect(collect($filas)->pluck('id')->sort()->values()->all())->toBe(collect([$material->id, $archivado->id])->sort()->values()->all());
});

test('el_rango_filtra_por_fecha_de_suscripcion', function () {
    $area = Area::factory()->create();
    $reciente = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => now()->subMonth()]);
    $vieja = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => '2023-05-10']);
    $sinFecha = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => null]);
    $user = usuarioDeExportMateriales($area);

    expect(collect(exportarMaterialesComo($user, ['desde' => now()->subMonths(3)->toDateString()]))->pluck('id')->all())->toBe([$reciente->id]);
    expect(collect(exportarMaterialesComo($user, ['desde' => '2023-01-01', 'hasta' => '2023-12-31']))->pluck('id')->all())->toBe([$vieja->id]);
    expect(collect(exportarMaterialesComo($user, ['todos' => 1]))->pluck('id')->all())->toContain($sinFecha->id);
});

test('un_rango_invalido_se_rechaza', function () {
    $user = usuarioDeExportMateriales(Area::factory()->create());

    $this->actingAs($user)->get(route('seguimientooc.materiales.exportar', ['desde' => 'cualquiera']))->assertSessionHasErrors('desde');
    $this->actingAs($user)->get(route('seguimientooc.materiales.exportar', ['desde' => '2023-06-01', 'hasta' => '2023-01-01']))->assertSessionHasErrors('hasta');
});

test('el_tiempo_de_gestion_son_los_dias_de_retiro_a_entrega_en_central_y_vacio_si_falta_una', function () {
    $area = Area::factory()->create();
    $completa = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa',
        'fecha_retiro' => '2026-09-01', 'fecha_entrega_central' => '2026-09-06',
    ]);
    $incompleta = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'fecha_retiro' => '2026-09-01', 'fecha_entrega_central' => null,
    ]);
    $export = new MaterialesExport(usuarioDeExportMateriales($area));
    $export->collection();

    expect($export->map($completa)[8])->toBe(5)
        ->and($export->map($incompleta)[8])->toBeNull();
});
