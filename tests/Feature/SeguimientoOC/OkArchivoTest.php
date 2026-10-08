<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas;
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

test('subir el pdf de un ok lo guarda reemplaza al anterior y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConOkArchivo($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('editar')
        ->set('pdfs.rrhh', pdfDeOk('ZZQ-rrhh-v1.pdf'))
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('ZZQ-rrhh-v1.pdf')
        ->call('editar')
        ->set('pdfs.rrhh', pdfDeOk('ZZQ-rrhh-v2.pdf'))
        ->call('guardar')
        ->assertSee('ZZQ-rrhh-v2.pdf')
        ->assertDontSee('ZZQ-rrhh-v1.pdf');

    $oc = $oc->fresh();

    expect($oc->getMedia('ok_rrhh'))->toHaveCount(1)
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
        ->call('editar')
        ->set('pdfs.seh', pdfDeOk('ZZQ-seh.pdf'))
        ->set('pdfs.tesoreria', pdfDeOk('ZZQ-tes.pdf'))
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
    $oc->reemplazarOkArchivo('ma', pdfDeOk('ZZQ-ma-a-quitar.pdf'));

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
        ->call('editar')
        ->set('pdfs.rrhh', UploadedFile::fake()->create('planilla.xlsx', 50))
        ->call('guardar')
        ->assertHasErrors(['pdfs.rrhh' => 'mimes'])
        ->set('pdfs.rrhh', pdfDeOk('enorme.pdf', 10241))
        ->call('guardar')
        ->assertHasErrors(['pdfs.rrhh' => 'max']);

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
    $oc->reemplazarOkArchivo('legales', pdfDeOk('ZZQ-intocable.pdf'));

    $this->actingAs(usuarioConOkArchivo($area, puedeEditar: false));

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])
        ->assertSee('ZZQ-intocable.pdf')
        ->assertDontSeeHtml('wire:model="pdfs.legales"')
        ->set('pdfs.rrhh', pdfDeOk('ZZQ-colado.pdf'))
        ->call('guardar')
        ->assertForbidden();

    Livewire::test(OkAreas::class, ['oc' => $oc->fresh()])->call('quitarPdf', 'legales')->assertForbidden();

    expect($oc->fresh()->okArchivo('legales')->file_name)->toBe('ZZQ-intocable.pdf')
        ->and($oc->fresh()->okArchivo('rrhh'))->toBeNull();
});

test('el pdf de un ok se ve solo si la oc es del area del usuario', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->reemplazarOkArchivo('seh', pdfDeOk('ZZQ-ok-visible.pdf'));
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
    $oc->reemplazarOkArchivo('rrhh', pdfDeOk('ZZQ-ok-huerfano.pdf'));

    $oc->delete();

    expect(Media::where('model_type', OrdenCompra::class)->where('model_id', $oc->id)->count())->toBe(0);
});

test('el detalle muestra el link al pdf de cada ok', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);
    $oc->reemplazarOkArchivo('tesoreria', pdfDeOk('ZZQ-ok-en-detalle.pdf'));

    $this->actingAs(usuarioConOkArchivo($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('ZZQ-ok-en-detalle.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.ok-archivo', [$oc->id, 'tesoreria']));
});
