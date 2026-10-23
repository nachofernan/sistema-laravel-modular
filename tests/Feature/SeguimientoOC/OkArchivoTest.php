<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaAdjudicacion;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\PolizaReparo;
use App\Models\Media;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/** Usuario del área con acceso al módulo y, si $puedeEditar, con el permiso de editar OC. */
function usuarioConOkArchivo(Area $area, bool $puedeEditar = true): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));

    $user = User::factory()->create(['area_id' => $area->id]);
    $user->assignRole($acceso);

    if ($puedeEditar) {
        $administrar = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Editar', 'guard_name' => 'web']));
        $user->assignRole($administrar);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

/** Un PDF mínimo pero real (con la cabecera %PDF): Spatie mira el contenido, no la extensión. */
function pdfDeOk(string $nombre, int $kb = 1): UploadedFile
{
    $contenido = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    return UploadedFile::fake()->createWithContent($nombre, str_pad($contenido, $kb * 1024, "\n"));
}

beforeEach(fn () => Storage::fake('seguimientooc'));

// Igual que en ArchivoTest: la tabla `media` no se revierte sola, se borran a mano las filas de estos tests.
afterEach(fn () => Media::where('model_type', OrdenCompra::class)->where('file_name', 'like', 'ZZQ-%')->delete());

test('subir el pdf de un ok guarda una version nueva conserva la anterior y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'rrhh')
        ->set('pdf', pdfDeOk('ZZQ-rrhh-v1.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        // Los PDF se ven dentro del modal.
        ->call('editarArea', 'rrhh')
        ->assertSee('ZZQ-rrhh-v1.pdf')
        ->set('pdf', pdfDeOk('ZZQ-rrhh-v2.pdf'))
        ->call('guardar')
        ->call('editarArea', 'rrhh')
        ->assertSee('ZZQ-rrhh-v2.pdf')
        ->assertSee('Versiones anteriores')
        ->assertSee('ZZQ-rrhh-v1.pdf');

    $oc = $oc->fresh();

    expect($oc->getMedia('ok_rrhh'))->toHaveCount(2)
        ->and($oc->okArchivo('rrhh')->file_name)->toBe('ZZQ-rrhh-v2.pdf')
        ->and($oc->okArchivo('legales'))->toBeNull()
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'ok_rrhh_archivo')->orderBy('id')->get()
            ->map(fn ($c) => [$c->antes, $c->despues])->all())
        ->toBe([[null, 'ZZQ-rrhh-v1.pdf'], ['ZZQ-rrhh-v1.pdf', 'ZZQ-rrhh-v2.pdf']]);
});

test('cada area guarda su propio pdf sin pisar el de las otras', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'seh')
        ->set('pdf', pdfDeOk('ZZQ-seh.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        // El PDF elegido en un modal no queda pegado para el siguiente.
        ->call('editarArea', 'tesoreria')
        ->assertSet('pdf', null)
        ->set('pdf', pdfDeOk('ZZQ-tes.pdf'))
        ->call('guardar')
        ->assertHasNoErrors();

    $oc = $oc->fresh();

    expect($oc->okArchivo('seh')->file_name)->toBe('ZZQ-seh.pdf')
        ->and($oc->okArchivo('tesoreria')->file_name)->toBe('ZZQ-tes.pdf')
        ->and($oc->okArchivo('ma'))->toBeNull();
});

test('quitar el pdf de un ok lo borra y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('ok_ma', pdfDeOk('ZZQ-ma-a-quitar.pdf'));

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])
        ->call('quitarPdf', 'ma')
        ->assertDispatched('oc-actualizada');

    expect($oc->fresh()->okArchivo('ma'))->toBeNull()
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'ok_ma_archivo')->orderByDesc('id')->first()->only(['antes', 'despues']))
        ->toBe(['antes' => 'ZZQ-ma-a-quitar.pdf', 'despues' => null]);
});

test('el pdf de un ok solo acepta pdf de hasta 10 mb', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'rrhh')
        ->set('pdf', UploadedFile::fake()->create('planilla.xlsx', 50))
        ->call('guardar')
        ->assertHasErrors(['pdf' => 'mimes'])
        ->set('pdf', pdfDeOk('enorme.pdf', 10241))
        ->call('guardar')
        ->assertHasErrors(['pdf' => 'max']);

    expect($oc->fresh()->okArchivo('rrhh'))->toBeNull();
});

