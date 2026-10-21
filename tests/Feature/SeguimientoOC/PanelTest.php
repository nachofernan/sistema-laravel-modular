<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use App\Models\Usuarios\Sede;
use App\Services\SidebarService;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/** Usuario de solo lectura del área, con acceso al módulo. */
function usuarioDelPanel(Area $area): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create(['area_id' => $area->id]);
    $user->assignRole($acceso);

    return $user;
}

/** Una OC de servicios activa, con los cinco OK necesarios y pendientes, que empieza dentro de $dias días. */
function servicioQueEmpiezaEn(Area $area, int $dias, string $numero, array $extra = []): OrdenCompra
{
    return OrdenCompra::factory()->servicio()->create(array_merge([
        'area_id' => $area->id,
        'numero_oc' => $numero,
        'tipo' => 'servicio',
        'estado' => 'activa',
        'fecha_inicio_obra' => now()->addDays($dias),
        'fecha_fin_real_obra' => null,
        'fecha_ok_rrhh' => null, 'requiere_ok_rrhh' => true,
        'fecha_ok_seh' => null, 'requiere_ok_seh' => true,
        'fecha_ok_ma' => null, 'requiere_ok_ma' => true,
        'fecha_ok_tesoreria' => null, 'requiere_ok_tesoreria' => true,
        'fecha_ok_legales' => null, 'requiere_ok_legales' => true,
    ], $extra));
}

test('cada listado muestra solo las oc de su tipo', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SERVICIO');
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-MATERIAL', 'estado' => 'activa']);

    $this->actingAs(usuarioDelPanel($area));

    $this->get(route('seguimientooc.servicios.index'))
        ->assertOk()
        ->assertSee('ZZQ-SERVICIO')
        ->assertDontSee('ZZQ-MATERIAL');

    $this->get(route('seguimientooc.materiales.index'))
        ->assertOk()
        ->assertSee('ZZQ-MATERIAL')
        ->assertDontSee('ZZQ-SERVICIO');

    // La raíz del módulo lleva a servicios.
    $this->get(route('seguimientooc'))->assertRedirect(route('seguimientooc.servicios.index'));
});

test('el panel cae en servicios si le llega un tipo inexistente y el tipo no se cambia desde el navegador', function () {
    $this->actingAs(usuarioDelPanel(Area::factory()->create()));

    Livewire::test(Search::class, ['tipo' => 'otra-cosa'])->assertSet('tipo', 'servicio');

    expect(fn () => Livewire::test(Search::class)->set('tipo', 'material'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('el sidebar muestra servicios y materiales y marca el del tipo de la oc que se esta viendo', function () {
    $area = Area::factory()->create();
    $material = OrdenCompra::factory()->material()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioDelPanel($area));

    $this->get(route('seguimientooc.materiales.index'))
        ->assertOk()
        ->assertSee(route('seguimientooc.servicios.index'))
        ->assertSee(route('seguimientooc.materiales.index'));

    $sidebar = app(SidebarService::class);
    [$servicios, $materiales] = config('sidebar.modules.seguimientooc.submenu');

    // En el detalle de un material queda marcado Materiales, y «Volver al Listado» vuelve a ese listado.
    $this->get(route('seguimientooc.ordenes-compra.show', $material->id))
        ->assertOk()
        ->assertSee('href="'.route('seguimientooc.materiales.index').'" class="px-3 py-1.5 text-sm rounded-md transition-colors bg-gray-500', false);

    expect($sidebar->isRouteActive($materiales['active_when']))->toBeTrue()
        ->and($sidebar->isRouteActive($servicios['active_when']))->toBeFalse();
});

test('en servicios las oc en rojo van primero y despues las amarillas', function () {
    $area = Area::factory()->create();
    // Se crean en el orden inverso al que deberían salir.
    servicioQueEmpiezaEn($area, 40, 'ZZQ-3-NORMAL');
    servicioQueEmpiezaEn($area, 10, 'ZZQ-2-AMARILLO');
    servicioQueEmpiezaEn($area, 2, 'ZZQ-1-ROJO');

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)->assertSeeInOrder(['ZZQ-1-ROJO', 'ZZQ-2-AMARILLO', 'ZZQ-3-NORMAL']);
});

test('el panel pinta en rojo los chips de los OK que faltan y en verde los que ya contestaron', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 2, 'ZZQ-FALTAN', [
        'fecha_ok_seh' => now()->subDays(5), 'fecha_ok_tesoreria' => now()->subDays(5), 'fecha_ok_legales' => now()->subDays(5),
    ]);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->assertSeeHtml('bg-red-100 text-red-800')        // los chips de lo que falta
        ->assertSeeHtml('bg-green-100 text-green-800')    // los que ya contestaron
        ->assertDontSee('Falta el OK de:')
        ->assertDontSeeHtml('bg-red-50');                 // la fila no se tiñe
});

