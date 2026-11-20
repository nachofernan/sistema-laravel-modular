<?php

use App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\Entrega;
use App\Livewire\SeguimientoOC\OrdenesCompra\Show\LineaDeTiempo;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\SeguimientoOC\OrdenCompraEventoTraslado;
use App\Models\SeguimientoOC\OrdenCompraHistorial;
use App\Models\Usuarios\Area;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

/** OC de materiales del área con la entrega a cargo de BAESA, retiro el 10/11 y entrega en Central el 20/11. */
function ocConTraslado(Area $area, array $extra = []): OrdenCompra
{
    return OrdenCompra::factory()->material()->create([
        'area_id' => $area->id, 'estado' => 'activa', 'entrega_a_cargo_de' => 'baesa', 'traslado_baesa' => 'propio',
        'fecha_retiro' => '2026-11-10', 'fecha_entrega_central' => '2026-11-20', ...$extra,
    ]);
}

test('el modelo de eventos del traslado usa la conexion seguimientooc', function () {
    expect((new OrdenCompraEventoTraslado)->getConnectionName())->toBe('seguimientooc');
});

test('un usuario con permiso agrega edita y borra un evento y queda en el historial', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);

    $this->actingAs(usuarioDeModales($area));

    $componente = Livewire::test(LineaDeTiempo::class, ['oc' => $oc])
        ->call('agregar')
        ->set('descripcion', 'En distribución')
        ->set('fecha', '2026-11-15')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('open', false)
        ->assertDispatched('oc-actualizada')
        ->assertSee('En distribución')
        ->assertSee('15/11/2026');

    $evento = $oc->eventosTraslado()->sole();

    $componente->call('editar', $evento->id)
        ->assertSet('descripcion', 'En distribución')
        ->assertSet('fecha', '2026-11-15')
        ->set('fecha', '')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($evento->fresh()->fecha)->toBeNull();

    $componente->call('borrar', $evento->id)->assertDontSee('15/11/2026');

    expect($oc->eventosTraslado()->count())->toBe(0);

    $historial = OrdenCompraHistorial::where('orden_compra_id', $oc->id)->where('columna', 'evento_traslado')->orderBy('id')->get();

    expect($historial)->toHaveCount(3)
        ->and($historial[0]->antes)->toBeNull()
        ->and($historial[0]->despues)->toBe('En distribución (15/11/2026)')
        ->and($historial[1]->antes)->toBe('En distribución (15/11/2026)')
        ->and($historial[1]->despues)->toBe('En distribución (sin fecha)')
        ->and($historial[2]->antes)->toBe('En distribución (sin fecha)')
        ->and($historial[2]->despues)->toBeNull();
});

test('un usuario sin permiso de editar no puede agregar ni borrar eventos', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);
    $evento = $oc->eventosTraslado()->create(['descripcion' => 'Retirado de planta', 'fecha' => '2026-11-11']);

    $this->actingAs(usuarioDeModales($area, puedeEditar: false));

    Livewire::test(LineaDeTiempo::class, ['oc' => $oc])
        ->assertSee('Retirado de planta')
        ->assertDontSee('Agregar evento')
        ->set('descripcion', 'Colado')
        ->call('guardar')
        ->assertForbidden();

    Livewire::test(LineaDeTiempo::class, ['oc' => $oc])->call('borrar', $evento->id)->assertForbidden();

    expect($oc->eventosTraslado()->pluck('descripcion')->all())->toBe(['Retirado de planta']);
});

test('no se puede tocar un evento de otra oc', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);
    $ajeno = ocConTraslado($area)->eventosTraslado()->create(['descripcion' => 'De otra OC']);

    $this->actingAs(usuarioDeModales($area));

    expect(fn () => Livewire::test(LineaDeTiempo::class, ['oc' => $oc])->call('borrar', $ajeno->id))
        ->toThrow(ModelNotFoundException::class);

    expect($ajeno->fresh())->not->toBeNull();
});

test('la fecha del evento no puede ser anterior al retiro ni posterior a la entrega en central', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(LineaDeTiempo::class, ['oc' => $oc])
        ->call('agregar')
        ->set('descripcion', 'Antes de tiempo')
        ->set('fecha', '2026-11-09')
        ->call('guardar')
        ->assertHasErrors(['fecha' => 'after_or_equal'])
        ->set('fecha', '2026-11-21')
        ->call('guardar')
        ->assertHasErrors(['fecha' => 'before_or_equal'])
        ->set('fecha', '')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($oc->eventosTraslado()->sole()->fecha)->toBeNull();
});

test('la linea de tiempo ordena por fecha y los sin fecha por orden de carga', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);

    // Orden de carga: A (sin fecha) · B (18/11) · C (sin fecha) · D (12/11)
    foreach ([['A', null], ['B', '2026-11-18'], ['C', null], ['D', '2026-11-12']] as [$texto, $fecha]) {
        $oc->eventosTraslado()->create(['descripcion' => $texto, 'fecha' => $fecha]);
    }

    // A hereda el retiro (10/11), C hereda la de B (18/11): A, D, B, C.
    expect($oc->fresh()->lineaDeTiempo()->pluck('descripcion')->all())->toBe(['A', 'D', 'B', 'C']);
});

test('no se puede mover el retiro despues de un evento cargado', function () {
    $area = Area::factory()->create();
    $oc = ocConTraslado($area);
    $oc->eventosTraslado()->create(['descripcion' => 'En distribución', 'fecha' => '2026-11-15']);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $oc])
        ->call('editar')
        ->set('fecha_retiro', '2026-11-16')
        ->set('fecha_entrega_central', '2026-11-14')
        ->call('guardar')
        ->assertHasErrors(['fecha_retiro' => 'before_or_equal', 'fecha_entrega_central' => 'after_or_equal'])
        ->set('fecha_retiro', '2026-11-15')
        ->set('fecha_entrega_central', '2026-11-15')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($oc->fresh()->fecha_retiro->format('Y-m-d'))->toBe('2026-11-15');
});

test('la tarjeta de entrega muestra la linea de tiempo solo si la entrega es de baesa', function () {
    $area = Area::factory()->create();
    $baesa = ocConTraslado($area);
    $proveedor = OrdenCompra::factory()->material()->create(['area_id' => $area->id, 'entrega_a_cargo_de' => 'proveedor']);

    $this->actingAs(usuarioDeModales($area));

    Livewire::test(Entrega::class, ['oc' => $baesa])->assertSeeLivewire(LineaDeTiempo::class);
    Livewire::test(Entrega::class, ['oc' => $proveedor])->assertDontSeeLivewire(LineaDeTiempo::class);
});

test('el panel de materiales muestra los eventos del traslado', function () {
    $area = Area::factory()->create();
    ocConTraslado($area)->eventosTraslado()->create(['descripcion' => 'ZZQ-En-distribucion', 'fecha' => '2026-11-15']);

    $this->actingAs(usuarioDelPanel($area));

    Livewire::test(Search::class, ['tipo' => 'material'])
        ->assertSeeHtml('title="ZZQ-En-distribucion · 15/11/2026"')
        ->assertSee('Retiro 10/11')
        ->assertSee('Central 20/11');
});
