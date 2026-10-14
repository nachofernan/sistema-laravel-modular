# 2026-10-14 — Importe, duplicados y reportes de servicios y traslados (Seguimiento de OC)

Pedido de Producción, a partir de sus planillas de servicios y de «Traslados».

- **Etiqueta:** «Compra externa» → «Comercio exterior» en `OrdenCompra::TRASLADOS_BAESA` (la clave en la base no cambia).
- **Importe:** migración `2026_10_14_000003_agregar_importe_a_ordenes_compra` (entero, nullable); `$fillable`, historial, formulario de alta/edición,
  detalle, seeder. Regla `nullable|integer|min:0` en `reglasDeLaFicha`.
- **Duplicado:** `OrdenCompra::numerosDuplicados(User, iterable)`; el `Search` lo calcula una vez por página y el detalle una vez.
- **Servicios:** `ServiciosExport`, `OrdenCompraController::exportarServicios`, `OrdenCompra::tiempoDeGestion`. El modal de período pasó a un
  parcial (`_modal-exportar`) y la validación del período a `periodoDelModal`, compartidos por los tres reportes.
- **Traslados:** `TrasladosExport` (título y total del período escritos en `AfterSheet`), `exportarTraslados`, ruta `materiales/exportar-traslados`.
- **Tests:** `ExportServiciosTest`, `ExportTrasladosTest`, y casos nuevos en `EdicionTest` (importe) y `ListadoTest` (duplicado).

Pendiente: cabecera con logo en los reportes; referencias y leyenda de póliza del Excel de traslados (no pedidas).
