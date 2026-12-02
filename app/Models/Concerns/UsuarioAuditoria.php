<?php

namespace App\Models\Concerns;

use App\Models\Auditoria\Area;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que el módulo Auditoría necesita saber de un usuario de plataforma: en qué calidad actúa
 * (roles Auditoria/*) y sobre qué áreas (su area_id y el subárbol que cuelga de ella).
 *
 * Los permisos (Auditoria/<Recurso>/<Accion>) dicen QUÉ acción puede hacer; estos métodos dicen
 * DÓNDE y en qué CALIDAD (D-052: lo que hace como comité no agranda lo que hace como responsable
 * primario). Las Policies combinan las dos cosas.
 *
 * "Sin área" ya no es superusuario (en plataforma la mitad de los usuarios no tiene área): el
 * alcance total es del rol Auditoria/Admin o del superadmin de plataforma.
 * Tests: UsuarioAuditoriaTest.
 */
trait UsuarioAuditoria
{
    public const ROL_AUDITORIA_ACCESO = 'Auditoria/Acceso';

    public const ROL_AUDITORIA_COLABORADOR = 'Auditoria/Colaborador';

    public const ROL_AUDITORIA_RESPONSABLE_PRIMARIO = 'Auditoria/ResponsablePrimario';

    /** Coordinación del comité (D-061). Nombres anteriores en AuditoriaInstalar::ROLES_RENOMBRADOS. */
    public const ROL_AUDITORIA_COMITE = 'Auditoria/CoordinacionComite';

    public const ROL_AUDITORIA_AUDITOR = 'Auditoria/Auditor';

    public const ROL_AUDITORIA_ADMIN = 'Auditoria/Admin';

    /** El área propia vista con los recorridos del árbol de Auditoría (no pisa el area() core). */
    public function areaAuditoria(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    /** Alcance total sobre todas las áreas: reemplaza a la vieja regla "sin área = superusuario". */
    public function esAdminAuditoria(): bool
    {
        return $this->hasRole(self::ROL_AUDITORIA_ADMIN) || $this->isSuperAdmin();
    }

    /**
     * Panorama de lectura sin filtro de área (panel, vencimientos, reportes): admin y comité. En
     * el standalone el comité estaba en la raíz del árbol y veía todo por jerarquía; acá está en
     * su área real, así que se dice explícito. No agranda lo que puede ver de cada elemento: eso
     * sigue en las Policies y scopeVisiblePara (el comité no ve borradores ajenos).
     * Tests: el_comite_ve_los_riesgos_de_todas_las_gerencias, el_comite_ve_los_vencimientos_de_cualquier_gerencia.
     */
    public function veTodasLasAreas(): bool
    {
        return $this->esAdminAuditoria() || $this->esComite();
    }

    /** Responsable primario (ex "gerente"), o admin, que cuenta como tal en todo el árbol. */
    public function esResponsablePrimario(): bool
    {
        return $this->tieneRolResponsablePrimario() || $this->esAdminAuditoria();
    }

    /** El rol en sí, sin contar al admin (para distinguir en qué calidad actúa). */
    public function tieneRolResponsablePrimario(): bool
    {
        return $this->hasRole(self::ROL_AUDITORIA_RESPONSABLE_PRIMARIO);
    }

    public function esColaborador(): bool
    {
        return $this->hasRole(self::ROL_AUDITORIA_COLABORADOR);
    }

    public function esComite(): bool
    {
        return $this->hasRole(self::ROL_AUDITORIA_COMITE);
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
        return $this->hasRole(self::ROL_AUDITORIA_AUDITOR);
    }

    /**
     * Regla común del proponer() de las Policies: con el permiso Propuestas/Auditar se propone
     * sobre lo validado o aprobado de cualquier área, nunca sobre un borrador ajeno.
     * Tests: el_auditor_puede_proponer_sobre_lo_validado_y_aprobado_de_otra_gerencia,
     * el_auditor_no_puede_proponer_sobre_un_borrador_de_otra_gerencia.
     */
    public function puedeProponerComoAuditor(?string $estadoEntidad): bool
    {
        return $this->can('Auditoria/Propuestas/Auditar') && in_array($estadoEntidad, ['validado', 'aprobado']);
    }

    /** Gerencia (tope de Auditoría) del usuario, subiendo desde su área propia. */
    public function areaGerencia(): ?Area
    {
        return $this->areaAuditoria?->gerencia();
    }

    /** Su área y las que cuelgan de ella; vacío si no tiene área. */
    public function idsSubarbolPropio(): array
    {
        return $this->areaAuditoria?->obtenerIdsSubarbol() ?? [];
    }

    /**
     * IDs de las áreas que puede elegir al asignar un área a una entidad: la propia y sus
     * descendientes (lo mismo que puedeGestionarArea() uno a uno). Admin: todas. El comité no:
     * crear sigue atado a la jerarquía (D-052).
     */
    public function idsAreasGestionables(): array
    {
        return $this->esAdminAuditoria() ? Area::pluck('id')->all() : $this->idsSubarbolPropio();
    }

    /**
     * Si gestiona una entidad del área dada. Admin: cualquiera. Entidad sin área: cualquiera
     * (el permiso de la acción ya filtra). Usuario sin área: ninguna.
     * Tests: un_usuario_sin_area_no_gestiona_ningun_area, el_admin_de_auditoria_gestiona_todas.
     */
    public function puedeGestionarArea(mixed $areaId): bool
    {
        if ($this->esAdminAuditoria() || ! $areaId) {
            return true;
        }
        if (! $this->areaAuditoria) {
            return false;
        }

        return $this->areaAuditoria->esAncestroOIgual((int) $areaId);
    }
}
