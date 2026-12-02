# 2026-12-02 — Auditoría: reuniones de comité

Decisión: [D-061](../modulos/auditoria/DECISIONES.md) (revierte el descarte de la tabla de comités de D-039).

## Qué cambia para el usuario

- Menú Auditoría › **Reuniones de comité**: listado, alta, edición, baja y ficha de cada reunión
  (N° único y fecha no futura). Lo ven sólo coordinación del comité y admin del módulo.
- Al aprobar (cascada, POST de aprobación, propuesta, Pendientes) y al establecer un cambio o una
  baja como comité, los campos «N° de comité» y «Fecha» pasan a ser un **select de reuniones ya
  cargadas**. Sigue siendo opcional.
- «Cargar / Corregir comité» de una aprobación ya hecha también elige la reunión; ahí es obligatoria.
- El badge «Comité N° X · fecha» de la ficha y de la actividad enlaza a la ficha de la reunión
  (para quien puede verla).
- La ficha de la reunión lista lo que quedó asociado a ella, agrupado por Objetivos / Riesgos /
  Controles / Planes / Tareas, con usuario, fecha, mensaje y link al elemento.
- El rol de comité pasa a llamarse `Auditoria/CoordinacionComite`.

## Código

- Migración `database/migrations/Auditoria/2026_12_02_100000_create_reuniones_comite.php`: tabla
  `reuniones_comite` y `actualizaciones.reunion_comite_id` (FK en la misma base,
  `restrictOnDelete`); se eliminan `comite_numero` y `comite_fecha` (datos de dev, sin migrar).
- `ReunionComite` (modelo, `opciones()` para los selects), `ReunionComitePolicy`,
  `ReunionComiteController`, vistas `resources/views/auditoria/reunion-comite/`.
- `Actualizacion`: el array `comite` pasa de `['numero', 'fecha']` a `['reunion_id']`; los helpers
  (`reglasComite`, `columnasComite`, `registrarComite`, `comiteVigente`, `comiteVigenteDe`)
  concentran el cambio y los llamadores no cambian de firma.
- Permiso `Auditoria/Comites/Gestionar` en `AuditoriaInstalar` (comité y admin); el instalador
  renombra el rol viejo (`ROLES_RENOMBRADOS`).
- `tests:preparar-bases`: la huella suma `AuditoriaInstalar.php` y `UsuarioAuditoria.php` (la base
  mínima de test arma roles y permisos desde ahí; antes un cambio de rol no rearmaba las bases).

## Deploy

1. `php artisan migrate --database=auditoria --path=database/migrations/Auditoria` (o el paso de
   migraciones de `auditoria:instalar`).
2. `php artisan auditoria:instalar --sin-carga` contestando que sí a «permisos y roles» (y que no a
   organigrama / roles iniciales si ya estaban): renombra el rol y suma el permiso.

## Tests

- `ReunionComiteTest` (nuevo, grupo `auditoria-flujo`): ABM para comité y admin, 403 para
  colaborador / responsable primario / auditor, validaciones, no se borra con registros, ficha.
- `ComiteAprobacionTest`, `DobleRolGerenteComiteTest` adaptados al select de reunión.
- `InstalarTest`: rename del rol (nombre viejo y variante con tilde) y conteo de permisos (25).
