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
