<?php

use App\Models\User;

/**
 * Espacio personal de Sistemas (ex «dashboard») y destino después del login.
 */
test('el_login_lleva_al_buscador', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/');
});

test('el_espacio_de_sistemas_responde_en_su_nueva_url', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home.sistemas'))
        ->assertOk()
        ->assertSee('Nuevo ticket')
        ->assertSee('Mis tickets');
});

test('la_url_vieja_del_dashboard_redirige_a_sistemas', function () {
    $this->actingAs(User::factory()->create())
        ->get('/home/dashboard')
        ->assertRedirect(route('home.sistemas'));
});

test('capacitaciones_renderiza_con_el_componente_movido', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home.capacitacions.index'))
        ->assertOk()
        ->assertSee('Mis Capacitaciones');
});