test('un area inexistente no se puede quitar', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])->call('quitarPdf', 'cualquiera')->assertStatus(422);
});

test('sin permiso de editar no se puede subir ni quitar el pdf de un ok pero si verlo', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('ok_legales', pdfDeOk('ZZQ-intocable.pdf'));

    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false));

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])
        ->call('editarArea', 'legales')
        ->assertSee('ZZQ-intocable.pdf')
        ->assertDontSeeHtml('wire:model="pdf"')
        ->set('enEdicion', 'rrhh')
        ->set('pdf', pdfDeOk('ZZQ-colado.pdf'))
        ->call('guardar')
        ->assertForbidden();

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])->call('quitarPdf', 'legales')->assertForbidden();

    expect($oc->fresh()->okArchivo('legales')->file_name)->toBe('ZZQ-intocable.pdf')
        ->and($oc->fresh()->okArchivo('rrhh'))->toBeNull();
});

test('el pdf de un ok se ve solo si la oc es del area del usuario', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('ok_seh', pdfDeOk('ZZQ-ok-visible.pdf'));
    $ruta = route('seguimientooc.ordenes-compra.ok-archivo', [$oc->id, 'seh']);

    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false))
        ->get($ruta)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // De otra área: 404. Sin acceso al módulo: 403.
    $this->actingAs(usuarioConOkArchivo(Area::factory()->create()))->get($ruta)->assertNotFound();
    $this->actingAs(User::factory()->create(['area_id' => $area->id]))->get($ruta)->assertForbidden();

    // Un área sin PDF da 404, y un área que no existe ni entra a la ruta.
    $this->actingAs(usuarioConOkArchivo($area));
    $this->get(route('seguimientooc.ordenes-compra.ok-archivo', [$oc->id, 'rrhh']))->assertNotFound();
    $this->get('/seguimientooc/ordenes-compra/'.$oc->id.'/ok/cualquiera')->assertNotFound();
});

test('borrar una oc borra los pdf de sus ok', function () {
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => Area::factory()->create()->id]);
    $oc->subirVersion('ok_rrhh', pdfDeOk('ZZQ-ok-huerfano.pdf'));

    $oc->delete();

    expect(Media::where('model_type', OrdenCompra::class)->where('model_id', $oc->id)->count())->toBe(0);
});

test('el pdf de cada ok se ve en su modal y no en la caja', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('ok_tesoreria', pdfDeOk('ZZQ-ok-en-detalle.pdf'));
    $this->actingAs(usuarioConOkArchivo($area));

    // Con el modal cerrado, la tarjeta no lista archivos (el historial de la OC sí los nombra, por eso se mira solo el componente).
    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertDontSee('ZZQ-ok-en-detalle.pdf')
        ->call('editarArea', 'tesoreria')
        ->assertSee('Documentación')
        ->assertSee('ZZQ-ok-en-detalle.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->okArchivo('tesoreria')->id]));
});

// --- Legales: un PDF por cada uno de sus tres pasos ---

test('el modal de legales guarda un pdf distinto para cada uno de sus tres pasos', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'requiere_ok_legales' => true]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarArea', 'legales')
        ->set('fecha_proveedor_produccion', '2026-09-05')
        ->set('pdf_proveedor_produccion', pdfDeOk('ZZQ-legales-paso1.pdf'))
        ->set('fecha_produccion_legales', '2026-09-06')
        ->set('pdf_produccion_legales', pdfDeOk('ZZQ-legales-paso2.pdf'))
        ->set('fecha', '2026-09-16')
        ->set('pdf', pdfDeOk('ZZQ-legales-paso3.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        ->call('editarArea', 'legales')
        ->assertSee('ZZQ-legales-paso1.pdf')
        ->assertSee('ZZQ-legales-paso2.pdf')
        ->assertSee('ZZQ-legales-paso3.pdf');

    $oc = $oc->fresh();

    expect($oc->adjunto('legales_proveedor_produccion')->file_name)->toBe('ZZQ-legales-paso1.pdf')
        ->and($oc->adjunto('legales_produccion_legales')->file_name)->toBe('ZZQ-legales-paso2.pdf')
        ->and($oc->okArchivo('legales')->file_name)->toBe('ZZQ-legales-paso3.pdf');
});

