<?php

use App\Jobs\Emails\EnviarCorreoAutomatizado;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\OkAreas;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Permission;
use App\Models\Usuarios\Role;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/** Usuario del área con acceso al módulo y, si $puedeEditar, con el permiso de editar OC. */
function usuarioQueSolicita(Area $area, bool $puedeEditar = true): User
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

test('solicitar un ok encola el mail y queda en el historial', function () {
    Queue::fake();
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'numero_oc' => 'ZZQ-SOLICITUD', 'fecha_ok_tesoreria' => null, 'requiere_ok_tesoreria' => true]);

    $this->actingAs(usuarioQueSolicita($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('abrirSolicitud', 'tesoreria')
        ->assertSet('solicitudAbierta', true)
        ->set('solicitudEmail', 'tesoreria@baesa.test')
        ->call('enviarSolicitud')
        ->assertHasNoErrors()
        ->assertSet('solicitudAbierta', false)
        ->assertDispatched('oc-actualizada');

    Queue::assertPushed(EnviarCorreoAutomatizado::class, 1);
    Queue::assertPushed(EnviarCorreoAutomatizado::class, function ($job) {
        $d = $job->getJobDescription();

        return $d['destinatario'] === 'tesoreria@baesa.test'
            && $d['tipo'] === 'seguimientooc_solicitud_ok'
            && str_contains($d['descripcion'], 'ZZQ-SOLICITUD');
    });

    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'ok_tesoreria_solicitud')->first()->despues)
        ->toBe('tesoreria@baesa.test');
});

test('el mail de la solicitud lleva la oc, el area y quien la pidio', function () {
    $mail = new App\Mail\SeguimientoOC\SolicitudOk('ZZQ-1', 'Proveedor SA', 'Legales', 'Ana Pérez', '01/10/2026', 'http://x.test/oc/1');

    $mail->assertHasSubject('Se solicita el OK de Legales para la OC ZZQ-1');
    $mail->assertSeeInHtml('Proveedor SA');
    $mail->assertSeeInHtml('Ana Pérez');
    $mail->assertSeeInHtml('http://x.test/oc/1');
});

test('la solicitud pide un mail valido y no manda nada si no lo es', function () {
    Queue::fake();
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id]);

    $this->actingAs(usuarioQueSolicita($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->call('abrirSolicitud', 'rrhh')
        ->call('enviarSolicitud')
        ->assertHasErrors(['solicitudEmail' => 'required'])
        ->set('solicitudEmail', 'no-es-un-mail')
        ->call('enviarSolicitud')
        ->assertHasErrors(['solicitudEmail' => 'email']);

    Queue::assertNothingPushed();
    expect(OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'like', '%solicitud')->count())->toBe(0);
});

test('sin permiso de editar no se puede solicitar un ok ni se ve el boton', function () {
    Queue::fake();
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create(['area_id' => $area->id, 'fecha_ok_ma' => null, 'requiere_ok_ma' => true]);

    $this->actingAs(usuarioQueSolicita($area, puedeEditar: false));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertDontSee('Solicitar OK')
        ->call('abrirSolicitud', 'ma')
        ->assertForbidden();

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->set('solicitudArea', 'ma')
        ->set('solicitudEmail', 'colado@baesa.test')
        ->call('enviarSolicitud')
        ->assertForbidden();

    Queue::assertNothingPushed();
});

test('el boton de solicitar solo aparece en los ok pendientes y no acepta un area inexistente', function () {
    $area = Area::factory()->create();
    $oc = OrdenCompra::factory()->servicio()->create([
        'area_id' => $area->id,
        'fecha_ok_rrhh' => now(), 'requiere_ok_rrhh' => true,
        'fecha_ok_seh' => null, 'requiere_ok_seh' => false,
        'fecha_ok_ma' => null, 'requiere_ok_ma' => true,
        'fecha_ok_tesoreria' => now(), 'fecha_ok_legales' => now(),
    ]);

    $this->actingAs(usuarioQueSolicita($area));

    Livewire::test(OkAreas::class, ['oc' => $oc])
        ->assertSeeHtml("abrirSolicitud('ma')")
        ->assertDontSeeHtml("abrirSolicitud('rrhh')")
        ->assertDontSeeHtml("abrirSolicitud('seh')")
        ->call('abrirSolicitud', 'cualquiera')
        ->assertStatus(422);
});
