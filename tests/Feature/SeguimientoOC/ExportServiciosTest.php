<?php

use App\Exports\SeguimientoOC\ServiciosExport;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;

function usuarioDeExportServicios(?Area $area, bool $conPermiso = true): User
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

function exportarServiciosComo(User $user, array $consulta): array
{
    Excel::fake();
    test()->actingAs($user)->get(route('seguimientooc.servicios.exportar', $consulta))->assertOk();

    $filas = [];
    Excel::assertDownloaded('seguimiento-oc-servicios-'.now()->format('Y-m-d').'.xlsx', function (ServiciosExport $export) use (&$filas) {
        $filas = $export->collection()->all();

        return true;
    });

    return $filas;
}

test('un_usuario_sin_permiso_no_puede_exportar_servicios', function () {
    $user = usuarioDeExportServicios(Area::factory()->create(), conPermiso: false);

    $this->actingAs($user)->get(route('seguimientooc.servicios.exportar', ['todos' => 1]))->assertForbidden();
});

test('el_reporte_de_servicios_solo_incluye_servicios_del_area_del_usuario_activos_y_archivados', function () {
    $area = Area::factory()->create();
    $servicio = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $archivado = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'estado' => 'archivada']);
    OrdenCompra::factory()->material()->create(['area_id' => $area->id]);
    OrdenCompra::factory()->servicio()->create(['area_id' => Area::factory()->create()->id]);

    $filas = exportarServiciosComo(usuarioDeExportServicios($area), ['todos' => 1]);

    expect(collect($filas)->pluck('id')->sort()->values()->all())->toBe(collect([$servicio->id, $archivado->id])->sort()->values()->all());
});

test('el_rango_del_reporte_de_servicios_filtra_por_fecha_de_suscripcion', function () {
    $area = Area::factory()->create();
    $reciente = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => now()->subMonth()]);
    OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_oc_suscripta' => '2023-05-10']);
    $user = usuarioDeExportServicios($area);

    expect(collect(exportarServiciosComo($user, ['desde' => now()->subMonths(3)->toDateString()]))->pluck('id')->all())->toBe([$reciente->id]);

    $this->actingAs($user)->get(route('seguimientooc.servicios.exportar', ['desde' => 'cualquiera']))->assertSessionHasErrors('desde');
});

test('el_tiempo_de_gestion_es_el_mayor_de_las_areas_que_ya_dieron_el_ok', function () {
    $oc = OrdenCompra::factory()->servicio()->make([
        'fecha_pedido_documentacion' => '2026-08-01',
        'requiere_ok_rrhh' => true, 'requiere_ok_seh' => true, 'requiere_ok_ma' => true,
        'requiere_ok_tesoreria' => true, 'requiere_ok_legales' => true,
        'fecha_ok_rrhh' => '2026-08-03', 'fecha_ok_seh' => null, 'fecha_ok_ma' => null,
        'fecha_ok_tesoreria' => null, 'fecha_ok_legales' => null,
    ]);

    // Pasó mucho desde el pedido, pero solo RRHH contestó (a los 2 días): las pendientes no suman.
    expect($oc->tiempoDeGestion())->toBe(2);

    // Al contestar otra área, el número crece.
    $oc->fecha_ok_ma = '2026-08-09';
    expect($oc->tiempoDeGestion())->toBe(8);

    // Sin ningún OK, o sin pedido de documentación, no hay tiempo de gestión.
    $oc->fill(['fecha_ok_rrhh' => null, 'fecha_ok_ma' => null]);
    expect($oc->tiempoDeGestion())->toBeNull();

    $oc->fill(['fecha_pedido_documentacion' => null, 'fecha_ok_rrhh' => '2026-08-03']);
    expect($oc->tiempoDeGestion())->toBeNull();
});

test('las_columnas_del_reporte_de_servicios_muestran_fechas_dias_y_na', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'fecha_pedido_documentacion' => '2026-08-01',
        'requiere_ok_rrhh' => true, 'fecha_ok_rrhh' => '2026-08-05',
        'requiere_ok_seh' => true, 'fecha_ok_seh' => null,
        'requiere_ok_ma' => false, 'fecha_ok_ma' => null,
        'requiere_ok_tesoreria' => true, 'fecha_ok_tesoreria' => null,
        'requiere_ok_legales' => true, 'fecha_ok_legales' => null,
        'anticipo_financiero' => true, 'poliza_adjudicacion' => false, 'poliza_reparo' => true,
    ]);
    $export = new ServiciosExport(usuarioDeExportServicios($area));
    $export->collection();
    $fila = $export->map($oc);

    expect($fila[6])->toBe('01/08/2026')   // comunicación al proveedor
        ->and($fila[7])->toBe('05/08/2026') // respuesta RRHH
        ->and($fila[8])->toBeNull()          // SH pendiente
        ->and($fila[9])->toBe('N/A')         // MA no se necesita
        ->and($fila[10])->toBe('SI')         // póliza (reparo)
        ->and($fila[12])->toBe('SI')         // anticipo
        ->and($fila[14])->toBe(4)            // tiempo de gestión
        ->and($fila[15])->toBe(4)            // días RRHH
        ->and($fila[16])->toBeNull();        // días SH: pendiente, no cuenta
});
