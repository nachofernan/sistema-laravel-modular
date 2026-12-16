<?php

namespace App\Livewire\GestionRiesgos\Objetivo\Index;

use App\Livewire\GestionRiesgos\Concerns\FiltraListado;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Objetivo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de Objetivos: filtros comunes (FiltraListado) más la clasificación (PEIS, contribuye
 * a un PEIS, estratégico, otros). Muestra a qué PEIS contribuye cada objetivo y cuántos
 * contribuyen a cada PEIS (D-065).
 */
class Search extends Component
{
    use FiltraListado;

    private const ORDEN_DEFAULT = 'nombre';

    #[Url(except: self::ORDEN_DEFAULT)]
    public string $ordenarPor = self::ORDEN_DEFAULT;

    /** '' | peis | contribuye | estrategico | otros */
    #[Url(except: '')]
    public string $filtroClasificacion = '';

    protected function columnasOrdenables(): array
    {
        return ['nombre', 'fecha_objetivo'];
    }

    protected function filtrosPropios(): array
    {
        return ['filtroClasificacion'];
    }

    /** Los PEIS son de toda la empresa: se ven con cualquier gerencia elegida (D-095). */
    protected function siempreVisiblesConGerencia(Builder $query, string $tabla): void
    {
        $query->orWhere("{$tabla}.es_peis", true);
    }

    public function render()
    {
        $user = Auth::user();

        // riesgos filtrados por visibilidad: un borrador de otra gerencia no debe
        // aparecer en la columna "Riesgos" del listado (axioma 1 + scopeVisiblePara).
        // Los "borrado" (rechazados) tampoco: quedan en limbo, no se muestran.
        $query = Objetivo::query()
            ->with([
                'area', 'user', 'estado',
                'riesgos' => fn ($q) => $q->visiblePara($user)->whereNot('estado_id', Estado::borrado()->id),
                'peis' => fn ($q) => $q->visiblePara($user),
            ])
            ->visiblePara($user);

        $this->filtrarComunes($query, 'objetivos');

        match ($this->filtroClasificacion) {
            'peis' => $query->where('objetivos.es_peis', true),
            'contribuye' => $query->whereHas('peis'),
            'estrategico' => $query->where('objetivos.estrategico', true),
            'otros' => $query->where('objetivos.es_peis', false)->where('objetivos.estrategico', false)->whereDoesntHave('peis'),
            default => null,
        };

        // El estado manda siempre como criterio primario (aprobado, validado,
        // borrador, borrado); la columna elegida por el usuario es secundaria.
        $query->join('estados', 'estados.id', '=', 'objetivos.estado_id')
            ->select('objetivos.*')
            ->orderByRaw(Estado::ordenSql().' asc')
            ->orderBy('objetivos.'.$this->columnaOrden(), $this->direccionOrden())
            // Después del select(): si no, el select('objetivos.*') pisa la columna del conteo.
            ->withCount(['contribuyentes' => fn ($q) => $q->visiblePara($user)->whereNot('estado_id', Estado::borrado()->id)]);

        $objetivos = $query->paginate(15);

        return view('livewire.gestionriesgos.objetivo.index.search', [
            'objetivos' => $objetivos,
            'gerenciasPorArea' => $this->gerenciasDe($objetivos->getCollection()),
        ] + $this->opcionesComunes(Objetivo::class));
    }
}
