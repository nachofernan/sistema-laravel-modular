# 2026-10-21 — Versiones de archivos, límite de ingreso a planta y vencimientos en el panel (Seguimiento de OC)

Pedido de Producción para cerrar el módulo. Decisión en `docs/DECISIONES.md` (2026-10-21). Tres commits, uno por etapa.

## 1. Versiones de archivos
- `OrdenCompra`: colecciones sin `singleFile()` (`colecciones()` las lista). Los tres pares `reemplazar*/quitar*` pasaron a uno solo:
  `subirVersion(coleccion, pdf)` y `quitarVersionActual(coleccion)`. Nuevos `archivoActual`, `versionesAnteriores` y `quienSubio` (una sola
  consulta de usuarios por OC). `archivo()`, `okArchivo()` y `adjunto()` quedan como atajos de la versión actual.
- `tramosDeLegales()` ya no devuelve el PDF de cada paso, sino su colección (`ok_legales` en el tercero).
- Ruta `seguimientooc.ordenes-compra.version` + `OrdenCompraController::version` (control de área y de que el archivo sea de esa OC).
- Componente `x-seguimientooc.versiones`; se borró el parcial `_ok-pdf`. Modales: «Versión actual: …» y «Quitar esta versión».
- Historial: etiquetas que faltaban para los PDF de los dos primeros pasos de Legales.
- Tests: `ArchivoTest` (dos versiones, quitar la actual, ruta de versión) y ajustes en `OkArchivoTest`.

## 2. Límite de ingreso a planta
- Migración `2026_10_21_000001_agregar_limite_ingreso_planta_a_ordenes_compra` (`fecha_limite_ingreso_planta`, date, nullable).
- `$fillable`, `$casts`, etiqueta del historial, factory y seeder de ejemplo.
- `Show\OkAreas`: campo en el modal de RRHH; la caja de RRHH muestra «Ingreso hasta …». Las cajas de los OK ya no dicen «OK».
- Test: `el_modal_de_rrhh_guarda_el_limite_de_ingreso_y_queda_en_el_historial` (y dos ajustes por el «OK» que se sacó).

## 3. Panel de servicios
- `OrdenCompra::diasParaLimiteDeIngreso` y `diasParaDevolucionReparo`.
- `Index\Search`: `orden` (urgencia / ingreso / reparo), filtros `ingreso` y `reparo` (por vencer / vencidas), todos en la URL.
- Vistas: columnas Ingreso a planta y Devolución reparo; la sede pasa debajo del proveedor; selector «Ordenar por».
- Tests en `PanelTest`: días desde hoy, orden por cada fecha, filtros (con la regla SQL contra la del modelo) y valores inválidos en la URL.

Para producción: correr `php artisan migrate --database=seguimientooc --path=database/migrations/SeguimientoOC`.
