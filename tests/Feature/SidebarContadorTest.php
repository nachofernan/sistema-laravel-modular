<?php

use App\Models\User;
use App\Services\SidebarService;

/**
 * Contadores del menú lateral (clave 'contador' de config/sidebar.php): mecanismo transversal de
 * SidebarService, independiente del módulo que lo use.
 */
class ContadorDePrueba
{
    public int $llamadas = 0;

    public ?array $respuesta = null;

    public function contar(User $user): ?array
    {
        $this->llamadas++;

        return $this->respuesta;
    }
}

class OtroContadorDePrueba extends ContadorDePrueba {}

beforeEach(function () {
    $this->contador = new ContadorDePrueba;
    $this->otro = new OtroContadorDePrueba;
    app()->instance(ContadorDePrueba::class, $this->contador);
    app()->instance(OtroContadorDePrueba::class, $this->otro);
    $this->actingAs(User::factory()->colaborador()->create());
});

test('un_item_sin_contador_no_muestra_pastilla', function () {
    $sidebar = app(SidebarService::class);

    expect($sidebar->getContador(['route' => 'gestionriesgos.panel.index']))->toBeNull()
        ->and($sidebar->getContadorBadge(['route' => 'gestionriesgos.panel.index']))->toBe('');
});

test('el_contador_se_pinta_con_su_color_y_se_calcula_una_vez_por_request', function () {
    $this->contador->respuesta = ['valor' => 7, 'color' => 'rojo', 'titulo' => 'Vencidas <b>'];
    $item = ['route' => 'gestionriesgos.panel.index', 'contador' => [ContadorDePrueba::class, 'contar']];
    $sidebar = app(SidebarService::class);

    $badge = $sidebar->getContadorBadge($item);
    $sidebar->getContador($item);

    expect($badge)->toContain('>7</span>')->toContain('bg-red-100')->toContain('Vencidas &lt;b&gt;')
        ->and($this->contador->llamadas)->toBe(1);
});

test('un_contador_que_devuelve_null_no_se_muestra', function () {
    $item = ['route' => 'gestionriesgos.panel.index', 'contador' => [ContadorDePrueba::class, 'contar']];
    $sidebar = app(SidebarService::class);

    expect($sidebar->getContadorBadge($item))->toBe('')
        ->and($sidebar->getContador($item))->toBeNull()
        ->and($this->contador->llamadas)->toBe(1);
});

test('el_punto_del_modulo_toma_el_color_mas_urgente', function () {
    $modulo = ['submenu' => [
        ['name' => 'A', 'route' => 'gestionriesgos.panel.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'contador' => [ContadorDePrueba::class, 'contar']],
        ['name' => 'B', 'route' => 'gestionriesgos.riesgos.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'contador' => [OtroContadorDePrueba::class, 'contar']],
    ]];

    expect(app(SidebarService::class)->getContadorModulo('gr', $modulo))->toBe('');

    $this->contador->respuesta = ['valor' => 2, 'color' => 'violeta'];
    $this->otro->respuesta = ['valor' => 1, 'color' => 'rojo'];

    expect(app(SidebarService::class)->getContadorModulo('gr', $modulo))
        ->toContain('bg-red-500')
        ->toContain("isModuleOpen('gr')");
});
