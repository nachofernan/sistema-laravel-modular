<?php

namespace Tests\Feature\GestionRiesgos;

use App\Livewire\GestionRiesgos\ReunionComite\Documentos;
use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use Database\Seeders\GestionRiesgos\EstadoRiesgoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Documentos de la reunión de comité (D-101): PDF de orden del día, acta o informe, varios de
 * cada tipo. Sube y quita quien gestiona comités (GestionRiesgos/Comites/Gestionar); los
 * descarga todo el que ve la reunión.
 */
#[Group('gestionriesgos-flujo')]
class ReunionComiteDocumentosTest extends TestCase
{
    private Area $gerencia;

    private ReunionComite $reunion;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gestionriesgos');
        $this->seed(EstadoRiesgoSeeder::class);

        $raiz = Area::factory()->gerencia()->create(['nombre' => 'Comité de Riesgo']);
        $this->gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia Legales', 'area_id' => $raiz->id]);
        $this->reunion = ReunionComite::create(['numero' => '70', 'fecha' => '2026-10-01']);
    }

    private function usuario(string $estado): User
    {
        return User::factory()->{$estado}()->create(['area_id' => $this->gerencia->id]);
    }

    /** Un PDF mínimo pero real (con la cabecera %PDF): Spatie mira el contenido, no la extensión. */
    private function pdf(string $nombre = 'acta.pdf'): UploadedFile
    {
        $contenido = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($nombre, $contenido);
    }

    #[Test]
    #[DataProvider('conAcceso')]
    public function quien_gestiona_comites_sube_un_pdf_con_su_tipo(string $estado): void
    {
        $usuario = $this->usuario($estado);

        Livewire::actingAs($usuario)->test(Documentos::class, ['reunion' => $this->reunion])
            ->set('tipo', 'acta')->set('archivo', $this->pdf('acta-70.pdf'))->call('subir')
            ->assertHasNoErrors()
            ->set('tipo', 'acta')->set('archivo', $this->pdf('acta-70-anexo.pdf'))->call('subir')
            ->assertHasNoErrors()
            ->assertSee('acta-70-anexo.pdf');

        $documentos = $this->reunion->fresh()->getMedia('documentos');
        $this->assertCount(2, $documentos, 'Se admiten varios del mismo tipo.');
        $this->assertSame('acta', $documentos->first()->getCustomProperty('tipo'));
        $this->assertSame($usuario->id, $documentos->first()->getCustomProperty('user_id'));

        Livewire::actingAs($usuario)->test(Documentos::class, ['reunion' => $this->reunion->fresh()])
            ->call('quitar', $documentos->first()->id);
        $this->assertCount(1, $this->reunion->fresh()->getMedia('documentos'));
    }

    public static function conAcceso(): array
    {
        return ['coordinación del comité' => ['comite'], 'admin de gestión de riesgos' => ['adminGestionRiesgos']];
    }

    #[Test]
    public function un_rol_que_solo_ve_no_sube_documentos_pero_los_descarga(): void
    {
        $this->reunion->subirDocumento($this->pdf('informe.pdf'), 'informe', $this->usuario('comite')->id);
        $media = $this->reunion->getMedia('documentos')->first();
        $colaborador = $this->usuario('colaborador');

        Livewire::actingAs($colaborador)->test(Documentos::class, ['reunion' => $this->reunion])
            ->assertSee('informe.pdf')
            ->assertDontSee('Tipo de documento…')
            ->set('tipo', 'acta')->set('archivo', $this->pdf())->call('subir')
            ->assertForbidden();
        Livewire::actingAs($colaborador)->test(Documentos::class, ['reunion' => $this->reunion])
            ->call('quitar', $media->id)
            ->assertForbidden();

        $this->actingAs($colaborador)->get(route('gestionriesgos.reuniones-comite.documentos.download', [$this->reunion, $media]))
            ->assertOk()->assertDownload('informe.pdf');
        $this->actingAs(User::factory()->create())->get(route('gestionriesgos.reuniones-comite.documentos.download', [$this->reunion, $media]))
            ->assertForbidden();
    }

    #[Test]
    public function solo_se_aceptan_pdf_de_los_tipos_de_la_lista(): void
    {
        Livewire::actingAs($this->usuario('comite'))->test(Documentos::class, ['reunion' => $this->reunion])
            ->set('tipo', 'acta')->set('archivo', UploadedFile::fake()->create('acta.docx', 10))->call('subir')
            ->assertHasErrors(['archivo' => 'mimes'])
            ->set('tipo', 'minuta')->set('archivo', $this->pdf())->call('subir')
            ->assertHasErrors(['tipo' => 'in']);

        $this->assertCount(0, $this->reunion->fresh()->getMedia('documentos'));
    }

    #[Test]
    public function el_documento_de_otra_reunion_da_404(): void
    {
        $otra = ReunionComite::create(['numero' => '71', 'fecha' => '2026-10-15']);
        $otra->subirDocumento($this->pdf(), 'acta', $this->usuario('comite')->id);
        $media = $otra->getMedia('documentos')->first();

        $this->actingAs($this->usuario('colaborador'))
            ->get(route('gestionriesgos.reuniones-comite.documentos.download', [$this->reunion, $media]))
            ->assertNotFound();
    }
}
