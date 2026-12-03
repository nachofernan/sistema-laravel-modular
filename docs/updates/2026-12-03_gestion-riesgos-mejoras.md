# 2026-12-03 — Gestión de Riesgos: fecha de tarea, nombre real, cambio de área y listados

Cuatro cambios, uno por commit. Decisiones en `docs/modulos/gestionriesgos/DECISIONES.md`.

## 1. La tarea tiene fecha obligatoria (D-062)
- Revisión inicial: `sin_fecha` pasa de advertencia a **error** (bloquea la firma).
- Fecha `required` en alta, edición en borrador, alta desde el plan, propuesta desde la ficha (salvo
  propuesta de fecha pendiente) y endpoint de actualizaciones de la tarea.
- La columna sigue nullable por la carga inicial.

## 2. Nombre real del usuario (D-063)
- Todo el módulo muestra y graba `users.realname` (antes `name`, null en muchos usuarios).
- Bug corregido: con `name` null, `activated_by` quedaba null y una propuesta aplicada seguía
  figurando como pendiente.
- Migración de datos `2026_12_03_100000_nombres_reales_en_actualizaciones` (irreversible): completa
  los `activated_by` vacíos y reescribe los nombres grabados en `activated_by` y en los mensajes
  «Validado/Aprobado/Rechazado por …».

## 3. Cambio de área y gerencia por propuesta (D-064)
- Componente `CambioArea` (bloque «Área y gerencia» en las cinco pantallas de detalle): propone
  `area_id` y responsable hacia cualquier área. Valida el responsable primario de origen y aprueba el
  comité; quien igual lo aplicaría lo cambia en el acto.
- `diffLegible()` y el modal de actividad muestran área y responsable por nombre.
- D-066 (ajuste): a otra gerencia se manda a la gerencia (no a sus sectores) y el responsable pasa a
  ser su gerente; dentro de la gerencia se elige área y responsable.

## 4. Listados (D-065)
- Trait `App\Livewire\GestionRiesgos\Concerns\FiltraListado` y componentes Blade
  `filtros-listado`, `filtro-segmentado`, `th-orden`, `celda-responsable`, `celda-vinculos`.
- Sin filtro de área por defecto; filtros de gerencia y responsable; filtros propios por listado;
  orden con lista blanca; total real.

## Deploy
- Migrar con `--path=database/migrations/GestionRiesgos/2026_12_03_100000_nombres_reales_en_actualizaciones.php`.
