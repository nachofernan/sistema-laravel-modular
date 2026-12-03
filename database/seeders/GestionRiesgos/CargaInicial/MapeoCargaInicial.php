<?php

namespace Database\Seeders\GestionRiesgos\CargaInicial;

use Database\Seeders\GestionRiesgos\OrganigramaSeeder;
use RuntimeException;

/**
 * Registro central de la carga inicial sobre los datos reales de plataforma: traduce el código de
 * área y el apellido que trae cada CSV (Excel de auditoría) al id real de usuarios.areas y
 * usuarios.users. Los ids salen de la base productiva (la de dev es copia); las áreas nuevas del
 * organigrama (OrganigramaSeeder) se resuelven por nombre porque su id lo define la instalación.
 * También guarda los mapeos csv-id → id real que cada seeder va resolviendo en runtime.
 * Mapeo revisado con el usuario el 2026-12-01.
 */
class MapeoCargaInicial
{
    /** Código de área del Excel → id de usuarios.areas, o nombre de un área que crea OrganigramaSeeder. */
    public const AREAS = [
        'PRO' => 38,        // Gerencia de Producción
        'GAL' => 14,        // Gerencia de Asuntos Legales
        'GAYF' => 23,       // Gerencia de Administración y Finanzas
        'GAYFFT' => 32,     // Área Tesorería
        'GAYFFI' => 30,     // Área Impuestos
        'GAYFFC' => 31,     // Área Contable
        'GAYFFP' => 27,     // Área Presupuesto (en el organigrama cuelga de Coord. Administrativa)
        'GAYFS' => 34,      // Coordinación General de Sistemas
        'GAYFAC' => 25,     // Área Suministros y Contrataciones
        'GAYFACP' => 26,    // Área Cuentas a Pagar
        'GAYFACE' => 24,    // Comercio Exterior: no existe, va a Coordinación Administrativa
        'GAYFAA' => 28,     // Área Servicios Generales y Automotores
        'RRHH' => 7,        // Coordinación de Recursos Humanos
        'OYM' => 6,         // Organización y Métodos
        'MASH' => 9,        // Gerencia de Seg, Hig, MedAmb y Nuevos Proyectos
        'MASHS' => 12,      // Área Seguridad e Higiene y Planificación
        'MASHMA' => 10,     // Área Medio Ambiente
        'PRE' => 5,         // Prensa
        'CYD' => 19,        // Gerencia de Comercialización y Despacho
        'CYDC' => 22,       // Área Combustible
        'CYDE' => 20,       // Área Economía Energética
        'CYDS' => 19,       // SMEC: no existe como área, va a la gerencia
        'CYDG' => 19,       // COG: no existe como área, va a la gerencia
        'FC' => OrganigramaSeeder::AREA_COORDINACION_AUDITORIA,  // Fortalecimiento Institucional → la coordinación (id 3)
        'UAI' => OrganigramaSeeder::UNIDAD_AUDITORIA_INTERNA,
        // Riesgos Estratégicos no es un área: es el comité. Sus riesgos van a la unidad que los gestiona.
        'RE' => OrganigramaSeeder::UNIDAD_INTEGRIDAD,
    ];

    /** Apellido del Excel → id de usuarios.users (resuelve homónimos: Grassi, Martin, Torres, Uva). */
    public const USUARIOS = [
        'Aieta' => 5,
        'Aversa' => 27,
        'Berri' => 53,
        'Biasi' => 56,
        'Castiglioni' => 93,
        'Doncheff' => 135,
        'Fasano' => 151,
        'Grassi' => 211,        // Marcelo José (Gerencia de Producción)
        'Langus' => 235,
        'Martin' => 279,        // María Alejandra (Asuntos Legales)
        'Mercapidez' => 296,
        'Munafo' => 310,
        'Nicolini' => 318,
        'Pasquale' => 345,
        'Piris' => 354,         // Piris Canela
        'Stefanelli' => 427,
        'Torres' => 442,        // Paula Lorena (Seg, Hig y MedAmb)
        'Uva' => 447,           // María Verónica (Seg, Hig y MedAmb)
    ];

    /**
     * Correcciones de datos del Excel (ver docs/reconstruccion.md): "ALE" es un typo de "GAL".
     */
    public const CORRECCIONES_CODIGO_AREA = [
        'ALE' => 'GAL',
    ];

    /**
     * "MErcapidez" es un typo. Zuliani preside el comité pero no usa el sistema: lo que figura a
     * su nombre (Riesgos Estratégicos) queda a cargo de Munafó, que arma lo del comité.
     */
    public const CORRECCIONES_APELLIDO = [
        'MErcapidez' => 'Mercapidez',
        'Zuliani' => 'Munafo',
    ];

    /** @var array<string, int> código de área → id real (cache de las resueltas por nombre) */
    public static array $areaIdPorCodigo = [];

    /** @var array<int, int> id numérico de TipoRiesgos.csv → id real */
    public static array $tipoRiesgoIdPorCsvId = [];

    /** @var array<int, int> id de Riesgos.csv → id real */
    public static array $riesgoIdPorCsvId = [];

    /** @var array<int, int> id de PlanesAccion.csv → id real */
    public static array $planAccionIdPorCsvId = [];

    /** @var array<int, int> id de Tareas.csv → id real */
    public static array $tareaIdPorCsvId = [];

    /** @var array<int, int> id de PeisItems.csv → id del objetivo PEIS creado */
    public static array $peisIdPorCsvId = [];

    /** @var array<string, int> nombre de estado → id */
    public static array $estadoIdPorNombre = [];

    public static function area(string $codigo): int
    {
        $codigo = self::CORRECCIONES_CODIGO_AREA[$codigo] ?? $codigo;

        if (! isset(self::AREAS[$codigo])) {
            throw new RuntimeException("Área sin mapear: {$codigo}");
        }

        return self::$areaIdPorCodigo[$codigo] ??= is_int(self::AREAS[$codigo])
            ? self::AREAS[$codigo]
            : OrganigramaSeeder::idDe(self::AREAS[$codigo]);
    }

    public static function usuario(string $apellido): int
    {
        $apellido = self::CORRECCIONES_APELLIDO[$apellido] ?? $apellido;

        return self::USUARIOS[$apellido]
            ?? throw new RuntimeException("Usuario sin mapear: {$apellido}");
    }

    public static function estado(string $nombre): int
    {
        return self::$estadoIdPorNombre[$nombre]
            ?? throw new RuntimeException("Estado sin mapear: {$nombre}");
    }
}
