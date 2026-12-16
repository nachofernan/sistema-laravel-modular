<?php

namespace App\Livewire\GestionRiesgos\Concerns;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Estado;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Lo común de los listados de Gestión de Riesgos (D-065): búsqueda, estado, gerencia, área
 * (con sub-áreas), responsable y orden por columna con lista blanca. Todo en la URL.
 *
 * La gerencia arranca en la del usuario y la elegida se recuerda en la sesión para los cuatro
 * listados (D-095): pasar de Riesgos a Controles mantiene la gerencia. Quien ve todas las
 * áreas arranca en "Todas". Objetivos deja pasar siempre los PEIS (siempreVisiblesConGerencia()).
 *
 * Los filtros son strings ('' = sin filtro): un select que vuelve a "Todos" manda '', y una
 * propiedad ?int no lo hidrata (ver PanelRiesgos). Cada componente declara `$ordenarPor` con
 * su default, `ORDEN_DEFAULT` y `columnasOrdenables()`, y llama a filtrarComunes() en render().
 * Tests: ListadosTest.
 */
trait FiltraListado
{
    use WithPagination;

    /** Gerencia elegida en los listados, en la sesión; 'todas' = sin filtro. */
    private const SESION_GERENCIA = 'gestionriesgos.listados.gerencia';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filtroEstado = '';

    #[Url(except: '')]
    public string $filtroGerencia = '';

    #[Url(except: '')]
    public string $filtroArea = '';

    #[Url(except: true)]
    public bool $mostrarHijos = true;

    #[Url(except: '')]
    public string $filtroResponsable = '';

    #[Url(except: 'asc')]
    public string $direccion = 'asc';

    /** Columnas por las que se puede ordenar: lo que no esté acá se ignora (viene de la URL). */
    abstract protected function columnasOrdenables(): array;

    /** Filtros propios del componente, que limpiarFiltros() también resetea. */
    protected function filtrosPropios(): array
    {
        return [];
    }

    /**
     * Gerencia inicial (D-095): la de la URL si viene (un link compartido manda), si no la
     * última elegida en la sesión, y si no la del usuario ("Todas" para quien ve todo).
     * Hook de Livewire para traits: corre en el mount del componente.
     * Tests: el_listado_arranca_en_la_gerencia_del_usuario, la_gerencia_elegida_se_recuerda_entre_listados.
     */
    public function mountFiltraListado(): void
    {
        if (request()->query->has('filtroGerencia')) {
            $this->recordarGerencia();

            return;
        }

        $recordada = session(self::SESION_GERENCIA);
        if ($recordada !== null) {
            $this->filtroGerencia = $recordada === 'todas' ? '' : $recordada;

            return;
        }

        $user = Auth::user();
        $this->filtroGerencia = $user->veTodasLasAreas() ? '' : (string) ($user->areaGerencia()?->id ?? '');
    }

    private function recordarGerencia(): void
    {
        session([self::SESION_GERENCIA => $this->filtroGerencia === '' ? 'todas' : $this->filtroGerencia]);
    }

    public function updated(string $propiedad): void
    {
        if ($propiedad !== 'ordenarPor' && $propiedad !== 'direccion') {
            $this->resetPage();
        }
        if ($propiedad === 'filtroGerencia') {
            $this->recordarGerencia();
        }
    }

    public function ordenar(string $columna): void
    {
        if (! in_array($columna, $this->columnasOrdenables(), true)) {
            return;
        }
        if ($this->ordenarPor === $columna) {
            $this->direccion = $this->direccion === 'asc' ? 'desc' : 'asc';
        } else {
            $this->ordenarPor = $columna;
            $this->direccion = 'asc';
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'filtroEstado', 'filtroGerencia', 'filtroArea', 'mostrarHijos', 'filtroResponsable', 'ordenarPor', 'direccion', ...$this->filtrosPropios()]);
        $this->resetPage();
        // Limpiar es ver todo: también queda recordado.
        $this->recordarGerencia();
    }

    /** La columna de orden vigente, si está en la lista blanca; si no, la de por defecto. */
    protected function columnaOrden(): string
    {
        return in_array($this->ordenarPor, $this->columnasOrdenables(), true) ? $this->ordenarPor : self::ORDEN_DEFAULT;
    }

    protected function direccionOrden(): string
    {
        return $this->direccion === 'desc' ? 'desc' : 'asc';
    }

    /**
     * Búsqueda por nombre, estado, gerencia, área y responsable sobre la tabla `$tabla`.
     * Los ids de áreas salen del árbol en memoria (base usuarios): whereIn, sin join cross-base.
     */
    protected function filtrarComunes(Builder $query, string $tabla, bool $conEstado = true): Builder
    {
        if ($this->search !== '') {
            $query->where("{$tabla}.nombre", 'like', '%'.$this->search.'%');
        }
        if ($conEstado && $this->filtroEstado !== '') {
            $query->where("{$tabla}.estado_id", (int) $this->filtroEstado);
        }
        if ($this->filtroGerencia !== '' && $gerencia = Area::find($this->filtroGerencia)) {
            $query->where(function (Builder $q) use ($tabla, $gerencia) {
                $q->whereIn("{$tabla}.area_id", $gerencia->obtenerIdsSubarbol());
                $this->siempreVisiblesConGerencia($q, $tabla);
            });
        }
        if ($this->filtroArea !== '' && $area = Area::find($this->filtroArea)) {
            $query->whereIn("{$tabla}.area_id", $this->mostrarHijos ? $area->obtenerIdsSubarbol() : [$area->id]);
        }
        if ($this->filtroResponsable !== '') {
            $this->filtrarPorResponsable($query, $tabla, (int) $this->filtroResponsable);
        }

        return $query;
    }

    /** Lo que el filtro de gerencia deja pasar igual (un orWhere); Objetivos suma los PEIS (D-095). */
    protected function siempreVisiblesConGerencia(Builder $query, string $tabla): void {}

    /** El responsable es `user_id`; el listado de riesgos lo redefine (D-077). */
    protected function filtrarPorResponsable(Builder $query, string $tabla, int $userId): void
    {
        $query->where("{$tabla}.user_id", $userId);
    }

    /**
     * Opciones de los selects comunes. Responsables: sólo quienes figuran en `$modelo`, para no
     * listar a toda la plataforma.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelo
     */
    protected function opcionesComunes(string $modelo): array
    {
        $idsGerencias = Gerencia::pluck('area_id');

        return [
            'estados' => Estado::todosOrdenados(),
            'gerencias' => Area::whereIn('id', $idsGerencias)->orderBy('nombre')->get(['id', 'nombre']),
            'areas' => Area::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => User::whereIn('id', $modelo::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
                ->orderBy('realname')->get(['id', 'realname']),
            'hayFiltros' => $this->hayFiltros(),
        ];
    }

    private function hayFiltros(): bool
    {
        return collect(['search', 'filtroEstado', 'filtroGerencia', 'filtroArea', 'filtroResponsable', ...$this->filtrosPropios()])
            ->contains(fn ($p) => ! in_array($this->$p, ['', [], false, null], true));
    }

    /** Gerencia de cada área de la página, resuelta una vez por área (sube por el árbol). */
    protected function gerenciasDe(Collection $elementos): array
    {
        return $elementos->pluck('area')->filter()->unique('id')
            ->mapWithKeys(fn ($area) => [$area->id => $area->gerencia()?->nombre])->all();
    }
}
