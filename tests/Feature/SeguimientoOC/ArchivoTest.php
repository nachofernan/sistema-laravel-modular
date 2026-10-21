<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Archivo;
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

/**
 * Usuario del área con acceso al módulo y, si $puedeEditar, con el permiso de editar OC.
 * Los roles y permisos ya existen en la base de dev; firstOrCreate los reutiliza.
 */
function usuarioConArchivo(?Area $area, bool $puedeEditar = true): User
{
    $acceso = Role::firstOrCreate(['name' => 'SeguimientoOC/Acceso', 'guard_name' => 'web']);
    $acceso->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Ver', 'guard_name' => 'web']));

    $user = User::factory()->create(['area_id' => $area?->id]);
    $user->assignRole($acceso);

    if ($puedeEditar) {
        $administrar = Role::firstOrCreate(['name' => 'SeguimientoOC/OC/Administrar', 'guard_name' => 'web']);
        $administrar->givePermissionTo(Permission::firstOrCreate(['name' => 'SeguimientoOC/OC/Editar', 'guard_name' => 'web']));
        $user->assignRole($administrar);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

/**
 * Un PDF mínimo pero real (con la cabecera %PDF), rellenado hasta pesar $kb: Spatie mira el contenido, no la extensión.
 */
function pdfFalso(string $nombre = 'oc.pdf', int $kb = 1): UploadedFile
{
    $contenido = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    return UploadedFile::fake()->createWithContent($nombre, str_pad($contenido, $kb * 1024, "\n"));
}

beforeEach(fn () => Storage::fake('seguimientooc'));

// Media::getConnectionName() purga la conexión `mysql` en cada uso, y con ella la transacción del test: las filas de la tabla
// `media` no se revierten solas. Se borran a mano (solo las de estos tests, que llevan el prefijo ZZQ- en el nombre).
afterEach(fn () => Media::where('model_type', OrdenCompra::class)->where('file_name', 'like', 'ZZQ-%')->delete());

test('el disco del modulo existe y guarda dentro de su propia carpeta', function () {
    expect(config('filesystems.disks.seguimientooc.driver'))->toBe('local')
        ->and(str_replace('\\', '/', config('filesystems.disks.seguimientooc.root')))->toEndWith('storage/app/public/seguimientooc');
});

test('subir una segunda version conserva la anterior y la actual es la ultima', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $user = usuarioConArchivo($area);

    $this->actingAs($user);

    Livewire::test(Archivo::class, ['oc' => $oc])
        ->assertSee('Todavía no hay un PDF cargado.')
        ->set('pdf', pdfFalso('ZZQ-oc-v1.pdf'))
        ->call('subir')
        ->assertHasNoErrors()
        ->assertDispatched('oc-actualizada')
        ->assertSee('ZZQ-oc-v1.pdf')
        ->assertDontSee('Versiones anteriores')
        ->set('pdf', pdfFalso('ZZQ-oc-v2.pdf'))
        ->call('subir')
        ->assertSee('ZZQ-oc-v2.pdf')
        ->assertSee('Versiones anteriores')
        ->assertSee('ZZQ-oc-v1.pdf');

    $oc = $oc->fresh();

    expect($oc->getMedia('archivo'))->toHaveCount(2)
        ->and($oc->archivo()->file_name)->toBe('ZZQ-oc-v2.pdf')
        ->and($oc->versionesAnteriores('archivo')->pluck('file_name')->all())->toBe(['ZZQ-oc-v1.pdf'])
        ->and($oc->quienSubio($oc->archivo()))->toBe($user->realname ?: $user->name)
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'archivo')->orderBy('id')->get()
            ->map(fn ($c) => [$c->antes, $c->despues])->all())
        ->toBe([[null, 'ZZQ-oc-v1.pdf'], ['ZZQ-oc-v1.pdf', 'ZZQ-oc-v2.pdf']]);
});

test('quitar la version actual deja como actual la anterior y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->subirVersion('archivo', pdfFalso('ZZQ-v1.pdf'));
    $oc->subirVersion('archivo', pdfFalso('ZZQ-v2-mal-subido.pdf'));

    $this->actingAs(usuarioConArchivo($area));

    $componente = Livewire::test(Archivo::class, ['oc' => $oc->fresh()])
        ->assertSee('ZZQ-v2-mal-subido.pdf')
        ->call('quitar')
        ->assertDontSee('ZZQ-v2-mal-subido.pdf')
        ->assertSee('ZZQ-v1.pdf');

    expect($oc->fresh()->archivo()->file_name)->toBe('ZZQ-v1.pdf');

    $componente->call('quitar')->assertSee('Todavía no hay un PDF cargado.');

    expect($oc->fresh()->archivo())->toBeNull()
        ->and(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'archivo')->orderBy('id')->get()
            ->map(fn ($c) => [$c->antes, $c->despues])->all())
        ->toBe([[null, 'ZZQ-v1.pdf'], ['ZZQ-v1.pdf', 'ZZQ-v2-mal-subido.pdf'], ['ZZQ-v2-mal-subido.pdf', 'ZZQ-v1.pdf'], ['ZZQ-v1.pdf', null]]);
});

