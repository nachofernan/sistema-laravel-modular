# 2026-12-03 — Renombre del módulo Auditoría a Gestión de Riesgos

## Qué
El módulo Auditoría pasa a llamarse **Gestión de Riesgos** en todas las capas. Decisión y motivo en
`docs/DECISIONES.md` (2026-12-03).

| Qué | Antes | Después |
|---|---|---|
| Namespaces y carpetas | `App\…\Auditoria`, `database/*/Auditoria`, `tests/Feature/Auditoria` | `…\GestionRiesgos` |
| Módulo en `modulos` | `Auditoria` | `GestionRiesgos` (carga `routes/gestionriesgos.php`) |
| Conexión, disco, config | `auditoria` | `gestionriesgos` |
| Bases | `auditoria_dev` / `auditoria_testing` | `gestionriesgos_dev` / `gestionriesgos_testing` |
| Env | `DB_*_AUDITORIA`, `AUDITORIA_REVISION_INICIAL` | `DB_*_GESTIONRIESGOS`, `GESTIONRIESGOS_REVISION_INICIAL` |
| URL, rutas, vistas | `/auditoria`, `auditoria.*`, `auditoria.*` | `/gestionriesgos`, `gestionriesgos.*` |
| Permisos y roles | `Auditoria/...` | `GestionRiesgos/...` |
| Comando | `auditoria:instalar` | `gestionriesgos:instalar` |
| Trait de User | `UsuarioAuditoria`, `esAdminAuditoria()`, `areaAuditoria()`, `ROL_AUDITORIA_*` | `UsuarioGestionRiesgos`, `esAdminGestionRiesgos()`, `areaGestionRiesgos()`, `ROL_GESTIONRIESGOS_*` |
| Grupos de tests | `auditoria-<x>` | `gestionriesgos-<x>` |
| Componentes Livewire | `auditoria.panel-riesgos` | `gestion-riesgos.panel-riesgos` (Livewire lo deriva del namespace en kebab-case) |

Quedan igual: el rol **Auditor**, las áreas reales de Auditoría Interna, los rubros de Proveedores y los
usos de «auditoría» como historial de cambios. Se borra `ROLES_RENOMBRADOS` del instalador.

## Pasos para un entorno existente
1. `.env`: `DB_DATABASE_GESTIONRIESGOS` / `DB_USERNAME_GESTIONRIESGOS` / `DB_PASSWORD_GESTIONRIESGOS`
   (y `GESTIONRIESGOS_REVISION_INICIAL` si se usaba la variable vieja).
2. Crear la base y correr `php artisan gestionriesgos:instalar --admin=<id>`.
3. En `usuarios`: borrar el registro `Auditoria` de `modulos` y los roles/permisos `Auditoria/*`.
4. `php artisan optimize:clear`.
