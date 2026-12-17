<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El manual de usuario se sirve desde docs/ renderizado, con los títulos
 * anclados para que funcione el índice.
 */
#[Group('gestionriesgos-panel')]
class ManualUsuarioTest extends TestCase
{
    #[Test]
    public function un_usuario_con_acceso_ve_el_manual_con_el_indice_navegable(): void
    {
        $this->actingAs(User::factory()->colaborador()->create())
            ->get(route('gestionriesgos.panel.manual'))
            ->assertOk()
            ->assertSee('Manual de Usuario — Módulo de Gestión de Riesgos')
            ->assertSee('href="#6-riesgos"', false)
            ->assertSee('id="6-riesgos"', false);
    }

    #[Test]
    public function un_usuario_sin_acceso_al_modulo_no_ve_el_manual(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('gestionriesgos.panel.manual'))
            ->assertForbidden();
    }
}
