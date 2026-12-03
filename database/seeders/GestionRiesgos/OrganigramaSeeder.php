<?php

namespace Database\Seeders\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\Gerencia;
use App\Models\User;
use App\Models\Usuarios\TipoArea;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Deja el organigrama real (usuarios.areas) como lo necesita Gestión de Riesgos. Toca la base core
 * `usuarios` —efecto en cascada sobre otros módulos que leen el árbol, como SeguimientoOC—, por
 * eso lo corre sólo `gestionriesgos:instalar` y es idempotente:
 *
 *  1. Tipos de área (Gerencia, Coordinación, Área, Central, Unidad, Sector) y la clasificación de
 *     cada área por regla de nombre, sin pisar un tipo que ya se haya cargado a mano.
 *  2. Coordinación de Auditoría (id 3): nombre real, responsable Mercapidez y sus dos unidades,
 *     con los usuarios movidos a la que les corresponde.
 *  3. Responsables de área (responsable_id) donde el responsable ya es miembro del área.
 *  4. Tope de Gestión de Riesgos (tabla `gerencias` en la base del módulo).
 *
 * Datos revisados con el usuario el 2026-12-01. Test: OrganigramaSeederTest.
 */
class OrganigramaSeeder extends Seeder
{
    public const AREA_COORDINACION_AUDITORIA = 3;

    public const NOMBRE_COORDINACION_AUDITORIA = 'Auditoría Interna, Cumplimiento Normativo y Gestión de Riesgos';

    public const UNIDAD_AUDITORIA_INTERNA = 'Unidad de Auditoría Interna';

    public const UNIDAD_INTEGRIDAD = 'Unidad de Integridad, Transparencia y Gestión de Riesgos';

    public const TIPOS = ['Gerencia', 'Coordinación', 'Área', 'Central', 'Unidad', 'Sector'];

    /** Áreas cuyo nombre no dice qué son: id => tipo (null = sin tipo, ej. órganos de gobierno). */
    public const TIPOS_EXPLICITOS = [
        1 => null,                  // Directorio
        2 => null,                  // Consejo de Vigilancia
        3 => 'Coordinación',        // Auditoría Interna, Cumplimiento Normativo y Gestión de Riesgos
        5 => 'Coordinación',        // Prensa
        6 => 'Coordinación',        // Organización y Métodos
        8 => 'Área',                // Liquidación de Haberes
        13 => 'Área',               // Nuevos Proyectos de Inversión
        17 => 'Área',               // Mesa de Entrada
        18 => 'Área',               // Secretaría General de Directorio
    ];

    /** Unidades hijas de la coordinación de Auditoría: nombre => [ids de usuarios que se mueven ahí]. */
    public const UNIDADES_AUDITORIA = [
        self::UNIDAD_AUDITORIA_INTERNA => [93, 45, 40],     // Castiglioni, Bayón, Barbarulo
        self::UNIDAD_INTEGRIDAD => [310, 118],              // Munafó, Cufré
    ];

    /** Área => responsable (users.id). Sólo se asigna si el responsable es miembro del área. */
    public const RESPONSABLES = [
        3 => 296,       // Mercapidez
        5 => 27,        // Aversa
        6 => 427,       // Stefanelli
        7 => 345,       // Pasquale
        9 => 151,       // Fasano
        14 => 235,      // Langus
        19 => 135,      // Doncheff
        23 => 354,      // Piris
        34 => 5,        // Aieta
        38 => 211,      // Grassi
        self::UNIDAD_AUDITORIA_INTERNA => 93,   // Castiglioni
        self::UNIDAD_INTEGRIDAD => 310,         // Munafó
    ];

    /**
     * Tope de Gestión de Riesgos: las gerencias más las coordinaciones que validan sus propios riesgos.
     * Las dos unidades de Auditoría no son tope: las valida Mercapidez desde la coordinación.
     */
    public const GERENCIAS_GESTIONRIESGOS = [19, 38, 14, 23, 9, 7, 6, 5, self::AREA_COORDINACION_AUDITORIA];

    public function run(): void
    {
        $this->tiposDeArea();
        $this->coordinacionDeAuditoria();
        $this->responsables();
        $this->gerencias();
    }

    /** Id de un área por id o por nombre (las que crea este seeder). */
    public static function idDe(int|string $area): int
    {
        if (is_int($area)) {
            return $area;
        }

        return Area::where('nombre', $area)->value('id')
            ?? throw new RuntimeException("No existe el área «{$area}»: corré primero el paso de organigrama.");
    }

    private function tiposDeArea(): void
    {
        $tipos = collect(self::TIPOS)->mapWithKeys(fn ($nombre, $orden) => [
            $nombre => TipoArea::firstOrCreate(['nombre' => $nombre], ['orden' => $orden])->id,
        ]);

        foreach (Area::with('padre')->whereNull('tipo_area_id')->get() as $area) {
            $tipo = array_key_exists($area->id, self::TIPOS_EXPLICITOS)
                ? self::TIPOS_EXPLICITOS[$area->id]
                : $this->tipoPorNombre($area);

            if ($tipo) {
                $area->update(['tipo_area_id' => $tipos[$tipo]]);
            }
        }
    }

    private function tipoPorNombre(Area $area): ?string
    {
        foreach (['Gerencia', 'Coordinación', 'Área', 'Central', 'Unidad'] as $prefijo) {
            if (Str::startsWith($area->nombre, $prefijo)) {
                return $prefijo;
            }
        }

        // Lo que cuelga de una central (Operaciones, Almacenes, …) es un sector de esa planta.
        return Str::startsWith((string) $area->padre?->nombre, 'Central') ? 'Sector' : null;
    }

    private function coordinacionDeAuditoria(): void
    {
        $coordinacion = Area::findOrFail(self::AREA_COORDINACION_AUDITORIA);
        $coordinacion->update(['nombre' => self::NOMBRE_COORDINACION_AUDITORIA]);

        $unidad = TipoArea::where('nombre', 'Unidad')->value('id');

        foreach (self::UNIDADES_AUDITORIA as $nombre => $usuarios) {
            $area = Area::firstOrCreate(
                ['nombre' => $nombre],
                ['area_id' => $coordinacion->id, 'tipo_area_id' => $unidad],
            );

            // Uno por uno (no update masivo) para que el cambio quede en el activity log del usuario.
            User::whereIn('id', $usuarios)->get()->each->update(['area_id' => $area->id]);
        }
    }

    private function responsables(): void
    {
        foreach (self::RESPONSABLES as $area => $usuario) {
            $areaId = self::idDe($area);

            if (User::whereKey($usuario)->where('area_id', $areaId)->exists()) {
                Area::whereKey($areaId)->update(['responsable_id' => $usuario]);
            }
        }
    }

    private function gerencias(): void
    {
        foreach (self::GERENCIAS_GESTIONRIESGOS as $area) {
            Gerencia::firstOrCreate(['area_id' => self::idDe($area)]);
        }
    }
}
