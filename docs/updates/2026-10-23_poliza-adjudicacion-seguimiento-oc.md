# 2026-10-23 — Póliza de adjudicación como la de reparo, columna de pólizas en el panel y «(act prov)» (Seguimiento de OC)

Pedido de Producción. Decisión en `docs/DECISIONES.md` (2026-10-23). Dos commits.

## 1. Póliza de garantía de adjudicación
- Migración `2026_10_23_000001_devolucion_poliza_adjudicacion_en_ordenes_compra`: suma `poliza_adjudicacion_devolucion_ok_proveedor`
  (date, nullable) y **borra `poliza_adjudicacion_vencimiento`** (la fecha se calcula). Los vencimientos cargados a mano en dev se pierden.
- `OrdenCompra`: `$fillable` / `$casts`; adjunto nuevo `poliza_adjudicacion_devolucion` (`ADJUNTOS`, con versiones); `DIAS_DEVOLUCION_ADJUDICACION`
  (30), `ALERTA_ADJUDICACION_AMARILLO_DIAS` / `_ROJO_DIAS` / `_PANEL_ROJO_DIAS` (15 / 3 / 15, los mismos que reparo); métodos
  `fechaDevolucionAdjudicacion`, `alertaDeAdjudicacion` y `diasParaDevolucionAdjudicacion`.
- `Show\PolizaAdjudicacion` y su vista: calcados de `PolizaReparo` (número, fecha, fecha en que se debe devolver calculada con aviso,
  devolución confirmada con PDF del correo).
- Historial: etiquetas de la devolución confirmada y de su correo. La del vencimiento queda para leer los cambios viejos.
- Panel de servicios: la última columna no tiene rótulo y muestra dos renglones, «Garantía de adjudicación» y «Fondo de reparo»
  (Devuelta / Faltan N días / Venció hace N días, con la fecha). Botón nuevo «Devolución de adjudicación» (`vencimiento=adjudicacion`),
  con su regla en SQL (`DEVOLUCION_ADJUDICACION_SQL`).
- Factory y seeder de ejemplo sin el vencimiento.
- Tests: `el_aviso_de_la_poliza_de_adjudicacion_depende_de_los_dias_que_faltan_para_devolverla`,
  `el_correo_de_devolucion_de_la_poliza_de_adjudicacion_se_sube_y_se_quita_desde_el_modal`,
  `los_dias_a_la_devolucion_de_adjudicacion_se_calculan_desde_el_fin_real_mas_30`,
  `el_boton_de_devolucion_de_adjudicacion_filtra_y_ordena_por_esa_fecha`; se ajustaron el del modal de adjudicación y el de la regla SQL
  de los botones.

## 2. «Fin real de obra (act prov)»
- Etiqueta en la tarjeta de fechas, en su modal y en el historial (acta de recepción provisoria).

Para producción: correr `php artisan migrate --database=seguimientooc --path=database/migrations/SeguimientoOC`.
