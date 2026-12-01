# 2026-10-14 — Exportador Excel de materiales (Seguimiento de OC)

Pedido de Producción: sacar del módulo el Excel de seguimiento de materiales que hoy llevan a mano.

- `app/Exports/SeguimientoOC/MaterialesExport.php` (nuevo): `FromCollection` + estilos y colores en `AfterSheet`. Proveedores y sedes se
  resuelven en bloque (sin joins cross-base).
- `OrdenCompraController`: `exportarMateriales` (valida `periodo` y `anio`) y `index` pasa los años disponibles al modal.
- `routes/seguimientooc.php`: `materiales/exportar`, antes del resource.
- `resources/views/seguimientooc/ordenes-compra/index.blade.php`: botón y modal.
- `tests/Feature/SeguimientoOC/ExportMaterialesTest.php`: 403, alcance por área y tipo, períodos, validación y tiempo de gestión.

Decisiones: rango sobre fecha de suscripción; incluye archivadas; tiempo de gestión = retiro → entrega en Central.
Pendiente: cabecera (logo BAESA y títulos).
