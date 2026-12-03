<?php

namespace App\Livewire\GestionRiesgos\Tarea\Index;

use App\Livewire\GestionRiesgos\Concerns\FiltraListado;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Tarea;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de Tareas: filtros comunes (FiltraListado, D-065) más el vencimiento (vencidas, por
 * vencer en los próximos DIAS_POR_VENCER días, en plazo, sin fecha), con el mismo criterio que
 * la pantalla de Vencimientos: una tarea al 100% no vence.
 */
class Search extends Component
{
    use FiltraListado;

    private const ORDEN_DEFAULT = 'nombre';

    public const DIAS_POR_VENCER = 30;

    #[Url(except: self::ORDEN_DEFAULT)]
    public string $ordenarPor = self::ORDEN_DEFAULT;

    /** '' | vencidas | por_vencer | en_plazo | sin_fecha */
    #[Url(except: '')]
    public string $filtroVencimiento = '';

    protected function columnasOrdenables(): array
    {
        return ['nombre', 'porcentaje_avance', 'fecha'];
    }

    protected function filtrosPropios(): array
    {
        return ['filtroVencimiento'];
    }

    public function render()
    {
        $user = Auth::user();
        $hoy = today();

        // planesAccion filtrados por visibilidad: un borrador de otra gerencia no
        // debe aparecer en la columna "Planes" del listado (axioma 1 +
        // scopeVisiblePara). Los "borrado" tampoco, quedan en limbo.
        $query = Tarea::query()
            ->with([
                'area', 'user', 'estado',
                'planesAccion' => fn ($q) => $q->visiblePara($user)->whereNot('estado_id', Estado::borrado()->id),
            ])
            ->visiblePara($user);

        $this->filtrarComunes($query, 'tareas');

        match ($this->filtroVencimiento) {
            'vencidas' => $query->where('tareas.fecha', '<', $hoy)->where('tareas.porcentaje_avance', '<', 100),
            'por_vencer' => $query->whereBetween('tareas.fecha', [$hoy, $hoy->copy()->addDays(self::DIAS_POR_VENCER)])->where('tareas.porcentaje_avance', '<', 100),
            'en_plazo' => $query->where(fn ($q) => $q->where('tareas.fecha', '>', $hoy->copy()->addDays(self::DIAS_POR_VENCER))->orWhere('tareas.porcentaje_avance', '>=', 100)),
            'sin_fecha' => $query->whereNull('tareas.fecha'),
            default => null,
        };

        // El estado manda siempre como criterio primario (aprobado, validado,
        // borrador, borrado); la columna elegida por el usuario es secundaria.
        $query->join('estados', 'estados.id', '=', 'tareas.estado_id')
            ->select('tareas.*')
            ->orderByRaw(Estado::ordenSql().' asc')
            ->orderBy('tareas.'.$this->columnaOrden(), $this->direccionOrden());

        $tareas = $query->paginate(15);

        return view('livewire.gestionriesgos.tarea.index.search', [
            'tareas' => $tareas,
            'hoy' => $hoy,
            'gerenciasPorArea' => $this->gerenciasDe($tareas->getCollection()),
        ] + $this->opcionesComunes(Tarea::class));
    }
}
