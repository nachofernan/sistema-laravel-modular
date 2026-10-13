# Seguimiento de OC — seguimiento de la entrega en materiales

**Fecha:** 2026-10-13
**Rama:** `feat/seguimiento-oc`
**Decisión:** `docs/DECISIONES.md` (2026-10-13). **Doc del módulo:** `docs/modulos/13-SEGUIMIENTO-OC.md`.

Pedido de Producción: las OC de materiales casi no tenían seguimiento. Se suma la entrega con su semáforo, un estado evolutivo,
los datos del traslado cuando entrega BAESA y el anticipo financiero con fecha de pago.

## Esquema (`ordenes_compra`)

Se editó la migración consolidada y se recreó **solo** la base del módulo en desarrollo
(`migrate:fresh --database=seguimientooc --path=database/migrations/SeguimientoOC`), más el seeder de ejemplo.

| Columna | Tipo | Notas |
|---|---|---|
| `fecha_entrega` | date nullable | Según la OC; dispara el semáforo |
| `estado_evolutivo` | string(40) nullable | Claves de `OrdenCompra::ESTADOS_EVOLUTIVOS` |
| `lugar_retiro` | string nullable | Texto libre |
| `peso_dimensiones` | string nullable | Texto libre |
| `traslado_baesa` | string(30) nullable | Claves de `OrdenCompra::TRASLADOS_BAESA`; solo si entrega BAESA |
| `fecha_retiro` | date nullable | Solo si entrega BAESA |
| `fecha_entrega_central` | date nullable | Solo si entrega BAESA |
| `anticipo_financiero` | boolean, default false | Reemplaza a `poliza_anticipo` |
| `anticipo_fecha_pago` | date nullable | Vacía con anticipo = pendiente de pago |

## Modelo (`OrdenCompra`)

- `alerta()` se bifurca por tipo: servicios queda igual; materiales usa `alertaDeEntrega()` (rojo a 3 días, amarillo a 10; sin alerta
  archivada, «Se dio de baja» o sin fecha de entrega).
- `scopeOrdenadasPorUrgenciaDeEntrega` repite esa regla en SQL para ordenar y paginar el panel de materiales.
- `diasDeTraslado()`: días entre el retiro y la entrega en Central.
- El historial muestra el nombre del estado y del traslado, no la clave.

## Detalle (`show`) de un material

- Tarjeta nueva **Entrega** (`Show\Entrega`): fecha de entrega, estado evolutivo, lugar de retiro, peso y dimensiones; si entrega BAESA,
  traslado, fecha de retiro, entrega en Central y días de traslado. Quién entrega se sigue editando en la ficha (`/edit`).
- La tarjeta de póliza de anticipo pasa a **Anticipo financiero** (`Show\AnticipoFinanciero`, antes `Show\PolizaAnticipo`): No lleva /
  Pendiente de pago / Pagado. Ya no se muestra en servicios.

## Panel (`index`), pestaña Materiales

- Ordenado por urgencia, con los grupos «Urgentes», «Próximas» y «Sin alerta», la franja de color y los tres contadores, como en servicios.
- Columnas: fecha de entrega («Vence en 5 días»), estado evolutivo, entrega a cargo de (con el traslado si es BAESA) y anticipo financiero.

## Datos de ejemplo

`SeguimientoOCEjemploSeeder` reparte los 35 materiales en casos controlados: 4 en rojo, 7 en amarillo, 16 sin alerta y 8 ya entregados
y archivados.

## Tests

`AlertaTest` (umbrales, cuándo se apaga y que el orden en SQL coincide con `alerta()`), `ModalesTest` (tarjeta Entrega, anticipo con fecha
de pago, días de traslado) y `PanelTest` (columnas, orden y resumen de materiales). Módulo completo: 137 tests en verde.

## Pendiente de confirmar con Producción

- Si la alerta tiene que apagarse en algún estado evolutivo además de «Se dio de baja» (hoy dura hasta archivar).
