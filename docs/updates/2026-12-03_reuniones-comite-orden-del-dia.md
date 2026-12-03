# 2026-12-03 — Gestión de Riesgos: reuniones de comité con orden del día

Decisión: [D-070](../modulos/gestionriesgos/DECISIONES.md).

## Qué cambia para el usuario

- **Reuniones de comité** la ve cualquier usuario del módulo (antes, solo comité y admin). Cargar,
  editar y borrar sigue siendo de la coordinación del comité.
- Una reunión se puede **programar a futuro**.
- **Listado**: la próxima reunión destacada arriba, con cuántos temas tiene para tratar (altas,
  cambios, bajas); abajo el historial, con lo resuelto en cada una.
- **Ficha**: cabecera con la fecha, su situación (realizada / es hoy / próxima / programada) y un
  resumen en altas, cambios y bajas. Pestañas Altas / Cambios / Bajas y filtro por tipo, como en
  Pendientes.
  - **Orden del día** (solo la próxima): lo que espera al comité en Pendientes, en solo lectura, con
    vista rápida y **PDF descargable**.
  - **Resuelto en la reunión**: lo aprobado o establecido con esa reunión elegida.
- Al aprobar, establecer o cargar el comité, el select solo ofrece reuniones de **hoy o pasadas**.

## Código

- `App\Services\GestionRiesgos\PendientesService` (nuevo): el armado de Pendientes, extraído de
  `PendienteController` sin cambiar su comportamiento (`paraUsuario()`), más `ordenDelDia()`.
- `ReunionComite`: `scopeRealizadas`, `proxima()`, `esProxima()`, accessor `situacion`,
  `resueltoPorNaturaleza()`; `opciones()` filtra las futuras.
- `Actualizacion`: relación `aprobacionOriginal()` (inversa de `registrosComite`); `reglasComite()`
  pasa a reglas en array, rechaza reuniones futuras y suma el parámetro `obligatoria` (reemplaza el
  `str_replace` que hacía `GestionActualizaciones::registrarComite`).
- `ReunionComiteController`: index/show nuevos, acción `ordenDelDia` (PDF), fecha futura permitida.
  Ruta `gestionriesgos.reuniones-comite.orden-del-dia`.
- `ReunionComitePolicy::viewAny/view` y el menú (`config/sidebar.php`) pasan a
  `GestionRiesgos/Riesgos/Ver`.
- Vistas: `reunion-comite/index`, `show`, `partials/fila` (nuevo), `orden-del-dia-pdf` (nuevo);
  `partials/form` sin `max` en la fecha.

## Deploy

Sin migraciones ni permisos nuevos. Si la config está cacheada, `php artisan config:clear` para que
el menú tome el permiso nuevo.

## Tests

- `ReunionComiteTest`: ver sin gestionar (tabla por rol), sin rol del módulo 403, reunión futura,
  select y regla de aprobación, clasificación de lo resuelto, comité corregido, orden del día de la
  próxima, PDF solo de la próxima.
- `ComiteAprobacionTest::la_ficha_y_la_actividad_muestran_el_comite`: el gerente ahora sí ve el link
  a la ficha de la reunión.
