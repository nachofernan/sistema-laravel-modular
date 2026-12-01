# 2026-11-20 — Nombre del transportista, línea de tiempo del traslado BAESA y «Acta Inicio» (Seguimiento de OC)

Pedido de Producción. Decisión en `docs/DECISIONES.md` (2026-11-20). Tres commits.

## 1. Nombre del transportista
- Migración `2026_11_20_000001_agregar_transportista_a_ordenes_compra`: `transportista_nombre` (string, nullable) después de `traslado_baesa`.
- `OrdenCompra::$fillable`; etiqueta «Transportista» en el historial.
- `Show\Entrega`: el select de traslado pasa a `wire:model.live` y, con «Transportista», aparece el input. Si el traslado es otro, se guarda
  `null`. Tarjeta y panel muestran el nombre junto al traslado.
- Tests: `el_modal_de_entrega_guarda_el_nombre_del_transportista_y_queda_en_el_historial`,
  `el_nombre_del_transportista_se_borra_si_el_traslado_deja_de_ser_por_transportista`.

## 2. Línea de tiempo del traslado
- Migración `2026_11_20_000002_create_orden_compra_eventos_traslado_table` (`orden_compra_id`, `descripcion`, `fecha` nullable, timestamps).
- Modelo `OrdenCompraEventoTraslado` (conexión `seguimientooc`); `OrdenCompra::eventosTraslado()` y `OrdenCompra::lineaDeTiempo()` (orden).
- `Show\LineaDeTiempo` + vista: anidado en la sección BAESA de la tarjeta Entrega; agregar / editar / borrar con permiso de editar,
  validación de la fecha entre retiro y Central, historial «Evento del traslado» (`texto (dd/mm/aaaa)` o `(sin fecha)`).
- `Show\Entrega`: el retiro no puede quedar después del primer evento con fecha ni la entrega en Central antes del último.
- Panel de materiales: eager loading de `eventosTraslado` y partial `index/_linea-de-tiempo.blade.php` (mini línea con puntos y tooltip).
- Tests en `LineaDeTiempoTest`: conexión del modelo, alta/edición/baja con historial, 403 sin permiso, evento de otra OC, rango de fechas,
  orden, retiro/Central contra los eventos, tarjeta solo con BAESA, panel.

## 3. «Acta Inicio»
- Etiqueta de `fecha_inicio_real_obra` en la tarjeta de fechas, su modal, el historial y el mensaje de validación. La columna no cambia.

Para producción: correr `php artisan migrate --database=seguimientooc --path=database/migrations/SeguimientoOC`.