test('en amarillo los chips pendientes se pintan distinto y una oc sin alerta los deja grises', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 12, 'ZZQ-AMARILLA');

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->assertSeeHtml('bg-yellow-100 text-yellow-800')
        ->assertDontSeeHtml('bg-red-100 text-red-800');

    OrdenCompra::where('numero_oc', 'ZZQ-AMARILLA')->update(['fecha_inicio_obra' => now()->addDays(60)]);

    Livewire::test(Search::class)
        ->assertSee('ZZQ-AMARILLA')
        ->assertDontSeeHtml('bg-yellow-100 text-yellow-800');
});

test('el resumen cuenta las oc en rojo y en amarillo del usuario', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 1, 'ZZQ-R1');
    servicioQueEmpiezaEn($area, 3, 'ZZQ-R2');
    servicioQueEmpiezaEn($area, 8, 'ZZQ-A1');
    servicioQueEmpiezaEn($area, 90, 'ZZQ-N1');
    // De otra área: no cuenta.
    servicioQueEmpiezaEn(Area::factory()->create(), 1, 'ZZQ-AJENA');

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->assertSee('2 en rojo')
        ->assertSee('1 en amarillo');
});

test('las archivadas no generan alerta ni resumen', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 1, 'ZZQ-ARCHIVADA', ['estado' => 'archivada']);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->set('estado', 'archivada')
        ->assertSee('ZZQ-ARCHIVADA')
        ->assertDontSee('en rojo')
        ->assertDontSeeHtml('bg-red-100 text-red-800');
});

test('la pestaña de materiales tiene sus propias columnas', function () {
    $area = Area::factory()->create();
    OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'numero_oc' => 'ZZQ-MAT', 'estado' => 'activa', 'fecha_entrega' => now()->addDays(40),
        'estado_seguimiento' => 'pendiente_retiro_proveedor', 'entrega_a_cargo_de' => 'baesa', 'traslado_baesa' => 'gestion_local',
        'anticipo_financiero' => true, 'anticipo_fecha_pago' => null,
        'fecha_retiro' => '2026-09-01', 'fecha_entrega_central' => '2026-09-04',
    ]);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class, ['tipo' => 'material'])
        ->assertSee('Logística')
        ->assertSee('Vence en 40 días')
        ->assertSee('Pendiente retiro proveedor')
        ->assertSee('BAESA')
        ->assertSee('Gestión local')
        ->assertSee('Anticipo pendiente de pago')
        ->assertSee('Retiro 01/09')
        ->assertSee('Central 04/09')
        ->assertSee('3 días')
        ->assertDontSee('Inicio de obra')
        ->assertDontSee('OK de las áreas');
});

test('en materiales las oc en rojo van primero y el resumen las cuenta', function () {
    $area = Area::factory()->create();
    $material = fn (string $numero, array $extra) => OrdenCompra::factory()->material()->create(array_merge(
        ['area_id' => $area->id, 'numero_oc' => $numero, 'estado' => 'activa', 'estado_seguimiento' => 'pendiente_entrega_del_proveedor'],
        $extra,
    ));

    // Se crean en el orden inverso al que deberían salir.
    $material('ZZQ-4-BAJA', ['fecha_entrega' => now()->addDay(), 'estado_seguimiento' => 'se_dio_de_baja']);
    $material('ZZQ-3-NORMAL', ['fecha_entrega' => now()->addDays(40)]);
    $material('ZZQ-2-AMARILLO', ['fecha_entrega' => now()->addDays(8)]);
    $material('ZZQ-1-ROJO', ['fecha_entrega' => now()->subDays(2), 'estado_seguimiento' => 'cumplida_total']);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class, ['tipo' => 'material'])
        ->assertSeeInOrder(['ZZQ-1-ROJO', 'ZZQ-2-AMARILLO', 'ZZQ-3-NORMAL'])
        ->assertSee('ZZQ-4-BAJA')
        ->assertSee('Venció hace 2 días')
        ->assertSee('1 en rojo')
        ->assertSee('1 en amarillo')
        ->assertSee('2 sin alerta');
});

