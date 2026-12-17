<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-084: una reunión se marca realizada a mano aunque su fecha no haya llegado. Desde ahí se
 * puede dictaminar en ella, y su orden del día (la reunión en curso) lleva los botones de
 * Pendientes. Lo rechazado en la reunión (D-083) aparece en su ficha como rechazo.
 * El orden del día se descarga también en Word. Una vez realizada, el orden del día lista lo
 * tratado en ella (D-100).
 */
#[Group('gestionriesgos-flujo')]
class ReunionRealizadaTest extends TestCase
{
    private Area $gerencia;

    private User $comite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->comite = User::factory()->comite()->create(['area_id' => $raiz->id]);
    }

    private function colaborador(): User
    {
        return User::factory()->colaborador()->create(['area_id' => $this->gerencia->id]);
    }

    private function controlValidado(string $nombre = 'Control para aprobar'): Control
    {
        return Control::factory()->valorado()->create(['nombre' => $nombre, 'area_id' => $this->gerencia->id, 'estado_id' => Estado::validado()->id]);
    }

    #[Test]
    public function el_comite_marca_una_reunion_realizada_y_puede_deshacerlo(): void
    {
        $reunion = ReunionComite::create(['numero' => '50', 'fecha' => today()->addDays(4)]);

        $this->actingAs($this->colaborador())->post(route('gestionriesgos.reuniones-comite.marcar-realizada', $reunion))->assertForbidden();
        $this->assertNull($reunion->fresh()->realizada_en);

        $this->actingAs($this->comite)->post(route('gestionriesgos.reuniones-comite.marcar-realizada', $reunion))
            ->assertRedirect(route('gestionriesgos.reuniones-comite.show', $reunion));
        $reunion->refresh();
        $this->assertNotNull($reunion->realizada_en);
        $this->assertSame('realizada', $reunion->situacion);

        $this->actingAs($this->comite)->delete(route('gestionriesgos.reuniones-comite.desmarcar-realizada', $reunion));
        $this->assertNull($reunion->fresh()->realizada_en);
    }

    #[Test]
    public function una_reunion_marcada_realizada_se_puede_elegir_aunque_sea_futura(): void
    {
        $reunion = ReunionComite::create(['numero' => '51', 'fecha' => today()->addDays(4), 'realizada_en' => now()]);
        $control = $this->controlValidado();

        $this->assertContains($reunion->id, ReunionComite::opciones()->keys()->all());

        $this->actingAs($this->comite)->post(route('gestionriesgos.controles.aprobar', $control), ['comite' => ['reunion_id' => $reunion->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('aprobado', $control->fresh()->estado->nombre);

        // Con un dictamen registrado, ya no vuelve a programada.
        $this->actingAs($this->comite)->delete(route('gestionriesgos.reuniones-comite.desmarcar-realizada', $reunion))
            ->assertSessionHas('error');
        $this->assertNotNull($reunion->fresh()->realizada_en);
    }

    #[Test]
    public function la_reunion_en_curso_muestra_el_orden_del_dia_con_acciones(): void
    {
        $enCurso = ReunionComite::create(['numero' => '52', 'fecha' => today()->addDays(2), 'realizada_en' => now()]);
        $siguiente = ReunionComite::create(['numero' => '53', 'fecha' => today()->addDays(30)]);
        $control = $this->controlValidado();

        $this->assertTrue($enCurso->estaEnCurso());
        $this->assertTrue($siguiente->esProxima(), 'Marcada la en curso, la próxima pasa a ser la siguiente.');

        // El comité ve los botones, con la reunión preseleccionada.
        $this->actingAs($this->comite)->get(route('gestionriesgos.reuniones-comite.show', $enCurso))
            ->assertOk()
            ->assertViewHas('enCurso', true)
            ->assertViewHas('ordenDelDia', fn ($o) => $o['detalles']["control-{$control->id}"]['puede_accion'] === true)
            ->assertSee('Reunión en curso')
            ->assertSee("reunionId: {$enCurso->id}", false);

        // Quien no puede aprobar ve el mismo orden del día sin botones.
        $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.show', $enCurso))
            ->assertOk()
            ->assertViewHas('ordenDelDia', fn ($o) => $o['detalles']["control-{$control->id}"]['puede_accion'] === false);

        // La próxima sigue mostrándolo en solo lectura.
        $this->actingAs($this->comite)->get(route('gestionriesgos.reuniones-comite.show', $siguiente))
            ->assertViewHas('enCurso', false)
            ->assertViewHas('ordenDelDia', fn ($o) => $o['detalles']["control-{$control->id}"]['puede_accion'] === false);
    }

    #[Test]
    public function lo_rechazado_en_la_reunion_aparece_como_rechazo(): void
    {
        $reunion = ReunionComite::create(['numero' => '54', 'fecha' => today()]);
        $control = $this->controlValidado('Control rechazado');

        $this->actingAs($this->comite)->post(route('gestionriesgos.controles.rechazar', $control), [
            'motivo' => 'Falta evidencia', 'comite' => ['reunion_id' => $reunion->id], 'destino' => 'borrador',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->comite)->get(route('gestionriesgos.reuniones-comite.show', $reunion))
            ->assertOk()
            ->assertViewHas('resuelto', fn ($r) => count($r['rechazo']) === 1 && count($r['alta']) === 0
                && $r['rechazo'][0]['rechazo']['destino'] === 'Vuelve a borrador')
            ->assertSee('Control rechazado')
            ->assertSee('Falta evidencia');
    }

    #[Test]
    public function el_orden_del_dia_se_descarga_en_word(): void
    {
        $proxima = ReunionComite::create(['numero' => '2', 'fecha' => today()->addDay()]);
        $this->controlValidado('Control con & en el nombre');

        $respuesta = $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.orden-del-dia-word', $proxima));
        $respuesta->assertOk()->assertDownload('orden-del-dia-comite-'.$proxima->fecha->format('Y-m-d').'.docx');
        $this->assertStringStartsWith('PK', $respuesta->streamedContent(), 'Un .docx es un zip.');

        // Una programada más adelante que la próxima todavía no tiene temario.
        $posterior = ReunionComite::create(['numero' => '3', 'fecha' => today()->addDays(10)]);
        $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.orden-del-dia-word', $posterior))
            ->assertNotFound();

        $this->actingAs(User::factory()->create())->get(route('gestionriesgos.reuniones-comite.orden-del-dia-word', $proxima))
            ->assertForbidden();
    }

    #[Test]
    public function el_orden_del_dia_de_una_reunion_realizada_lista_solo_lo_tratado(): void
    {
        $reunion = ReunionComite::create(['numero' => '60', 'fecha' => today()]);
        $aprobado = $this->controlValidado('Control aprobado en la reunión');
        $rechazado = $this->controlValidado('Control rechazado en la reunión');
        $this->controlValidado('Control que sigue pendiente');

        $this->actingAs($this->comite)->post(route('gestionriesgos.controles.aprobar', $aprobado), ['comite' => ['reunion_id' => $reunion->id]]);
        $this->actingAs($this->comite)->post(route('gestionriesgos.controles.rechazar', $rechazado), [
            'motivo' => 'Falta evidencia', 'comite' => ['reunion_id' => $reunion->id], 'destino' => 'borrador',
        ])->assertSessionHasNoErrors();

        // Pasada su fecha, deja de estar en curso: el orden del día pasa a ser lo tratado.
        $this->travel(2)->days();
        $reunion = $reunion->fresh();
        $this->assertTrue($reunion->tieneOrdenDelDiaTratado());

        $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.show', $reunion))
            ->assertOk()->assertSee(route('gestionriesgos.reuniones-comite.orden-del-dia', $reunion));

        $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.orden-del-dia', $reunion))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $respuesta = $this->actingAs($this->colaborador())->get(route('gestionriesgos.reuniones-comite.orden-del-dia-word', $reunion));
        $respuesta->assertOk();
        $documento = $this->textoDelDocx($respuesta->streamedContent());

        $this->assertStringContainsString('Temas tratados en la reunión', $documento);
        $this->assertStringContainsString('Control aprobado en la reunión', $documento);
        $this->assertStringContainsString('Control rechazado en la reunión', $documento);
        $this->assertStringContainsString('Falta evidencia', $documento);
        $this->assertStringNotContainsString('Control que sigue pendiente', $documento);
    }

    /** El XML del cuerpo de un .docx (un zip), para buscar texto en él. */
    private function textoDelDocx(string $contenido): string
    {
        $archivo = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($archivo, $contenido);
        $zip = new \ZipArchive;
        $zip->open($archivo);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($archivo);

        return $xml;
    }
}
