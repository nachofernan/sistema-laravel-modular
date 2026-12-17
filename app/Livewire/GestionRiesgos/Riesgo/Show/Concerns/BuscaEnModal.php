<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show\Concerns;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Gerencia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Búsqueda y filtros del modal "Asociar control/plan/objetivo/riesgo" (x-gestionriesgos.modal-buscar).
 * Los tres componentes de gestión (GestionControles, GestionPlanes, GestionObjetivos)
 * lo comparten para que se comporten igual. Los filtros sólo RESTRINGEN una consulta
 * que ya pasó por visiblePara(): nunca amplían lo que el usuario puede ver (axioma 1).
 * Test que lo cubre: ModalBuscarFiltrosTest.
 */
trait BuscaEnModal
{
    public string $busqueda = '';

    /** Gerencia (con su subárbol) de los resultados; null = "Todas". Arranca en la gerencia del usuario (D-098). */
    public ?int $filtroArea = null;

    public ?int $filtroEstado = null;

    /** Deja el modal en su estado de apertura: sin texto, mostrando lo de su gerencia (quien ve todo, todo). */
    protected function reiniciarFiltrosModal(): void
    {
        $user = Auth::user();
        $this->busqueda = '';
        $this->filtroArea = $user->veTodasLasAreas() ? null : $user->areaGerencia()?->id;
        $this->filtroEstado = null;
    }

    /** Acota la consulta ya visible por el área (incluye sub-áreas) y el estado elegidos. */
    protected function aplicarFiltrosModal(Builder $query, string $tabla): Builder
    {
        return $query
            ->when($this->filtroArea, function ($q) use ($tabla) {
                $area = Area::find($this->filtroArea);
                $q->whereIn($tabla.'.area_id', $area ? $area->obtenerIdsSubarbol() : [$this->filtroArea]);
            })
            ->when($this->filtroEstado, fn ($q) => $q->where($tabla.'.estado_id', $this->filtroEstado));
    }

    /** Opciones de los selects del modal: sólo las gerencias (sin la raíz), que ya traen sus sectores. */
    protected function opcionesFiltrosModal(): array
    {
        return [
            'areasModal' => Area::whereIn('id', Gerencia::pluck('area_id'))->whereNotNull('area_id')->orderBy('nombre')->get(['id', 'nombre']),
            'estadosModal' => Estado::todosOrdenados()->reject(fn ($e) => $e->nombre === 'borrado'),
        ];
    }
}
