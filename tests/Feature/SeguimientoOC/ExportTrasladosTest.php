<?php

use App\Exports\SeguimientoOC\TrasladosExport;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use App\Models\Usuarios\Sede;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;

function usuarioDeExportTraslados(?Area $area, bool $conPermiso = true): User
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

function exportarTrasladosComo(User $user, array $consulta): array
{
    Excel::fake();
    test()->actingAs($user)->get(route('seguimientooc.materiales.exportar-traslados', $consulta))->assertOk();

    $filas = [];
    Excel::assertDownloaded('seguimiento-oc-traslados-'.now()->format('Y-m-d').'.xlsx', function (TrasladosExport $export) use (&$filas) {
        $filas = $export->collection()->all();

        return true;
    });

    return $filas;
}

test('un_usuario_sin_permiso_no_puede_exportar_traslados', function () {
    $user = usuarioDeExportTraslados(Area::factory()->create(), conPermiso: false);

    $this->actingAs($user)->get(route('seguimientooc.materiales.exportar-traslados', ['todos' => 1]))->assertForbidden();
});

test('los_traslados_son_las_oc_de_baesa_con_fecha_de_retiro_del_area_del_usuario_de_cualquier_tipo', function () {
    $area = Area::factory()->create();
    $material = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => now()->subDays(5)]);
    $servicio = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => now()->subDays(6), 'estado' => 'archivada']);
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'proveedor', 'fecha_retiro' => now()->subDays(5)]);
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => null]);
    OrdenCompra::factory()->material()->create(['area_id' => Area::factory()->create()->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => now()->subDays(5)]);

    $filas = exportarTrasladosComo(usuarioDeExportTraslados($area), ['todos' => 1]);

    expect(collect($filas)->pluck('id')->sort()->values()->all())->toBe(collect([$material->id, $servicio->id])->sort()->values()->all());
});

test('el_rango_de_traslados_filtra_por_fecha_de_retiro_y_se_rechaza_si_es_invalido', function () {
    $area = Area::factory()->create();
    $reciente = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => now()->subMonth(), 'fecha_oc_suscripta' => '2020-01-01']);
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => '2023-05-10', 'fecha_oc_suscripta' => now()]);
    $user = usuarioDeExportTraslados($area);

    expect(collect(exportarTrasladosComo($user, ['desde' => now()->subMonths(3)->toDateString()]))->pluck('id')->all())->toBe([$reciente->id]);

    $this->actingAs($user)->get(route('seguimientooc.materiales.exportar-traslados', ['desde' => 'fecha-invalida']))->assertSessionHasErrors('desde');
});

test('la_fila_de_traslado_lleva_salida_llegada_moneda_valor_carga_valor_en_dolares_vacio_origen_destino_y_transporte', function () {
    $area = Area::factory()->create();
    $sede = Sede::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'numero_oc' => 'ZZQ-TRAS-1',
        'fecha_retiro' => '2026-04-09', 'fecha_entrega_central' => '2026-04-23',
        'importe' => 2154, 'moneda' => 'ARS', 'lugar_retiro' => 'CABA', 'traslado_baesa' => 'transportista',
    ]);
    $oc->asignarSedes([$sede->id]);

    $export = new TrasladosExport(usuarioDeExportTraslados($area));
    $export->collection();
    $fila = $export->map($oc->fresh('ordenCompraSedes'));

    expect($fila[0])->toBe('ZZQ-TRAS-1')
        ->and($fila[2])->toBe('09/04/2026')
        ->and($fila[3])->toBe('23/04/2026')
        ->and($fila[4])->toBe('ARS')
        ->and($fila[5])->toBe(2154.0)
        ->and($fila[6])->toBeNull()
        ->and($fila[7])->toBe('CABA')
        ->and($fila[8])->toBe($sede->nombre)
        ->and($fila[9])->toBe(OrdenCompra::TRASLADOS_BAESA['transportista']);
});

test('la_moneda_de_traslado_cae_a_usd_si_la_oc_no_la_tiene_cargada', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => '2026-04-09', 'moneda' => null,
    ]);

    $export = new TrasladosExport(usuarioDeExportTraslados($area));
    $export->collection();
    $fila = $export->map($oc->fresh('ordenCompraSedes'));

    expect($fila[4])->toBe('USD');
});

test('el_archivo_de_traslados_lleva_el_titulo_el_total_del_periodo_y_las_columnas_pedidas', function () {
    $area = Area::factory()->create();
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => '2026-04-09', 'importe' => 1000]);
    OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => '2026-04-20', 'importe' => 250]);
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'baesa', 'fecha_retiro' => '2026-04-21', 'importe' => null]);

    $contenido = Excel::raw(new TrasladosExport(usuarioDeExportTraslados($area)), \Maatwebsite\Excel\Excel::XLSX);
    $archivo = tempnam(sys_get_temp_dir(), 'tras').'.xlsx';
    file_put_contents($archivo, $contenido);
    $hoja = \PhpOffice\PhpSpreadsheet\IOFactory::load($archivo)->getActiveSheet();
    unlink($archivo);

    expect($hoja->getCell('A2')->getValue())->toStartWith('TRASLADOS - ')
        ->and($hoja->getCell('A4')->getValue())->toBe('OC')
        ->and($hoja->getCell('F4')->getValue())->toBe('Valor Carga')
        ->and($hoja->getCell('G4')->getValue())->toBe('Valor en Dólares')
        ->and($hoja->getCell('D8')->getValue())->toBe('Total del período')
        ->and($hoja->getCell('E8')->getValue())->toBe('USD')
        ->and($hoja->getCell('F8')->getValue())->toBe(1250.0);
});