// --- Filtros ----------------------------------------------------------------

test('el rango de fechas filtra por inicio de obra en servicios y por fecha de entrega en materiales', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 5, 'ZZQ-S-ANTES');
    servicioQueEmpiezaEn($area, 10, 'ZZQ-S-BORDE-DESDE');
    servicioQueEmpiezaEn($area, 20, 'ZZQ-S-BORDE-HASTA');
    servicioQueEmpiezaEn($area, 30, 'ZZQ-S-DESPUES');
    servicioQueEmpiezaEn($area, 15, 'ZZQ-S-SIN-FECHA', ['fecha_inicio_obra' => null]);

    $material = fn (string $numero, $entrega) => OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'numero_oc' => $numero, 'estado' => 'activa', 'fecha_entrega' => $entrega,
    ]);
    $material('ZZQ-M-ANTES', now()->addDays(5));
    $material('ZZQ-M-DENTRO', now()->addDays(15));
    $material('ZZQ-M-DESPUES', now()->addDays(30));
    $material('ZZQ-M-SIN-FECHA', null);

    $this->actingAs(usuarioDelPanel($area));

    $desde = now()->addDays(10)->toDateString();
    $hasta = now()->addDays(20)->toDateString();

    Livewire::test(Search::class)
        ->set('desde', $desde)
        ->set('hasta', $hasta)
        ->assertSee('ZZQ-S-BORDE-DESDE')
        ->assertSee('ZZQ-S-BORDE-HASTA')
        ->assertDontSee('ZZQ-S-ANTES')
        ->assertDontSee('ZZQ-S-DESPUES')
        ->assertDontSee('ZZQ-S-SIN-FECHA')
        ->assertSee('Limpiar filtros')
        ->call('limpiarFiltros')
        ->assertSet('desde', '')
        ->assertSee('ZZQ-S-ANTES')
        ->assertSee('ZZQ-S-SIN-FECHA')
        ->assertDontSee('Limpiar filtros');

    // Solo «desde» o solo «hasta» también sirven.
    Livewire::test(Search::class, ['tipo' => 'material'])
        ->set('desde', $desde)
        ->assertSee('ZZQ-M-DENTRO')
        ->assertSee('ZZQ-M-DESPUES')
        ->assertDontSee('ZZQ-M-ANTES')
        ->assertDontSee('ZZQ-M-SIN-FECHA')
        ->set('hasta', $hasta)
        ->assertSee('ZZQ-M-DENTRO')
        ->assertDontSee('ZZQ-M-DESPUES');
});

test('el filtro de sede muestra solo las oc de esa sede', function () {
    $area = Area::factory()->create();
    [$sedeA, $sedeB] = Sede::factory()->count(2)->create();

    servicioQueEmpiezaEn($area, 30, 'ZZQ-SEDE-A')->asignarSedes([$sedeA->id]);
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SEDE-B')->asignarSedes([$sedeB->id]);
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SEDE-AMBAS')->asignarSedes([$sedeA->id, $sedeB->id]);
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SIN-SEDE');

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->set('sede', (string) $sedeA->id)
        ->assertSee('ZZQ-SEDE-A')
        ->assertSee('ZZQ-SEDE-AMBAS')
        ->assertDontSee('ZZQ-SEDE-B')
        ->assertDontSee('ZZQ-SIN-SEDE');
});

test('el filtro de estado de seguimiento muestra solo los materiales en ese estado', function () {
    $area = Area::factory()->create();
    $material = fn (string $numero, ?string $estado) => OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'numero_oc' => $numero, 'estado' => 'activa', 'estado_seguimiento' => $estado,
    ]);
    $material('ZZQ-EN-CENTRAL', 'pendiente_entrega_central');
    $material('ZZQ-CUMPLIDA', 'cumplida_total');
    $material('ZZQ-SIN-ESTADO', null);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class, ['tipo' => 'material'])
        ->set('estadoSeguimiento', 'pendiente_entrega_central')
        ->assertSee('ZZQ-EN-CENTRAL')
        ->assertDontSee('ZZQ-CUMPLIDA')
        ->assertDontSee('ZZQ-SIN-ESTADO');
});

