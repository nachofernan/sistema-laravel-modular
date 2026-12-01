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

---

# Segunda tanda del día: dos pantallas y filtros

**Decisión:** `docs/DECISIONES.md` (2026-10-13, segunda entrada).

## Servicios y materiales como dos pantallas

- `routes/seguimientooc.php`: `seguimientooc.servicios.index` y `seguimientooc.materiales.index` (mismo `index(string $tipo)`, el tipo va
  como `defaults`). Se quitó `index` del `Route::resource`: **`seguimientooc.ordenes-compra.index` ya no existe**. `/seguimientooc` redirige a servicios.
- `config/sidebar.php`: `seguimientooc` pasa de `link` a `dropdown` con Servicios y Materiales. No se tocó `SidebarService` ni el Blade del sidebar.
- `OrdenCompraController`: `create` acepta `?tipo=`; `store` redirige al listado del tipo; `show`, `edit` y `create` anotan el tipo en el
  request (`marcarTipoEnElSidebar`) para que el sidebar marque la subsección.
- `OrdenCompra::rutaDelListado()`; «Volver al Listado» del detalle y del alta lo respetan.
- `Index\Search`: `tipo` por `mount()` y `#[Locked]`; se eliminó `cambiarTipo()`. Las pestañas son links.

## Vista del panel partida

`index/search.blade.php` + `_tarjeta-servicio.blade.php` + `_tarjeta-material.blade.php` + `_filtros.blade.php`. Sin cambio de comportamiento.

## Filtros

Rango desde/hasta (inicio de obra o fecha de entrega), sede, estado evolutivo (materiales) y OK pendiente de un área (servicios).
Viajan en la URL; lo inválido se ignora. «Limpiar filtros» aparece cuando hay alguno puesto.

## Tests

`PanelTest` (rutas por tipo, tipo bloqueado, sidebar y «Volver al Listado», los cinco de filtros), `ListadoTest` y `AltaTest` (rutas nuevas,
alta desde materiales). Módulo completo: 143 tests en verde.

Suite completa (checkpoint por `config/sidebar.php`): 323 pasan y 3 fallan, los tres en `tests/Feature/Concursos/ConcursoControllerTest.php`
porque la tabla `oferta_documentos` no existe en `plataforma_dev`. Es ajeno a este cambio y queda sin tocar.

## Ajustes después de verlo andando

- Panel: sin pestañas Servicios / Materiales (se cambia desde el sidebar) y sin el filtro «OK pendiente de…».
- Panel de materiales: «lugar de retiro → sede» en la tarjeta de cada OC.
- Tarjeta Entrega: el modal también edita quién entrega (proveedor o BAESA); en materiales ese dato sale de Datos generales.
- Módulo completo: 144 tests en verde.

---

# Tercera tanda del día: servicios

**Decisión:** `docs/DECISIONES.md` (2026-10-13, cuarta entrada). El semáforo de servicios no cambió.

## Esquema (`ordenes_compra`)

Suma `fecha_inicio_real_obra`, `fecha_legales_proveedor_produccion` y `fecha_legales_produccion_legales`; **quita**
`poliza_reparo_fecha_devolucion`. Migración consolidada editada, `migrate:fresh` solo de `seguimientooc_dev` y seeder de ejemplo.

## Modelo (`OrdenCompra`)

- `diasDeOk($area)` y `tramosDeLegales()`: días desde el pedido de documentación.
- `fechaDevolucionReparo()` y `alertaDeReparo()` (`ALERTA_REPARO_AMARILLO_DIAS = 15`, `ALERTA_REPARO_ROJO_DIAS = 3`).
- `ADJUNTOS` (`pedido_documentacion`, `poliza_reparo_devolucion`) con `adjunto()`, `reemplazarAdjunto()` y `quitarAdjunto()`.
  Estos dos olvidan los archivos cargados en memoria antes y después: si no, un segundo reemplazo sobre la misma instancia no borraba el anterior.

## Detalle de un servicio

- **OK de las áreas** (`Show\OkAreas`, reescrito): bloque del pedido de documentación con su modal (fecha + PDF); cada área con su botón
  Editar y su modal; conteo «tardó / van N días»; «Recorrido de Legales» con los tres tramos. Sin botón Editar general.
- **Fechas de obra** (`Show\Fechas`): cuatro fechas, con «Inicio real de obra».
- **Póliza de fondo de reparo** (`Show\PolizaReparo`): fecha de devolución calculada con «Faltan N días», insignia amarilla o roja, y PDF
  del correo de devolución (se sube y se quita desde el modal).
- Ruta nueva `seguimientooc.ordenes-compra.adjunto` + `OrdenCompraController::adjunto()`.

## Eliminado

«Solicitar OK por mail»: `abrirSolicitud()` / `enviarSolicitud()`, su modal, `app/Mail/SeguimientoOC/SolicitudOk.php`,
`resources/views/emails/seguimientooc/solicitud-ok.blade.php` y `tests/Feature/SeguimientoOC/SolicitudOkTest.php`.
`EmailHelper` y la cola no se tocaron.

## Datos de ejemplo

El seeder carga las fechas de Legales y el inicio real, y deja algunas obras terminadas hace casi un año con póliza de reparo sin devolver,
para ver el aviso en amarillo y en rojo.

## Tests

`AlertaTest` (días de cada OK, tramos de Legales, aviso de reparo), `ModalesTest` (modal por área, Legales, pedido, inicio real, tarjeta de
reparo) y `OkArchivoTest` (PDF por área, adjuntos nuevos, su ruta y sus permisos). Módulo completo: 149 tests en verde.