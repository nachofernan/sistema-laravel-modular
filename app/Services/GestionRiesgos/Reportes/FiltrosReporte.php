<?php

namespace App\Services\GestionRiesgos\Reportes;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Filtros comunes a todos los reportes del panel. Los arma el componente
 * PanelRiesgos desde sus propiedades y ReporteController desde el query string,
 * para que la pantalla y el Excel muestren exactamente lo mismo.
 *
 * El alcance (D-086) es qué porción de la empresa se mira: el área propia y lo que
 * cuelga de ella, la gerencia entera del usuario o toda la empresa (opcionalmente
 * acotada a una gerencia). Lo elige cualquiera: el panel sólo muestra aprobado y
 * validado, que ya es público en los listados.
 */
final class FiltrosReporte
{
    public const ALCANCES = ['area' => 'Mi área', 'gerencia' => 'Mi gerencia', 'empresa' => 'Toda la empresa'];

    public readonly Carbon $desde;

    public readonly Carbon $hasta;

    /**
     * @param  ?string  $alcance  Clave de ALCANCES; null = el de defecto del usuario (alcancePorDefecto()).
     * @param  ?int  $gerenciaId  area_id de una gerencia; sólo acota con alcance "empresa".
     */
    public function __construct(
        public readonly bool $soloAprobados = true,
        public readonly ?int $tipoId = null,
        public readonly ?string $respuesta = null,
        ?Carbon $desde = null,
        ?Carbon $hasta = null,
        public readonly ?string $alcance = null,
        public readonly ?int $gerenciaId = null,
    ) {
        $this->desde = ($desde ?? today()->subMonths(3))->copy()->startOfDay();
        $this->hasta = ($hasta ?? today())->copy()->endOfDay();
    }

    /**
     * Desde el array de parámetros que viaja en la URL de descarga (o desde las
     * propiedades del componente). Los strings vacíos son "sin filtro"; un alcance
     * desconocido o una gerencia que no es gerencia (URL manipulada) se descartan.
     * Test: un_alcance_o_una_gerencia_invalidos_caen_al_alcance_por_defecto.
     */
    public static function desdeArray(array $datos): self
    {
        $fecha = fn ($v) => filled($v) ? Carbon::parse($v) : null;
        $alcance = $datos['alcance'] ?? null;
        $gerenciaId = filled($datos['gerencia'] ?? null) ? (int) $datos['gerencia'] : null;

        return new self(
            soloAprobados: filter_var($datos['soloAprobados'] ?? true, FILTER_VALIDATE_BOOL),
            tipoId: filled($datos['tipo'] ?? null) ? (int) $datos['tipo'] : null,
            respuesta: filled($datos['respuesta'] ?? null) ? $datos['respuesta'] : null,
            desde: $fecha($datos['desde'] ?? null),
            hasta: $fecha($datos['hasta'] ?? null),
            alcance: array_key_exists((string) $alcance, self::ALCANCES) ? $alcance : null,
            gerenciaId: $gerenciaId && Gerencia::where('area_id', $gerenciaId)->exists() ? $gerenciaId : null,
        );
    }

    public function aArray(): array
    {
        return [
            'soloAprobados' => $this->soloAprobados ? 1 : 0,
            'tipo' => $this->tipoId,
            'respuesta' => $this->respuesta,
            'desde' => $this->desde->toDateString(),
            'hasta' => $this->hasta->toDateString(),
            'alcance' => $this->alcance,
            'gerencia' => $this->gerenciaId,
        ];
    }

    /** Con qué alcance arranca el panel: quien ve todas las áreas, la empresa; el resto, su gerencia. */
    public static function alcancePorDefecto(User $user): string
    {
        return $user->veTodasLasAreas() ? 'empresa' : 'gerencia';
    }

    /** El alcance efectivo para el usuario (el elegido, o el de defecto). */
    public function alcancePara(User $user): string
    {
        return $this->alcance ?? self::alcancePorDefecto($user);
    }

    /**
     * IDs de las áreas que entran al panel según el alcance; null = todas. Única fuente
     * del recorte: la usan los reportes y el Resumen.
     *  - area: el área del usuario y lo que cuelga de ella.
     *  - gerencia: la gerencia del usuario (Area::gerencia()) entera.
     *  - empresa: todo, o el subárbol de la gerencia elegida.
     * Usuario sin área: "area" y "gerencia" no traen nada.
     * Tests: el_alcance_recorta_el_panel_segun_lo_elegido, un_usuario_sin_area_solo_ve_algo_con_alcance_empresa.
     */
    public function idsAreas(User $user): ?array
    {
        return match ($this->alcancePara($user)) {
            'area' => $user->idsSubarbolPropio(),
            'gerencia' => $user->areaGerencia()?->obtenerIdsSubarbol() ?? [],
            default => $this->gerenciaId ? (Area::find($this->gerenciaId)?->obtenerIdsSubarbol() ?? []) : null,
        };
    }
}