test('una version se ve solo si es de esa oc y del area del usuario', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->subirVersion('ok_rrhh', pdfFalso('ZZQ-version-vieja.pdf'));
    $oc->subirVersion('ok_rrhh', pdfFalso('ZZQ-version-nueva.pdf'));
    $vieja = $oc->fresh()->versionesAnteriores('ok_rrhh')->first();
    $ruta = route('seguimientooc.ordenes-compra.version', [$oc->id, $vieja->id]);

    // Una versión anterior se puede ver, con solo lectura y de la misma área.
    $this->actingAs(usuarioConArchivo($area, puedeEditar: false))
        ->get($ruta)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // De otra área: 404. Sin acceso al módulo: 403.
    $this->actingAs(usuarioConArchivo(Area::factory()->create()))->get($ruta)->assertNotFound();
    $this->actingAs(User::factory()->create(['area_id' => $area->id]))->get($ruta)->assertForbidden();

    // Un archivo de otra OC (aunque el usuario también la vea) no sale por la ruta de esta: 404.
    $otra = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $otra->subirVersion('archivo', pdfFalso('ZZQ-de-otra-oc.pdf'));

    $this->actingAs(usuarioConArchivo($area))
        ->get(route('seguimientooc.ordenes-compra.version', [$oc->id, $otra->fresh()->archivo()->id]))
        ->assertNotFound();
});

test('solo se aceptan pdf de hasta 10 mb', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConArchivo($area));

    Livewire::test(Archivo::class, ['oc' => $oc])
        ->set('pdf', UploadedFile::fake()->create('planilla.xlsx', 50))
        ->call('subir')
        ->assertHasErrors(['pdf' => 'mimes'])
        ->set('pdf', pdfFalso('enorme.pdf', 10241))
        ->call('subir')
        ->assertHasErrors(['pdf' => 'max'])
        ->set('pdf', null)
        ->call('subir')
        ->assertHasErrors(['pdf' => 'required']);

    expect($oc->fresh()->archivo())->toBeNull();
});

test('un usuario sin permiso de editar no puede subir ni quitar el pdf pero si lo ve', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->subirVersion('archivo', pdfFalso('ZZQ-intocable.pdf'));

    $this->actingAs(usuarioConArchivo($area, puedeEditar: false));

    Livewire::test(Archivo::class, ['oc' => $oc->fresh()])
        ->assertSee('ZZQ-intocable.pdf')
        ->assertDontSeeHtml('wire:click="quitar"')
        ->assertDontSeeHtml('wire:model="pdf"')
        ->set('pdf', pdfFalso('ZZQ-colado.pdf'))
        ->call('subir')
        ->assertForbidden();

    Livewire::test(Archivo::class, ['oc' => $oc->fresh()])->call('quitar')->assertForbidden();

    expect($oc->fresh()->archivo()->file_name)->toBe('ZZQ-intocable.pdf');
});

test('el pdf se ve solo si la oc es del area del usuario', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->subirVersion('archivo', pdfFalso('ZZQ-visible.pdf'));
    $ruta = route('seguimientooc.ordenes-compra.archivo', $oc->id);

    // Un usuario de solo lectura de la misma área lo puede ver.
    $this->actingAs(usuarioConArchivo($area, puedeEditar: false))
        ->get($ruta)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Uno de otra área no: ni siquiera sabe que existe.
    $this->actingAs(usuarioConArchivo(Area::factory()->create()))->get($ruta)->assertNotFound();

    // Uno sin acceso al módulo tampoco.
    $sinAcceso = User::factory()->create(['area_id' => $area->id]);
    $this->actingAs($sinAcceso)->get($ruta)->assertForbidden();
});

test('una oc sin pdf da 404 al pedir el archivo', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioConArchivo($area))
        ->get(route('seguimientooc.ordenes-compra.archivo', $oc->id))
        ->assertNotFound();
});

test('borrar una oc borra su pdf', function () {
    $oc = OrdenCompra::factory()->create(['area_id' => Area::factory()->create()->id]);
    $oc->subirVersion('archivo', pdfFalso('ZZQ-huerfano.pdf'));

    $oc->delete();

    expect(Media::where('model_type', OrdenCompra::class)->where('model_id', $oc->id)->count())->toBe(0);
});

test('el detalle muestra la tarjeta del archivo con el link al pdf', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->create(['area_id' => $area->id]);
    $oc->subirVersion('archivo', pdfFalso('ZZQ-en-detalle.pdf'));

    $this->actingAs(usuarioConArchivo($area))
        ->get(route('seguimientooc.ordenes-compra.show', $oc->id))
        ->assertOk()
        ->assertSee('Archivo de la OC')
        ->assertSee('ZZQ-en-detalle.pdf')
        ->assertSee(route('seguimientooc.ordenes-compra.version', [$oc->id, $oc->archivo()->id]));
});
