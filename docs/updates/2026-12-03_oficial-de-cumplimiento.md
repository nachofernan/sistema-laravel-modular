# 2026-12-03 — Gestión de Riesgos: Oficial de Cumplimiento y cambio de gerencia validado por el destino

Tres etapas, separables por commit. Decisiones en `docs/modulos/gestionriesgos/DECISIONES.md` (D-068, D-069).

## 1. `admite_peis` pasa a `es_integridad`
- Migración `2026_12_03_110000_tipos_riesgo_es_integridad` (`renameColumn`, reversible).
- `Riesgo::admitePeis()` → `Riesgo::esDeIntegridad()`. Mismo comportamiento en los PEIS (D-054).

## 2. Un cambio a otra gerencia lo valida el destino (D-068)
- `Actualizacion::esOtraGerencia()`, `areaDestinoOtraGerencia()`, `areaQueValida()` y `propuestasEn()`.
- `ActualizacionPolicy::validar()`/`rechazar()` usan `areaQueValida()`.
- `estadoInicialParaCambio()` recibe el área de destino: el responsable primario de origen ya no lo
  aplica en el acto; nace en borrador.
- `PendienteController` y el contador de pendientes del Panel usan `propuestasEn()` (el Panel pasa a
  contar sólo propuestas, como Pendientes).
- `CambioArea` pisa `estadoParaActualizacion()` para que el modal diga «propuesta» o «directo» según el destino.

## 3. Rol `GestionRiesgos/OficialDeCumplimiento` (D-069)
- Permisos: `Planes/Editar`, `Tareas/Editar`, `Propuestas/Integridad` (nuevo).
- `User::esOficialCumplimiento()`, `User::puedeAsesorarEnIntegridad()`; `veTodasLasAreas()` lo incluye.
- `RiesgoPolicy::proponerPlanes()` (la usa `GestionPlanes`); `PlanAccionPolicy::proponer()` y
  `crearTarea()` suman al oficial.
- `GestionTareas::guardarNuevaTarea()`: sin `update` sobre el plan, la tarea nace en borrador y el
  vínculo va como propuesta «agregar».
- Conversación: autor «Oficial de cumplimiento».
- `RolesInicialesSeeder`: Munafó (310) y Cufré (118) pasan a `OficialDeCumplimiento`.
- `UserFactory::oficialCumplimiento()`. Tests: `OficialCumplimientoTest`, casos nuevos en `CambioAreaTest`.

## Deploy
- `php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos/2026_12_03_110000_tipos_riesgo_es_integridad.php`
- Crear el permiso y el rol: `php artisan gestionriesgos:instalar` aceptando sólo «permisos y roles»
  (o crearlos desde Usuarios › Módulos).
- Asignar `OficialDeCumplimiento` a Munafó y Cufré y **sacarles `CoordinacionComite`** desde Usuarios
  (el seeder sólo suma roles).