test('cada pdf de legales se quita por separado y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('legales_proveedor_produccion', pdfDeOk('ZZQ-legales-a-quitar.pdf'));
    $oc->subirVersion('legales_produccion_legales', pdfDeOk('ZZQ-legales-a-conservar.pdf'));

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])
        ->call('quitarPdf', 'legales_proveedor_produccion')
        ->assertDispatched('oc-actualizada');

    $oc = $oc->fresh();

    expect($oc->adjunto('legales_proveedor_produccion'))->toBeNull()
        ->and($oc->adjunto('legales_produccion_legales')->file_name)->toBe('ZZQ-legales-a-conservar.pdf')
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'legales_proveedor_produccion_archivo')->orderByDesc('id')->first()->only(['antes', 'despues']))
        ->toBe(['antes' => 'ZZQ-legales-a-quitar.pdf', 'despues' => null]);
});

test('el modal de legales muestra el link al pdf de cada paso y el recorrido no', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'requiere_ok_legales' => true]);
    $oc->subirVersion('legales_proveedor_produccion', pdfDeOk('ZZQ-recorrido-paso1.pdf'));

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertSee('Recorrido de Legales')
        ->assertDontSee('ZZQ-recorrido-paso1.pdf')
        ->call('editarArea', 'legales')
        ->assertSee('ZZQ-recorrido-paso1.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->adjunto('legales_proveedor_produccion')->id]));
});

// --- Otros adjuntos: pedido de documentación y correo de devolución de la póliza de reparo ---

test('el modal del pedido de documentacion guarda la fecha y el pdf', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_pedido_documentacion' => null]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editarPedido')
        ->set('fecha', '2026-08-10')
        ->set('pdf', pdfDeOk('ZZQ-pedido.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        ->call('editarPedido')
        ->assertSee('ZZQ-pedido.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->fresh()->adjunto('pedido_documentacion')->id]))
        ->call('quitarPdf', 'pedido')
        ->assertDontSee('ZZQ-pedido.pdf');

    $oc = $oc->fresh();

    expect($oc->fecha_pedido_documentacion->format('Y-m-d'))->toBe('2026-08-10')
        ->and($oc->adjunto('pedido_documentacion'))->toBeNull()
        ->and($oc->okArchivo('rrhh'))->toBeNull();
});

test('los adjuntos de pedido y de devolucion se guardan y quedan en el historial', function () {
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => Area::factory()->create()->id]);

    $oc->subirVersion('pedido_documentacion', pdfDeOk('ZZQ-pedido-v1.pdf'));
    $oc->subirVersion('pedido_documentacion', pdfDeOk('ZZQ-pedido-v2.pdf'));
    $oc->subirVersion('poliza_reparo_devolucion', pdfDeOk('ZZQ-devolucion.pdf'));
    $oc->quitarVersionActual('poliza_reparo_devolucion');

    $oc = $oc->fresh();
    $cambios = fn (string $columna) => OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', $columna)->orderBy('id')->get()
        ->map(fn ($c) => [$c->antes, $c->despues])->all();

    expect($oc->getMedia('pedido_documentacion'))->toHaveCount(2)
        ->and($oc->adjunto('pedido_documentacion')->file_name)->toBe('ZZQ-pedido-v2.pdf')
        ->and($oc->adjunto('poliza_reparo_devolucion'))->toBeNull()
        ->and($cambios('pedido_documentacion_archivo'))->toBe([[null, 'ZZQ-pedido-v1.pdf'], ['ZZQ-pedido-v1.pdf', 'ZZQ-pedido-v2.pdf']])
        ->and($cambios('poliza_reparo_devolucion_archivo'))->toBe([[null, 'ZZQ-devolucion.pdf'], ['ZZQ-devolucion.pdf', null]]);
});

test('los adjuntos se ven solo si la oc es del area del usuario', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->subirVersion('pedido_documentacion', pdfDeOk('ZZQ-pedido-visible.pdf'));
    $ruta = route('seguimientooc.ordenes-compra.adjunto', [$oc->id, 'pedido_documentacion']);

    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false))
        ->get($ruta)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // De otra área: 404. Sin acceso al módulo: 403.
    $this->actingAs(usuarioConOkArchivo(Area::factory()->create()))->get($ruta)->assertNotFound();
    $this->actingAs(User::factory()->create(['area_id' => $area->id]))->get($ruta)->assertForbidden();

    // Un adjunto que no se cargó da 404, y por esta ruta no se llega a otras colecciones (el PDF de la OC, los de los OK).
    $this->actingAs(usuarioConOkArchivo($area));
    $this->get(route('seguimientooc.ordenes-compra.adjunto', [$oc->id, 'poliza_reparo_devolucion']))->assertNotFound();
    $this->get('/seguimientooc/ordenes-compra/'.$oc->id.'/adjunto/archivo')->assertNotFound();
    $this->get('/seguimientooc/ordenes-compra/'.$oc->id.'/adjunto/ok_rrhh')->assertNotFound();
});

