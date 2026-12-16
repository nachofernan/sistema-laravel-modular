<?php

namespace App\Services\GestionRiesgos;

use App\Models\GestionRiesgos\Tarea;
use App\Models\User;

/**
 * Contadores de Gestión de Riesgos en el menú lateral (clave 'contador' de config/sidebar.php, ver
 * SidebarService::getContador()). Cada uno devuelve null si no hay nada que mostrar.
 * Tests: ContadoresMenuTest.
 */
class ContadoresMenu
{
    public function __construct(private PendientesService $pendientes) {}

    /** Lo que el usuario tiene en Pendientes: para enviar a comité como gerente, para aprobar como comité. */
    public function pendientes(User $user): ?array
    {
        $total = $this->pendientes->contar($user);

        return $total > 0 ? ['valor' => $total, 'color' => 'violeta', 'titulo' => 'Pendientes de decidir'] : null;
    }

    /**
     * Rojo con las tareas vencidas, si hay alguna; si no, amarillo con las que vencen dentro de
     * Tarea::DIAS_POR_VENCER días. Mismo universo que la pantalla Vencimientos.
     * Test: el_contador_de_vencimientos_es_rojo_con_vencidas_y_amarillo_con_por_vencer.
     */
    public function vencimientos(User $user): ?array
    {
        $hoy = today();
        $proximas = Tarea::vencimientosDe($user)
            ->whereNotNull('fecha')
            ->whereDate('fecha', '<=', $hoy->copy()->addDays(Tarea::DIAS_POR_VENCER));

        $vencidas = (clone $proximas)->whereDate('fecha', '<', $hoy)->count();
        if ($vencidas > 0) {
            return ['valor' => $vencidas, 'color' => 'rojo', 'titulo' => $vencidas === 1 ? 'Tarea vencida' : 'Tareas vencidas'];
        }

        $porVencer = $proximas->count();

        return $porVencer > 0
            ? ['valor' => $porVencer, 'color' => 'amarillo', 'titulo' => 'Por vencer en '.Tarea::DIAS_POR_VENCER.' días']
            : null;
    }
}
