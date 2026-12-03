<?php

namespace App\Livewire\GestionRiesgos\PlanAccion\Index;

use App\Livewire\GestionRiesgos\Concerns\FiltraListado;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\PlanAccion;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de Planes de Acción: filtros comunes (FiltraListado, D-065) más «sin tareas».
 */
class Search extends Component
{
    use FiltraListado;

    private const ORDEN_DEFAULT = 'nombre';

    #[Url(except: self::ORDEN_DEFAULT)]
    public string $ordenarPor = self::ORDEN_DEFAULT;

    #[Url(except: false)]
    public bool $soloSinTareas = false;

    protected function columnasOrdenables(): array
    {
        return ['nombre'];
    }

    protected function filtrosPropios(): array
    {
        return ['soloSinTareas'];
    }

    public function render()
    {
        $user = Auth::user();

        // riesgos filtrados por visibilidad: un borrador de otra gerencia no debe
        // aparecer en la columna "Riesgos" del listado (axioma 1 + scopeVisiblePara).
        // Los "borrado" (rechazados) tampoco: quedan en limbo, no se muestran.
        $query = PlanAccion::query()
            ->with([
                'area', 'user', 'tareas.estado', 'estado',
                'riesgos' => fn ($q) => $q->visiblePara($user)->whereNot('estado_id', Estado::borrado()->id),
            ])
            ->visiblePara($user);

        $this->filtrarComunes($query, 'planes_accion');

        if ($this->soloSinTareas) {
            $query->whereDoesntHave('tareas', fn ($q) => $q->whereNot('estado_id', Estado::borrado()->id));
        }

        // El estado manda siempre como criterio primario (aprobado, validado,
        // borrador, borrado); la columna elegida por el usuario es secundaria.
        $query->join('estados', 'estados.id', '=', 'planes_accion.estado_id')
            ->select('planes_accion.*')
            ->orderByRaw(Estado::ordenSql().' asc')
            ->orderBy('planes_accion.'.$this->columnaOrden(), $this->direccionOrden());

        $planes = $query->paginate(15);

        return view('livewire.gestionriesgos.plan-accion.index.search', [
            'planes' => $planes,
            'gerenciasPorArea' => $this->gerenciasDe($planes->getCollection()),
        ] + $this->opcionesComunes(PlanAccion::class));
    }
}
