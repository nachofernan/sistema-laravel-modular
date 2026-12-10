# 2026-12-10 — Gestión de Riesgos: alcance del panel y pestaña Tablero

Cierra el punto 10 de la tanda del 2026-12-09, el "Panel de Resumen interactivo". Las decisiones
están en `docs/modulos/gestionriesgos/DECISIONES.md` (D-086 y D-087). La dependencia nueva está en
`docs/DECISIONES.md` (2026-12-10).

## Paso 1 — Alcance (D-086)
- **`FiltrosReporte`** suma `alcance` (`area|gerencia|empresa`) y `gerenciaId`.
  - `desdeArray()` descarta un alcance desconocido o un área que no es gerencia.
  - `alcancePorDefecto()` devuelve `gerencia`, o `empresa` si el usuario `veTodasLasAreas()`.
  - `idsAreas(User)` es la única fuente del recorte (null = todas).
- **`Reporte::consultaRiesgos()` y `consultaPlanes()`** usan `idsAreas()` en vez de
  `scopeDeCascadaArea` / `idsAreasGestionables`, que no se tocaron.
- **`PanelRiesgos`:**
  - `#[Url] $alcance` y `$gerencia`, normalizados en `mount()`;
  - elegir una gerencia pasa a "empresa", y cambiar de alcance suelta la gerencia;
  - `descripcionAlcance` arma el subtítulo "Mirando: …".
- **Vista:** selector "Ver" (`x-gestionriesgos.filtro-segmentado`) y select de gerencia.
- **`ReporteController`:** valida `gerencia`. Alcance y gerencia viajan en la URL del Excel.

## Paso 2 — Chart.js
- `npm i chart.js`. Antes se probó `apexcharts` y se desinstaló por su licencia (ver D-087).
- `resources/js/graficos.js`: componente Alpine `grafico(spec)`, con import dinámico de Chart.js.
  - Hace donas, barras (apiladas u horizontales) y líneas.
  - Los tooltips usan formato `es-AR`; en las donas muestran también el porcentaje.
  - `alClic` hace `$wire.set(propiedad, valor)`.
- `app.js` lo registra en `alpine:init`.
- `<x-gestionriesgos.grafico titulo :spec alto ayuda>`:
  - tarjeta con el aviso "Sin datos para este alcance" cuando no hay nada que graficar;
  - `wire:key` con el hash de título y especificación, así el gráfico se rearma al cambiar los datos;
  - `wire:ignore` sobre el canvas.

## Paso 3 — Tablero (D-087)
- **`ReporteTablero`** devuelve:
  - `kpis`;
  - `riesgos`: inherente, residual, porGerencia, porTipo, porDimension y porRespuesta;
  - `controles`: total, clasificacion, efectividadPorGerencia y criticosSinControl;
  - `planes`: situacion, avancePorGerencia y tareasPorMes;
  - `evolucion`;
  - `comite`: null sin `viewAny` de reuniones.
- **`Reporte`** gana `gerenciaIdDe()`, y recibe `riesgosConMovimiento()` y `aprobadoAl()`, que estaban
  en `ReporteEvolucion`.
- **Pestaña `tablero`** en `PanelRiesgos::PESTANAS`. Va sin Excel; el rango desde/hasta se muestra
  también acá.
- **Matriz de calor:** se extrajo al parcial `panel/matriz.blade.php`, que usan Resumen y Tablero.

## Tests
- `AlcancePanelTest` (7) y `TableroTest` (6), en el grupo `gestionriesgos-panel`.
- Los tests existentes del panel y de los reportes pasan sin cambios: con el defecto "Mi gerencia",
  un gerente en el tope de su gerencia ve lo mismo que antes.
