# 2026-12-15 — Riesgo inherente, residual y gestionado (D-088, etapa 1)

## Qué cambió

El valor del riesgo pasa de dos números (total y residual) a tres escalones:

| Escalón | Cálculo |
|---|---|
| **Inherente** (`valor_total`) | impacto + probabilidad (wizard) |
| **Residual** (`valor_residual`) | inherente − controles aprobados, por eje |
| **Gestionado** (`valor_gestionado`) | residual − planes aprobados, por eje y según su avance |

- Control de impacto o de probabilidad: resta su valor entero en su eje.
- Control de **ambos** (o sin eje): resta `floor(valor / 2)` en cada eje, control por control.
- Los planes restan sobre lo que dejaron los controles en cada eje.
- Cada eje tiene tope. El piso de 1 (D-080) vale para residual y gestionado.

Ejemplo: riesgo 6/6, un control de impacto de 3, un control de ambos de 5 y un plan 4/4 al 50%.

```
controles: impacto 3 + 2 = 5, probabilidad 2         → residual 12 − 7 = 5
planes:    2/2, con tope en lo que queda (1/4) → 1/2  → gestionado 5 − 3 = 2
```

## Dónde

- `app/Models/GestionRiesgos/Riesgo.php`:
  - `reduccionControlesPorEje()` y `reduccionPlanesPorEje()` (con la base de los controles).
  - `desgloseEjes()`.
  - Accessors nuevos: `valor_gestionado`, `clasificacion_gestionado`, `gestionado_en_piso` y
    `valor_gestionado_proyectado`.
  - `advertenciaCobertura()`: la rama «plan terminado» mira el gestionado.
- `GestionControles` y `GestionPlanes`: el evento `residual-actualizado` lleva `residual` y
  `gestionado`.
- La card `info-riesgo` muestra los tres escalones y la cuenta por eje. También cambia
  `<x-gestionriesgos.residual-en-edicion>`.

## Efecto

- Sube el residual de todo riesgo con planes aprobados, porque los planes pasan al gestionado.
- Los controles de ambos y los sin eje mitigan menos.
- Las demás pantallas siguen mostrando `valor_residual`, ahora sin planes, hasta la etapa 2. En esa
  etapa se define qué número es el «oficial».

## Tests

`RiesgoGestionadoTest` (nuevo, grupo `gestionriesgos-valor`). Se rehicieron las cuentas de los tests
que asumían el orden «planes primero».

---

# Etapa 2 — Dónde se ve cada escalón (D-089)

| Pantalla | Escalones |
|---|---|
| Listado de riesgos (columnas y orden) | inherente → gestionado |
| Modales de detalle (riesgo, control, objetivo, plan) | inherente → gestionado |
| Riesgos de un control, objetivo o plan | inherente → gestionado |
| Card de Pendientes | inherente y gestionado |
| Reportes por gerencia y por tipo, y su Excel | los tres (grupo «Criticidad gestionada») |
| Resumen del panel | KPIs en tres pasos, barras por escalón y tres matrices |
| Tablero | KPIs, tres donas, barras por escalón, criticidad por gerencia por escalón y tres matrices |

- **Matrices reales.** `Riesgo::ejesPorEscalon()` da el impacto y la probabilidad de cada escalón.
  `PanelRiesgos::matrices()` cuenta por celda. Se eliminó `repartoProporcional()`.
- **Barras por escalón.** Las arma `ReporteTablero::porEscalon($conteos)`, que usan el Resumen y el
  Tablero.
- **Por gerencia en tres escalones.** `graficos.js` acepta `grupo` en cada serie, que es el `stack` de
  Chart.js:
  - la leyenda muestra cada nombre una sola vez;
  - un clic en la leyenda oculta ese nombre en todos los grupos;
  - el tooltip dice de qué grupo es la barra.
- **KPIs de reducción.** Se partieron en `pctReduccionControles` y `pctReduccionPlanes`. Por el piso de 1,
  pueden no sumar exacto `pctReduccion`.
- **Lo que mitiga un plan por riesgo** (`riesgos-plan`). Se topea con lo que dejaron los controles.
- **Fix.** Los modales de control, objetivo y plan cargan los controles y planes de sus riesgos. Antes
  hacían lazy-loading en la vista.

Hay que recompilar los assets (`npm run build`) por el cambio en `resources/js/graficos.js`.