test('en materiales el lugar de retiro se muestra junto a la sede y en servicios no', function () {
    $area = Area::factory()->create();
    $sede = Sede::factory()->create();

    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'estado' => 'activa', 'lugar_retiro' => 'ZZQ-Retiro-Material'])
        ->asignarSedes([$sede->id]);
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SERVICIO', ['lugar_retiro' => 'ZZQ-Retiro-Servicio']);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class, ['tipo' => 'material'])->assertSeeInOrder(['ZZQ-Retiro-Material', '→', $sede->nombre]);
    Livewire::test(Search::class)->assertSee('ZZQ-SERVICIO')->assertDontSee('ZZQ-Retiro-Servicio');
});

test('los filtros ignoran valores invalidos que llegan por la url', function () {
    $area = Area::factory()->create();
    servicioQueEmpiezaEn($area, 30, 'ZZQ-SERVICIO');
    OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-MATERIAL', 'estado' => 'activa']);

    $this->actingAs(usuarioDelPanel($area));

    $basura = [
        'desde' => 'ayer', 'hasta' => '2026-13-45', 'sede' => '1 OR 1=1', 'estadoSeguimiento' => 'archivada',
        'ingreso' => 'cualquiera', 'reparo' => '1 OR 1=1', 'orden' => 'id; DROP TABLE',
    ];

    Livewire::withQueryParams($basura)->test(Search::class)->assertStatus(200)->assertSee('ZZQ-SERVICIO');
    Livewire::withQueryParams($basura)->test(Search::class, ['tipo' => 'material'])->assertStatus(200)->assertSee('ZZQ-MATERIAL');

    // El filtro de materiales no se aplica en servicios.
    Livewire::test(Search::class)->set('estadoSeguimiento', 'cumplida_total')->assertSee('ZZQ-SERVICIO');
});

// --- Servicios: límite de ingreso a planta y devolución de la póliza de reparo ---

/** Una OC de servicios con el límite de ingreso y la póliza de reparo indicados (null = sin esa fecha / sin póliza). */
function servicioConVencimientos(Area $area, string $numero, ?int $diasIngreso, ?int $diasReparo, array $extra = []): OrdenCompra
{
    return servicioQueEmpiezaEn($area, 30, $numero, array_merge([
        'fecha_limite_ingreso_planta' => $diasIngreso === null ? null : now()->addDays($diasIngreso),
        // La devolución vence un año después del fin real: para que venza en $diasReparo, el fin real fue hace un año.
        'poliza_reparo' => $diasReparo !== null,
        'fecha_fin_real_obra' => $diasReparo === null ? null : now()->addDays($diasReparo)->subYear(),
        'poliza_reparo_devolucion_ok_proveedor' => null,
    ], $extra));
}

test('los dias al limite de ingreso y a la devolucion de reparo se calculan desde hoy', function () {
    $hoy = now()->startOfDay();
    $oc = new OrdenCompra([
        'fecha_limite_ingreso_planta' => $hoy->copy()->addDays(5),
        'poliza_reparo' => true,
        'fecha_fin_real_obra' => $hoy->copy()->subYear()->subDays(3),
    ]);

    expect($oc->diasParaLimiteDeIngreso($hoy))->toBe(5)
        ->and($oc->diasParaLimiteDeIngreso($hoy->copy()->addDays(8)))->toBe(-3)
        ->and($oc->diasParaDevolucionReparo($hoy))->toBe(-3)
        ->and($oc->diasParaDevolucionReparo($hoy->copy()->subDays(10)))->toBe(7);

    // Sin fecha, sin póliza, sin fin real o con la devolución confirmada: no aplica.
    expect((new OrdenCompra)->diasParaLimiteDeIngreso($hoy))->toBeNull()
        ->and((new OrdenCompra(['poliza_reparo' => false, 'fecha_fin_real_obra' => $hoy]))->diasParaDevolucionReparo($hoy))->toBeNull()
        ->and((new OrdenCompra(['poliza_reparo' => true]))->diasParaDevolucionReparo($hoy))->toBeNull()
        ->and((new OrdenCompra(['poliza_reparo' => true, 'fecha_fin_real_obra' => $hoy, 'poliza_reparo_devolucion_ok_proveedor' => $hoy]))->diasParaDevolucionReparo($hoy))->toBeNull();
});

