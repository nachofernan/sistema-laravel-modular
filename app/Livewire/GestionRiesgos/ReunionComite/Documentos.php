<?php

namespace App\Livewire\GestionRiesgos\ReunionComite;

use App\Models\GestionRiesgos\ReunionComite;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Documentos de la reunión de comité (D-101): PDF de orden del día, acta o informe, varios de
 * cada tipo. Los ve y descarga quien ve la reunión; sube y quita quien gestiona comités
 * (ReunionComitePolicy::update, GestionRiesgos/Comites/Gestionar).
 * Tests: ReunionComiteDocumentosTest.
 */
class Documentos extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public ReunionComite $reunion;

    public string $tipo = '';

    public $archivo;

    protected array $messages = [
        'tipo.required' => 'Elegí el tipo de documento.',
        'tipo.in' => 'El tipo de documento no es válido.',
        'archivo.required' => 'Elegí un archivo PDF.',
        'archivo.mimes' => 'El archivo tiene que ser un PDF.',
        'archivo.max' => 'El PDF no puede pesar más de 10 MB.',
    ];

    public function subir(): void
    {
        $this->authorize('update', $this->reunion);

        $this->validate([
            'tipo' => ['required', Rule::in(array_keys(ReunionComite::TIPOS_DOCUMENTO))],
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $this->reunion->subirDocumento($this->archivo, $this->tipo, auth()->id());

        $this->reset('tipo', 'archivo');
        $this->reunion->unsetRelation('media');
    }

    public function quitar(int $mediaId): void
    {
        $this->authorize('update', $this->reunion);

        $this->reunion->getMedia('documentos')->firstWhere('id', $mediaId)?->delete();
        $this->reunion->unsetRelation('media');
    }

    public function render()
    {
        $documentos = $this->reunion->getMedia('documentos');
        $autores = User::whereIn('id', $documentos->map(fn ($m) => $m->getCustomProperty('user_id'))->filter()->unique())
            ->pluck('realname', 'id');

        return view('livewire.gestionriesgos.reunion-comite.documentos', [
            'porTipo' => collect(ReunionComite::TIPOS_DOCUMENTO)
                ->map(fn ($etiqueta, $clave) => $documentos->filter(fn ($m) => $m->getCustomProperty('tipo') === $clave)->sortByDesc('id')->values()),
            'autores' => $autores,
            'puedeGestionar' => auth()->user()->can('update', $this->reunion),
        ]);
    }
}
