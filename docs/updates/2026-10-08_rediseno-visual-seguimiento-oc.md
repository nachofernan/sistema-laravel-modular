# Seguimiento de OC — rediseño visual del panel, el detalle y el formulario

**Fecha:** 2026-10-08
**Rama:** `feat/seguimiento-oc`
**Decisión:** `docs/DECISIONES.md` (2026-10-08). **Doc del módulo:** `docs/modulos/13-SEGUIMIENTO-OC.md`.

Tanda de cambios de presentación antes de mostrarle el módulo a Producción. No cambian reglas de negocio, rutas, permisos ni el esquema.

## Panel (`index`)

- Barra única: pestañas Servicios / Materiales con la cantidad de cada una, buscador y Activas / Archivadas (antes un select).
- Tres contadores (en rojo, en amarillo, sin alerta) en lugar de los chips con emoji y la leyenda.
- Una tarjeta por OC en vez de la tabla, clickeable entera: quién (número, legajo, proveedor, sedes), cuándo («Empieza en 5 días») y los OK.
- En servicios activos las tarjetas van bajo «Urgentes», «Próximas» y «Sin alerta», con una franja de color a la izquierda.
- Los cinco chips de OK ocupan posiciones fijas; el que no aplica deja un hueco punteado.

## Detalle (`show`)

- Dos columnas: ficha, PDF e historial (plegado) a la izquierda; OK de las áreas, fechas, pólizas y mensajes a la derecha.
- Tarjeta de OK: contador «3/5», cajas con el color de la alerta y un aviso («La obra empieza en 2 días y faltan los OK de…») cuando la OC
  está en rojo o amarillo. Se actualiza sola al cambiar el inicio de obra.
- Fechas de obra como línea de tiempo; pólizas con insignia Requerida / No requerida / Sin definir y una sola línea cuando no hay datos.
- Mensajes con formato de charla y el nombre real (`realname`) de quien escribe.
- El nombre del proveedor enlaza a su ficha si el usuario tiene acceso a Proveedores.
- Archivar y reactivar pasan al encabezado y piden confirmación.

## Alta y edición

- Formulario por secciones (Identificación, Proveedor, Entrega, Observaciones); tipo con tarjetas, sedes con pastillas, botón Cancelar.
- El select de proveedores se reemplaza por el componente `Formulario\BuscadorProveedor` (no ofrece los de estado «Eliminado» y recuerda al
  anterior al tocar «Cambiar»).
- Se corrige el texto del alta: lo único obligatorio es el tipo.

## Código fuera de las vistas

- `Index\Search`: `conteoPorTipo()` para las cantidades de las pestañas.
- `Show\OkAreas`: escucha `oc-actualizada` para redibujarse.
- `OrdenCompraController`: `opcionesDelFormulario()` ya no carga todos los proveedores.
- Componentes Blade nuevos: `tarjeta`, `pie-modal`, `dato`, `insignia-requerida`.

## Tests

`tests/Feature/SeguimientoOC`: 128 en verde. Nuevo `BuscadorProveedorTest` (permiso, búsqueda, estado excluido, input oculto, volver al
anterior). En `MensajesTest` el usuario de prueba ahora lleva `realname`.

## Pendiente

- La factory de `User` genera el legajo al azar entre 1000 y 999999 y a veces choca con un legajo real de `usuarios_dev`
  (`users_legajo_unique`): un test cualquiera que cree usuarios puede fallar cada tanto. No es de este módulo y no se tocó.
- Texto definitivo del mail de «Solicitar OK» (sigue pendiente de Producción).