test('el panel ordena por limite de ingreso y por devolucion de reparo', function () {
    $area = Area::factory()->create();
    // Se crean desordenadas; las que no tienen la fecha van al final.
    servicioConVencimientos($area, 'ZZQ-A', 20, null);
    servicioConVencimientos($area, 'ZZQ-B', null, -40);
    servicioConVencimientos($area, 'ZZQ-C', -5, 100);
    servicioConVencimientos($area, 'ZZQ-D', 0, 2);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->set('orden', 'ingreso')
        ->assertSeeInOrder(['ZZQ-C', 'ZZQ-D', 'ZZQ-A', 'ZZQ-B'])
        ->assertSee('Venció hace 5 días')
        ->assertSee('Vence hoy')
        ->assertSee('Faltan 20 días')
        ->set('orden', 'reparo')
        ->assertSeeInOrder(['ZZQ-B', 'ZZQ-D', 'ZZQ-C', 'ZZQ-A'])
        ->assertSee('Venció hace 40 días')
        ->assertSee('Faltan 100 días');

    // Una devolución ya confirmada se muestra como devuelta y no cuenta para el orden ni para los filtros.
    servicioConVencimientos($area, 'ZZQ-E', null, -10, ['poliza_reparo_devolucion_ok_proveedor' => now()->subDays(2)]);

    Livewire::test(Search::class)
        ->set('orden', 'reparo')
        ->assertSee('Devuelta')
        ->assertSeeInOrder(['ZZQ-B', 'ZZQ-D', 'ZZQ-C']);
});

test('los filtros de ingreso y de reparo separan por vencer de vencidas', function () {
    $area = Area::factory()->create();
    $ocs = [
        servicioConVencimientos($area, 'ZZQ-INGRESO-VENCIDO', -1, null),
        servicioConVencimientos($area, 'ZZQ-INGRESO-HOY', 0, null),
        servicioConVencimientos($area, 'ZZQ-REPARO-VENCIDO', null, -1),
        servicioConVencimientos($area, 'ZZQ-REPARO-HOY', null, 0),
        servicioConVencimientos($area, 'ZZQ-REPARO-DEVUELTO', null, -30, ['poliza_reparo_devolucion_ok_proveedor' => now()]),
    ];

    $this->actingAs(usuarioDelPanel($area));

    $listado = fn (array $filtros) => collect(
        Livewire::withQueryParams($filtros)->test(Search::class)->viewData('ordenes')->items()
    )->pluck('numero_oc')->sort()->values()->all();

    expect($listado(['ingreso' => 'vencida']))->toBe(['ZZQ-INGRESO-VENCIDO'])
        ->and($listado(['ingreso' => 'por_vencer']))->toBe(['ZZQ-INGRESO-HOY'])
        ->and($listado(['reparo' => 'vencida']))->toBe(['ZZQ-REPARO-VENCIDO'])
        ->and($listado(['reparo' => 'por_vencer']))->toBe(['ZZQ-REPARO-HOY']);

    // La regla en SQL coincide con la de los métodos del modelo.
    foreach ($ocs as $oc) {
        $oc = $oc->fresh();
        $ingreso = $oc->diasParaLimiteDeIngreso();
        $reparo = $oc->diasParaDevolucionReparo();

        expect(in_array($oc->numero_oc, $listado(['ingreso' => 'vencida'])))->toBe($ingreso !== null && $ingreso < 0)
            ->and(in_array($oc->numero_oc, $listado(['ingreso' => 'por_vencer'])))->toBe($ingreso !== null && $ingreso >= 0)
            ->and(in_array($oc->numero_oc, $listado(['reparo' => 'vencida'])))->toBe($reparo !== null && $reparo < 0)
            ->and(in_array($oc->numero_oc, $listado(['reparo' => 'por_vencer'])))->toBe($reparo !== null && $reparo >= 0);
    }
});

test('el ingreso a planta se pinta en rojo desde 3 dias y la devolucion de reparo desde 15', function () {
    $area = Area::factory()->create();
    servicioConVencimientos($area, 'ZZQ-INGRESO-3', 3, null);
    servicioConVencimientos($area, 'ZZQ-INGRESO-4', 4, null);
    servicioConVencimientos($area, 'ZZQ-REPARO-15', null, 15);
    servicioConVencimientos($area, 'ZZQ-REPARO-16', null, 16);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class)
        ->assertSee('Obra / servicio')
        ->assertDontSee('Ingreso a planta</div>', false)
        ->assertSeeHtml('text-red-600">Faltan 3 días')
        ->assertSeeHtml('text-gray-900">Faltan 4 días')
        ->assertSeeHtml('text-red-600">Faltan 15 días')
        ->assertSeeHtml('text-gray-900">Faltan 16 días')
        // Ya no se muestra la cuenta de OK dados (2/5).
        ->assertDontSeeHtml('OK dados sobre los que se necesitan');
});
