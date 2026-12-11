<?php

use App\Jobs\Emails\EnviarCorreoAutomatizado;
use App\Livewire\Capacitaciones\Capacitacions\Show\Invitaciones;
use App\Models\Capacitaciones\Capacitacion;
use App\Models\Capacitaciones\Invitacion;
use App\Models\User;
use App\Models\Usuarios\Permission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    Queue::fake();
    config(['mail.domain_filter_enabled' => false]);

    $this->capacitacion = Capacitacion::factory()->create();
    $this->editor = User::factory()->create();
    $this->editor->givePermissionTo(
        Permission::firstOrCreate(['name' => 'Capacitaciones/Capacitaciones/Editar', 'guard_name' => 'web'])
    );
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

test('agregar invitados no encola correos', function () {
    $invitado = User::factory()->create();

    Livewire::actingAs($this->editor)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->set('selectedUsers', [$invitado->id])
        ->call('agregar');

    expect(Invitacion::where('capacitacion_id', $this->capacitacion->id)->count())->toBe(1);
    Queue::assertNotPushed(EnviarCorreoAutomatizado::class);
});

test('enviar invitaciones encola un correo por invitado con email', function () {
    Invitacion::factory()->count(2)->create(['capacitacion_id' => $this->capacitacion->id]);
    Invitacion::factory()->create([
        'capacitacion_id' => $this->capacitacion->id,
        'user_id' => User::factory()->create(['email' => '']),
    ]);

    $componente = Livewire::actingAs($this->editor)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('enviarInvitaciones');

    Queue::assertPushed(EnviarCorreoAutomatizado::class, 2);

    // Sin registro de envíos: un segundo clic reenvía a todos.
    $componente->call('enviarInvitaciones');
    Queue::assertPushed(EnviarCorreoAutomatizado::class, 4);
});

test('enviar invitacion individual encola un solo correo', function () {
    $invitaciones = Invitacion::factory()->count(3)->create(['capacitacion_id' => $this->capacitacion->id]);

    Livewire::actingAs($this->editor)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('enviarInvitacion', $invitaciones->first()->id);

    Queue::assertPushed(EnviarCorreoAutomatizado::class, 1);
});

test('no se puede enviar una invitacion de otra capacitacion', function () {
    $ajena = Invitacion::factory()->create();

    expect(fn () => Livewire::actingAs($this->editor)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('enviarInvitacion', $ajena->id)
    )->toThrow(ModelNotFoundException::class);

    Queue::assertNotPushed(EnviarCorreoAutomatizado::class);
});

test('marcar todos presentes pone presente a cada invitado', function () {
    Invitacion::factory()->count(3)->create(['capacitacion_id' => $this->capacitacion->id, 'presente' => 0]);
    $ajena = Invitacion::factory()->create(['presente' => 0]);

    Livewire::actingAs($this->editor)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('marcarTodosPresentes');

    expect(Invitacion::where('capacitacion_id', $this->capacitacion->id)->where('presente', 0)->count())->toBe(0)
        ->and($ajena->fresh()->presente)->toBeFalsy();
});

test('un usuario sin permiso de edicion no puede marcar todos presentes', function () {
    Invitacion::factory()->create(['capacitacion_id' => $this->capacitacion->id, 'presente' => 0]);

    Livewire::actingAs(User::factory()->create())
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('marcarTodosPresentes')
        ->assertForbidden();

    expect(Invitacion::where('capacitacion_id', $this->capacitacion->id)->where('presente', 1)->count())->toBe(0);
});

test('un usuario sin permiso de edicion no puede enviar invitaciones', function () {
    $invitacion = Invitacion::factory()->create(['capacitacion_id' => $this->capacitacion->id]);
    $sinPermiso = User::factory()->create();

    Livewire::actingAs($sinPermiso)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('enviarInvitaciones')
        ->assertForbidden();

    Livewire::actingAs($sinPermiso)
        ->test(Invitaciones::class, ['capacitacion' => $this->capacitacion])
        ->call('enviarInvitacion', $invitacion->id)
        ->assertForbidden();

    Queue::assertNotPushed(EnviarCorreoAutomatizado::class);
});
