<?php

namespace App\Models\Concerns;

use App\Models\GestionRiesgos\Area;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\Riesgo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que el módulo Gestión de Riesgos necesita saber de un usuario de plataforma: en qué calidad actúa
 * (roles GestionRiesgos/*) y sobre qué áreas (su area_id y el subárbol que cuelga de ella).
 *
 * Los permisos (GestionRiesgos/<Recurso>/<Accion>) dicen QUÉ acción puede hacer; estos métodos dicen
 * DÓNDE y en qué CALIDAD (D-052: lo que hace como comité no agranda lo que hace como responsable
 * primario). Las Policies combinan las dos cosas.
 *
 * "Sin área" ya no es superusuario (en plataforma la mitad de los usuarios no tiene área): el
 * alcance total es del rol GestionRiesgos/Admin o del superadmin de plataforma.
 * Tests: UsuarioGestionRiesgosTest.
 */
trait UsuarioGestionRiesgos
{
    public const ROL_GESTIONRIESGOS_ACCESO = 'GestionRiesgos/Acceso';

    public const ROL_GESTIONRIESGOS_COLABORADOR = 'GestionRiesgos/Colaborador';

    public const ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO = 'GestionRiesgos/ResponsablePrimario';

    /** Coordinación del comité (D-061). */
    public const ROL_GESTIONRIESGOS_COMITE = 'GestionRiesgos/CoordinacionComite';

    public const ROL_GESTIONRIESGOS_AUDITOR = 'GestionRiesgos/Auditor';

    /** Asesor de integridad (D-069): propone planes en riesgos de integridad, no valida ni aprueba. */
    public const ROL_GESTIONRIESGOS_UNIDAD_INTEGRIDAD = 'GestionRiesgos/UnidadDeIntegridad';

    public const ROL_GESTIONRIESGOS_ADMIN = 'GestionRiesgos/Admin';

    /** El área propia vista con los recorridos del árbol de Gestión de Riesgos (no pisa el area() core). */
    public function areaGestionRiesgos(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    /** Alcance total sobre todas las áreas: reemplaza a la vieja regla "sin área = superusuario". */
    public function esAdminGestionRiesgos(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_ADMIN) || $this->isSuperAdmin();
    }

    /**
     * Panorama de lectura sin filtro de área (panel, vencimientos, reportes): admin y comité. En
     * el standalone el comité estaba en la raíz del árbol y veía todo por jerarquía; acá está en
     * su área real, así que se dice explícito. No agranda lo que puede ver de cada elemento: eso
     * sigue en las Policies y scopeVisiblePara (el comité no ve borradores ajenos). El Unidad de
     * Integridad también, para sus planillas (D-069).
     * Tests: el_comite_ve_los_riesgos_de_todas_las_gerencias, el_comite_ve_los_vencimientos_de_cualquier_gerencia,
     * la_unidad_de_integridad_ve_todas_las_areas.
     */
    public function veTodasLasAreas(): bool
    {
        return $this->esAdminGestionRiesgos() || $this->esComite() || $this->esUnidadIntegridad();
    }

    /** Responsable primario (ex "gerente"), o admin, que cuenta como tal en todo el árbol. */
    public function esResponsablePrimario(): bool
    {
        return $this->tieneRolResponsablePrimario() || $this->esAdminGestionRiesgos();
    }

    /** El rol en sí, sin contar al admin (para distinguir en qué calidad actúa). */
    public function tieneRolResponsablePrimario(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO);
    }

    public function esColaborador(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_COLABORADOR);
    }

    public function esComite(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_COMITE);
    }

    /**
     * Comité sin rol de responsable primario: el que sólo ve lo público de las áreas ajenas.
     * Quien tiene los dos roles (D-052) ve además los borradores de su subárbol.
     * Test: con_doble_rol_ve_lo_publico_y_sus_borradores_pero_no_borradores_ajenos.
     */
    public function esSoloComite(): bool
    {
        return $this->esComite() && ! $this->tieneRolResponsablePrimario();
    }

    /**
     * Alcance para operar sobre una entidad del área dada (update, delete, aprobar): la
     * jerarquía de puedeGestionarArea() o, con rol de comité, cualquier área (D-052).
     * Tests: con_doble_rol_aprueba_lo_validado_de_otra_gerencia,
     * con_doble_rol_no_valida_un_borrador_de_otra_gerencia.
     */
    public function puedeOperarEnArea(mixed $areaId): bool
    {
        return $this->esComite() || $this->puedeGestionarArea($areaId);
    }

    /**
     * Si con sus dos roles el resultado difiere y hay que preguntarle en qué calidad actúa:
     * algo aprobado de su subárbol (lo usan EligeRol y RiesgoController::show()).
     */
    public function eligeRolEn(?string $estadoEntidad, mixed $areaId): bool
    {
        return $estadoEntidad === 'aprobado' && $this->esComite() && $this->actuaComoResponsablePrimarioEn($areaId);
    }

    /** Actúa como responsable primario sobre algo del área: tiene el rol y el área cae en su jerarquía. */
    public function actuaComoResponsablePrimarioEn(mixed $areaId): bool
    {
        return $this->tieneRolResponsablePrimario() && $this->puedeGestionarArea($areaId);
    }

    /** Auditor (D-020): ve como un colaborador de su área y propone sobre lo validado/aprobado de cualquiera. */
    public function esAuditor(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_AUDITOR);
    }

    /**
     * Regla común del proponer() de las Policies: con el permiso Propuestas/Auditar se propone
     * sobre lo validado o aprobado de cualquier área, nunca sobre un borrador ajeno.
     * Tests: el_auditor_puede_proponer_sobre_lo_validado_y_aprobado_de_otra_gerencia,
     * el_auditor_no_puede_proponer_sobre_un_borrador_de_otra_gerencia.
     */
    public function puedeProponerComoAuditor(?string $estadoEntidad): bool
    {
        return $this->can('GestionRiesgos/Propuestas/Auditar') && in_array($estadoEntidad, ['validado', 'aprobado']);
    }

    public function esUnidadIntegridad(): bool
    {
        return $this->hasRole(self::ROL_GESTIONRIESGOS_UNIDAD_INTEGRIDAD);
    }

    /**
     * Regla del Unidad de Integridad (D-069), como puedeProponerComoAuditor(): con el permiso
     * Propuestas/Integridad propone sobre un riesgo de integridad (Riesgo::esDeIntegridad()) o un
     * plan asociado a uno, validado o aprobado, de cualquier área. Nunca sobre un borrador ajeno.
     * Sobre el riesgo sólo le abre el bloque de planes (RiesgoPolicy::proponerPlanes()).
     * Tests: la_unidad_propone_un_plan_en_un_riesgo_de_corrupcion_y_lo_valida_el_dueno,
     * la_unidad_no_propone_en_un_riesgo_que_no_es_de_corrupcion,
     * la_unidad_propone_en_un_plan_ajeno_de_un_riesgo_de_corrupcion.
     */
    public function puedeAsesorarEnIntegridad(Model $entidad): bool
    {
        if (! $this->can('GestionRiesgos/Propuestas/Integridad') || ! in_array($entidad->estado?->nombre, ['validado', 'aprobado'])) {
            return false;
        }

        return match (true) {
            $entidad instanceof Riesgo => $entidad->esDeIntegridad(),
            $entidad instanceof PlanAccion => $entidad->riesgos()
                ->whereHas('tipoRiesgo', fn ($q) => $q->where('es_integridad', true))
                ->whereHas('estado', fn ($q) => $q->where('nombre', '!=', 'borrado'))
                ->exists(),
            default => false,
        };
    }

    /** Gerencia (tope de Gestión de Riesgos) del usuario, subiendo desde su área propia. */
    public function areaGerencia(): ?Area
    {
        return $this->areaGestionRiesgos?->gerencia();
    }

    /** Su área y las que cuelgan de ella; vacío si no tiene área. */
    public function idsSubarbolPropio(): array
    {
        return $this->areaGestionRiesgos?->obtenerIdsSubarbol() ?? [];
    }

    /** Áreas cuyos borradores ve (D-090, Area::idsColumnaBorrador()); vacío si no tiene área. */
    public function idsColumnaBorradorPropia(): array
    {
        return $this->areaGestionRiesgos?->idsColumnaBorrador() ?? [];
    }

    /**
     * Si ve un borrador/borrado del área dada (D-090): la columna de su área propia, con tope en
     * la gerencia. Ver no habilita gestionar: eso sigue en puedeGestionarArea(). Admin: cualquiera.
     * Entidad sin área efectiva: cualquiera, como puedeGestionarArea().
     * Tests: la_policy_view_respeta_la_columna_de_borradores,
     * ver_el_borrador_de_la_coordinacion_no_habilita_editarlo.
     */
    public function puedeVerBorradorDeArea(mixed $areaId): bool
    {
        if ($this->esAdminGestionRiesgos() || ! $areaId) {
            return true;
        }

        return in_array((int) $areaId, $this->idsColumnaBorradorPropia(), true);
    }

    /**
     * IDs de las áreas que puede elegir al asignar un área a una entidad: la propia y sus
     * descendientes (lo mismo que puedeGestionarArea() uno a uno). Admin: todas. El comité no:
     * crear sigue atado a la jerarquía (D-052).
     */
    public function idsAreasGestionables(): array
    {
        return $this->esAdminGestionRiesgos() ? Area::pluck('id')->all() : $this->idsSubarbolPropio();
    }

    /**
     * Si gestiona una entidad del área dada. Admin: cualquiera. Entidad sin área: cualquiera
     * (el permiso de la acción ya filtra). Usuario sin área: ninguna.
     * Tests: un_usuario_sin_area_no_gestiona_ningun_area, el_admin_de_gestion_de_riesgos_gestiona_todas.
     */
    public function puedeGestionarArea(mixed $areaId): bool
    {
        if ($this->esAdminGestionRiesgos() || ! $areaId) {
            return true;
        }
        if (! $this->areaGestionRiesgos) {
            return false;
        }

        return $this->areaGestionRiesgos->esAncestroOIgual((int) $areaId);
    }
}
