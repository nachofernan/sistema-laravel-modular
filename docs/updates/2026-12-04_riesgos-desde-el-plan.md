# 2026-12-04 — Gestión de Riesgos: asociar y quitar riesgos desde el plan

Decisión en `docs/modulos/gestionriesgos/DECISIONES.md` (D-071). Espejo de D-055 (riesgos desde el objetivo).

## Cambios
- Trait nuevo `Riesgo/Show/Concerns/CambiaPlanesDelRiesgo` (`registrarCambioPlanes()`): las tres ramas
  (borrador / directo / propuesta por elemento) salen de `GestionPlanes::guardar()`, que pasa a usarlo.
  Sin cambio de comportamiento.
- `PlanAccion/Show/RiesgosPlan`: "Asociar riesgo" con buscador y quitar por fila. Cada acción es un cambio
  del riesgo (`proponerPlanes`), con modal de rol. Lista las propuestas pendientes del riesgo que tocan
  este plan. Quitar respeta la regla de Reducir/Mitigar.
- Vista `plan-accion/show/riesgos-plan.blade.php`: botón, quitar, propuestas, modal de búsqueda y de rol.

## Tests
- `RiesgosPlanTest` (grupo `gestionriesgos-planes`).

## Deploy
- Sin migraciones ni permisos nuevos.
