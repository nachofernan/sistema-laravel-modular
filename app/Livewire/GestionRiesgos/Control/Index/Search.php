<?php

namespace App\Livewire\GestionRiesgos\Control\Index;

use App\Livewire\GestionRiesgos\Concerns\FiltraListado;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Estado;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de Controles: filtros comunes (FiltraListado, D-065) más el eje que mitiga.
 */
class Search extends Component
{
    use FiltraListado;

    private const ORDEN_DEFAULT = 'nombre';

    #[Url(except: self::ORDEN_DEFAULT)]
    public string $ordenarPor = self::ORDEN_DEFAULT;

    /** '' | una clave de Control::EJES | sin_eje */
    #[Url(except: '')]
    public string $filtroEje = '';

    protected function columnasOrdenables(): array
    {
        return ['nombre', 'mitigacion_default'];
    }

    protected function filtrosPropios(): array
    {
        return ['filtroEje'];
    }

    public function render()
    {
        $user = Auth::user();

        // riesgos filtrados por visibilidad: un borrador de otra gerencia no debe
        // aparecer en la columna "Riesgos" del listado (axioma 1 + scopeVisiblePara).
        // Los "borrado" (rechazados) tampoco: quedan en limbo, no se muestran.
        $query = Control::query()
            ->with([
                'area', 'user', 'estado',
                'riesgos' => fn ($q) => $q->visiblePara($user)->whereNot('estado_id', Estado::borrado()->id),
            ])
            ->visiblePara($user);

        $this->filtrarComunes($query, 'controles');

        if ($this->filtroEje === 'sin_eje') {
            $query->whereNull('controles.eje');
        } elseif (isset(Control::EJES[$this->filtroEje])) {
            $query->where('controles.eje', $this->filtroEje);
        }

        // El estado manda siempre como criterio primario (aprobado, validado,
        // borrador, borrado); la columna elegida por el usuario es secundaria.
        $query->join('estados', 'estados.id', '=', 'controles.estado_id')
            ->select('controles.*')
            ->orderByRaw(Estado::ordenSql().' asc')
            ->orderBy('controles.'.$this->columnaOrden(), $this->direccionOrden());

        $controles = $query->paginate(15);

        return view('livewire.gestionriesgos.control.index.search', [
            'controles' => $controles,
            'gerenciasPorArea' => $this->gerenciasDe($controles->getCollection()),
        ] + $this->opcionesComunes(Control::class));
    }
}