test('el correo de devolucion de la poliza de reparo se sube y se quita desde el modal', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'poliza_reparo' => true, 'poliza_reparo_devolucion_ok_proveedor' => null]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(PolizaReparo::class, ['oc' => $oc])
        ->call('editar')
        ->set('poliza_reparo_devolucion_ok_proveedor', '2026-10-01')
        ->set('pdf', pdfDeOk('ZZQ-devolucion.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('ZZQ-devolucion.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->fresh()->adjunto('poliza_reparo_devolucion')->id]));

    expect($oc->fresh()->adjunto('poliza_reparo_devolucion')->file_name)->toBe('ZZQ-devolucion.pdf')
        ->and($oc->fresh()->poliza_reparo_devolucion_ok_proveedor->format('Y-m-d'))->toBe('2026-10-01');

    // Solo PDF.
    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->call('editar')
        ->set('pdf', UploadedFile::fake()->create('correo.msg', 50))
        ->call('guardar')
        ->assertHasErrors(['pdf' => 'mimes']);

    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->call('quitarPdf')
        ->assertDispatched('oc-actualizada')
        ->assertDontSee('ZZQ-devolucion.pdf');

    expect($oc->fresh()->adjunto('poliza_reparo_devolucion'))->toBeNull();
});

test('el correo de devolucion de la poliza de adjudicacion se sube y se quita desde el modal', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'poliza_adjudicacion' => true, 'poliza_adjudicacion_devolucion_ok_proveedor' => null]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc])
        ->call('editar')
        ->set('poliza_adjudicacion_devolucion_ok_proveedor', '2026-10-01')
        ->set('pdf', pdfDeOk('ZZQ-devolucion-adjudicacion.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('ZZQ-devolucion-adjudicacion.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->fresh()->adjunto('poliza_adjudicacion_devolucion')->id]));

    expect($oc->fresh()->adjunto('poliza_adjudicacion_devolucion')->file_name)->toBe('ZZQ-devolucion-adjudicacion.pdf')
        ->and($oc->fresh()->poliza_adjudicacion_devolucion_ok_proveedor->format('Y-m-d'))->toBe('2026-10-01');

    // Solo PDF.
    Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc->fresh()])
        ->call('editar')
        ->set('pdf', UploadedFile::fake()->create('correo.msg', 50))
        ->call('guardar')
        ->assertHasErrors(['pdf' => 'mimes']);

    Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc->fresh()])
        ->call('quitarPdf')
        ->assertDispatched('oc-actualizada')
        ->assertDontSee('ZZQ-devolucion-adjudicacion.pdf');

    expect($oc->fresh()->adjunto('poliza_adjudicacion_devolucion'))->toBeNull();

    // Sin permiso de editar, no se quita.
    $oc->subirVersion('poliza_adjudicacion_devolucion', pdfDeOk('ZZQ-adjudicacion-intocable.pdf'));
    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false));
    Livewire::test(PolizaAdjudicacion::class, ['oc' => $oc->fresh()])->call('quitarPdf')->assertForbidden();
    expect($oc->fresh()->adjunto('poliza_adjudicacion_devolucion')->file_name)->toBe('ZZQ-adjudicacion-intocable.pdf');
});

test('sin permiso de editar no se puede subir ni quitar el correo de devolucion', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'poliza_reparo' => true]);
    $oc->subirVersion('poliza_reparo_devolucion', pdfDeOk('ZZQ-devolucion-intocable.pdf'));

    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false));

    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])
        ->assertSee('ZZQ-devolucion-intocable.pdf')
        ->assertDontSeeHtml('wire:model="pdf"')
        ->set('pdf', pdfDeOk('ZZQ-colado.pdf'))
        ->call('guardar')
        ->assertForbidden();

    Livewire::test(PolizaReparo::class, ['oc' => $oc->fresh()])->call('quitarPdf')->assertForbidden();

    expect($oc->fresh()->adjunto('poliza_reparo_devolucion')->file_name)->toBe('ZZQ-devolucion-intocable.pdf');
});
