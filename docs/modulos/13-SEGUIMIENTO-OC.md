# 13 — Seguimiento de OC (Órdenes de Compra)

> **Estado:** en construcción (branch `feat/seguimiento-oc`). Módulo beta.
> Este documento nace como contexto de trabajo y se irá convirtiendo en la doc del módulo a medida que se construye.

## Origen del pedido

La Gerencia de Producción pidió una herramienta para hacer seguimiento de sus órdenes de compra: hoy lo
llevan en un Excel (no muy grande) que no genera alertas ni notificaciones. Quieren un panel de control para ver:

- Si una OC tiene todos los permisos para realizar la visita a la planta.
- Si tiene el OK de RRHH y de Medio Ambiente.
- Fechas: cuándo inicia, cuándo se firmó, cuándo finaliza.
- Tipo: materiales o servicios.
- Alertas y notificaciones (vencimientos, mails).

Se evaluaron dos extremos: un script PHP suelto, o un módulo enorme con validaciones e integración total.
Se descartaron ambos. Se evaluó también un Laravel independiente sin integración (casi abierto), y se
terminó decidiendo **hacerlo como un módulo "beta" dentro de esta plataforma**, aprovechando usuarios, áreas
y proveedores ya registrados. El jefe también lo quiere, y es probable que otras gerencias lo pidan.

## Pedidos particulares (reglas de este módulo)

1. **Independiente por gerencia:** cada gerencia lleva el registro de **sus** OC, a mano.
2. **CERO ingeniería (ni sobreingeniería):** rápido y sencillo. Se complejiza a medida que se necesita, no al revés.
3. **Sin validaciones fuertes:** no se constata el número de OC, ningún dato es obligatorio.
4. **Sí lleva:** vencimientos, mails de aviso, permisos y cosas básicas.
5. **Base de datos propia** y carpetas propias (rutas, controladores, modelos, migraciones), como el resto de los módulos.
6. **Se construye de a poco**, un paso por vez. Nada de 4 modelos + 3 controladores + 12 servicios de golpe.
   Si un pedido toca un proceso largo, se frena y se avisa para ir paso a paso.
7. **Proyecto escuela:** el objetivo es también aprender git/PR. Claude explica paso a paso qué hace, por qué y para qué,
   y cuenta alternativas y decisiones.
8. **Base de la estructura:** un Excel (a pasar como CSV) que define los campos.
9. **Flujo de git:** branch `feat/seguimiento-oc` → al terminar, Pull Request → merge a `main`.

## Referencia para copiar el patrón

Módulos simples a usar de guía: Despacho, Automotores y Tickets (este último para ver mails).
**No** tomar como referencia Proveedores ni Concursos (grandes y complejos).

## Plan (de a pasos; se actualiza al avanzar)

- [x] Crear branch `feat/seguimiento-oc`.
- [x] Este documento de contexto.
- [x] Explorar el patrón de un módulo existente (resultado abajo).
- [x] Recibir el CSV y diseñar la tabla de OC (columnas). Una sola tabla `ordenes_compra` (+ pivote `orden_compra_sede`).
- [x] Base de datos (`seguimientooc_dev`) + conexión `seguimientooc` + migraciones + modelo `OrdenCompra` + sedes.
- [x] Permisos y roles definidos y levantados en desarrollo por tinker (ver sección más abajo).
- [x] Ruta, controlador mínimo y entrada en `config/sidebar.php` (+ prefijo en `SidebarService`).
- [x] Visibilidad por `area_id` del usuario y sus subáreas (`scopeVisiblesPara`).
- [x] Listado (Blade + Livewire) con búsqueda por OC/proveedor y filtro por tipo.
- [x] Formulario de alta con los datos básicos (`create`/`store`; exige que el usuario tenga área).
- [x] Detalle completo (`show`; una OC de otra área da 404).
- [x] Edición de la ficha principal en `/edit` (comparte el parcial `_formulario` con el alta).
- [x] **Historial de cambios**: tabla con user, OC, columna, antes y después. Se registra desde el modelo (observer), así
      captura todo cambio sin importar de dónde venga. **Va antes que los modales** para que ya nazcan auditados.
- [x] **Modales por tarjeta** (decisión: un componente Livewire por tarjeta, no un modal que se transforme; el trait EditaOrdenCompra
      concentra el chequeo de permiso y de visibilidad): fechas de obra, OK de las áreas, póliza de adjudicación, póliza de reparo
      y un micromodal para la póliza de anticipo. La OC suscripta vive en Datos generales (se edita en `/edit`).
- [x] **Mensajes** por OC (tabla `orden_compra_mensajes` con user, OC y mensaje), separados del historial para poder "charlar".
      Escribe cualquiera con acceso al módulo (no hace falta poder editar); un mensaje enviado no se edita ni se borra.
      `observaciones` **no** se elimina: queda como descripción libre de la OC en Datos generales (se carga en el alta y se edita en `/edit`).
- [x] **PDF de la OC**: un solo archivo por OC (Spatie MediaLibrary, colección `archivo`, disco `seguimientooc`), solo PDF y hasta 10 MB.
      Sube, reemplaza y quita quien puede editar; lo ve quien puede ver la OC (la descarga pasa por el controlador y chequea área).
      Subir o quitar queda en el historial. El disco es público, igual que el de los demás módulos (decisión: red interna, el original está en el legajo).
- [ ] **Cambios pedidos por Producción (2026-10-07)**, en este orden (un commit por etapa; detalle en la sección de abajo):
      1. [x] Ficha: mail de contacto del proveedor (a mano), número de legajo electrónico y **tipo obligatorio** (hecho).
      2. [x] «Se necesita» por cada OK de área (algunas OC no necesitan Tesorería o Legales). Por defecto **los cinco marcados**; se desmarcan en el modal de OK (hecho).
      3. [x] Lógica de alerta (hecho): `OrdenCompra::alerta()` compara el inicio de obra con los OK pendientes; los umbrales viven en `ALERTA_AMARILLO_DIAS` (15) y `ALERTA_ROJO_DIAS` (3). `scopeOrdenadasPorUrgencia` repite la regla en SQL para ordenar y paginar; un test verifica que ambas coincidan.
      4. [x] El listado es el panel (hecho): toggle Servicios / Materiales (nunca juntos), columnas propias de cada tipo, en servicios las OC en rojo y amarillo van primero, los chips de los OK pendientes se pintan (la fila no se tiñe ni hay texto de «falta el OK de»: alcanza con los chips) y un resumen cuenta cuántas hay en rojo y en amarillo.
      5. [x] PDF opcional adjunto a cada OK de área (hecho): uno por área (colecciones `ok_<area>`), solo PDF y hasta 10 MB; se sube en el modal de OK junto con las fechas y se quita desde ahí. Se ve como link en la tarjeta (ruta `ok-archivo`, mismo control de área que el PDF de la OC) y sube/quita queda en el historial (`PDF del OK …`).
      6. [x] **Estado Activa / Archivada** (hecho): se archiva y reactiva a mano desde el detalle (quien puede editar); **una archivada se puede seguir editando, por ahora**; el listado muestra solo las activas, con un selector para ver las archivadas; queda en el historial. Una archivada no genera alerta.
      7. [x] ~~**Solicitar el OK por correo**~~ — **eliminado el 2026-10-13** (ver «Servicios: OK por área…» más abajo). Lo que se había hecho: botón «Solicitar OK» en cada caja de OK **pendiente** (quien puede editar); el mail de destino se escribe a mano en un modal y se manda un aviso fijo «se solicita el OK» (`App\Mail\SeguimientoOC\SolicitudOk`). Reusa lo que ya existía: `EmailHelper::enviarPrioritario` → cola `emails-priority` → filtro de dominios → `email_logs` (`emailable` = la OC). Queda en el historial («Solicitud de OK a …»). **Pendiente de confirmar con Producción:** texto definitivo del mail y copiar al usuario logueado (CC).
      8. *(Después)* Alertas de pólizas y de fin de obra. Producción mencionó un aviso a los **365 días**; se define cuando se retome.
- [x] ~~Mails de aviso (cola + `email_logs`)~~ — **descartado**: Producción no quiere avisos por mail.
- [x] ~~Panel de alertas como pantalla aparte~~ — **reemplazado**: el listado (`index`) es el panel.
- [x] Seeder de ejemplo `SeguimientoOCEjemploSeeder` (90 OC falsas, solo desarrollo; ver abajo).
- [x] **Comando de instalación** `php artisan seguimientooc:instalar [--usuario=156]` (hecho, ver más abajo).
- [x] **Migraciones consolidadas** (hecho): una por tabla (`ordenes_compra`, `orden_compra_sede`, `orden_compra_historial`, `orden_compra_mensajes`); las tres `add_*` (contacto y legajo, «se necesita», estado) se plegaron en la de `ordenes_compra`. El esquema resultante se comparó contra `seguimientooc_dev` en una base descartable: idéntico. No se borró ninguna tabla de dev; solo se quitaron de su tabla `migrations` las tres filas de los archivos eliminados.
- [x] **Seguimiento de la entrega en materiales (2026-10-13)** (hecho; detalle en la sección «Materiales» de abajo): fecha de entrega con
      semáforo, estado evolutivo, lugar de retiro, peso y dimensiones, traslado de BAESA con sus fechas y anticipo financiero con fecha de pago.
- [x] **Servicios y materiales como dos pantallas + filtros (2026-10-13)** (hecho; sección «Dos pantallas y filtros» de abajo): el sidebar
      tiene dos subsecciones, cada tipo su listado con URL propia, «Volver al Listado» respeta el tipo y el panel suma filtros.
- [x] **Servicios: OK por área, pedido de documentación, Legales, inicio real y póliza de reparo (2026-10-13)** (hecho; sección de abajo).
- [x] **Versiones de archivos, límite de ingreso a planta y panel de servicios (2026-10-21)** (hecho; sección de abajo).
- [x] **Póliza de adjudicación como la de reparo (2026-10-23)** (hecho; sección de abajo).
- [ ] El PR a `main` va recién cuando Producción apruebe el módulo.
- [ ] Test del flujo principal, docs, PR a `main`.

## Definiciones de Producción (2026-10-07)

Salieron de hablar con Producción después de ver la hoja `13-SEGUIMIENTO-OC-CONSULTA-ALERTAS.md`, que **queda superada por esta sección**.

**Qué cambia**
- **Sin mails de aviso**, de ningún tipo. Se descarta el envío por cola y el uso de `email_logs` para este módulo.
- **El panel es el listado.** No hay pantalla aparte: el `index` lleva un **toggle Servicios / Materiales** y no se muestran los dos juntos.
- **Una sola alerta por ahora:** el **inicio de obra** contra los **OK de las áreas externas** (RRHH, Seguridad e Higiene, Medio Ambiente,
  Tesorería y Legales). Para cada OK que **se necesita** y todavía no tiene fecha:
  - faltando **15 días o menos** para el inicio de obra → **amarillo**;
  - faltando **3 días o menos** (o ya empezada) → **rojo**, y tiene que verse **qué área no contestó**.
  Los umbrales (15 y 3) viven en un solo lugar del modelo. Quedan afuera, por ahora, las alertas de pólizas y de fin de obra.
- **Cada OK es «se necesita» o «no se necesita»** (a veces no hace falta Legales o Tesorería, según el servicio). Un OK que no se necesita
  no genera alerta y se muestra como «No aplica».
- **Cada OK puede llevar un PDF adjunto** (los mails de cada área), opcional, uno por OK.
- **La ficha suma dos campos:** el **mail de contacto del proveedor** (se carga a mano: puede ser un contacto técnico distinto del registrado
  en Proveedores) y el **número de legajo electrónico**.

**Efectos en cascada** (qué toca cada cambio)
- Campos nuevos en `ordenes_compra` (contacto, legajo, cinco «se necesita») → migración, `$fillable`/`$casts`, factory, seeder de ejemplo,
  etiquetas del historial, formulario y detalle, tests.
- PDF por OK → cinco colecciones de MediaLibrary nuevas en `OrdenCompra`, subida en el modal de OK de áreas, ruta de descarga con control de
  área (se generaliza la del PDF de la OC) y limpieza de la tabla `media` en los tests (ver `docs/DECISIONES.md`, 2026-10-07).
- Panel → el componente `Search` del listado cambia (toggle, columnas distintas por pestaña, colores y orden por urgencia).
- El tipo de la OC pasa a ser clave: con el toggle, una OC sin tipo no aparecería en ninguna pestaña, por eso es obligatorio (decidido).

**Decidido** (2026-10-07)
- **El tipo es obligatorio** (servicio o material, siempre es uno de los dos). Es la única excepción a «nada es obligatorio».
- **«Se necesita» arranca marcado en los cinco OK**; si no aplica, se desmarca.
- Las «áreas externas» son los cinco OK actuales; el panel ordena por urgencia (rojo, amarillo, el resto, y dentro de cada grupo por inicio de obra).
- El contacto del proveedor es solo un mail. Una OC **sin fecha de inicio de obra no genera alerta** (no se avisa por datos vacíos); tampoco la que
  ya tiene fin de obra real cargado.
- Las alertas de pólizas y de fin de obra quedan afuera por ahora (Producción habló de un aviso a los 365 días; se ve más adelante).

**Estado Activa / Archivada: decidido** (2026-10-07). Se archiva a mano; una archivada **se puede seguir editando por ahora** (se revisa más adelante);
el listado muestra solo las activas; toda OC nueva nace activa; archivar y reactivar quedan en el historial.

## Materiales: seguimiento de la entrega (2026-10-13)

Pedido de Producción. La decisión está en `docs/DECISIONES.md` (2026-10-13) y el detalle en `docs/updates/2026-10-13_materiales-seguimiento-oc.md`.

- **Semáforo:** la **fecha de entrega** (según la OC) contra hoy. **Rojo** a 3 días o menos (o vencida), **amarillo** a 10 o menos, el resto
  sin alerta. Umbrales en `OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS` / `ALERTA_ENTREGA_AMARILLO_DIAS`. Alerta **hasta que la OC se archive**,
  salvo «Se dio de baja» (sigue en el panel, sin alerta) o si no tiene fecha de entrega. Provisorio: Producción lo revisa.
- **Estado de seguimiento** (manual, de referencia; `OrdenCompra::ESTADOS_SEGUIMIENTO`, antes «estado evolutivo»; renombrado y con el
  estado ambiguo dividido el 2026-10-14 — ver `docs/DECISIONES.md`): Pendiente fecha, Pendiente retiro proveedor, Pendiente entrega al
  proveedor, Pendiente entrega del proveedor, Pendiente entrega Central, Cumplida (parcial), Cumplida (total), Se dio de baja, Finalizada.
  **No** reemplaza a archivar. Cada estado tiene su color (`OrdenCompra::COLORES_ESTADO_SEGUIMIENTO`), usado como chip en el panel y en el
  detalle.
- **Lugar de retiro** y **peso y dimensiones:** texto libre de una línea.
- **Si la entrega está a cargo de BAESA:** traslado (`OrdenCompra::TRASLADOS_BAESA`: Propio, Transportista, Gestión local, Comercio exterior; la clave en la base sigue siendo `compra_externa`, solo cambió la etiqueta el 2026-10-14),
  **fecha de retiro** y **fecha de entrega en Central**, con los días de traslado calculados entre las dos (`OrdenCompra::diasDeTraslado`).
  Si la OC pasa a Proveedor, se ocultan pero no se borran. Desde el 2026-10-14 también se ven en el panel (fila aparte en la tarjeta de la
  OC, solo si hay alguna de las dos fechas cargadas).
- **Contacto de envío y distribución** (2026-10-14): horario de entrega, teléfono y mail, todo texto libre a mano. Es el contacto de quien
  efectivamente entrega o traslada (puede ser un transportista), no necesariamente el proveedor registrado en la OC; no sale de ningún otro
  dato ya cargado. Se edita junto con el resto de la tarjeta Entrega, sin depender de quién entrega.
- **Anticipo financiero** (antes «póliza de anticipo»): sí/no (por defecto No) y fecha de pago opcional; con anticipo y sin fecha, está
  pendiente de pago.

Se edita en el detalle: tarjeta **Entrega** (`Show\Entrega`, que incluye quién entrega) y tarjeta **Anticipo financiero** (`Show\AnticipoFinanciero`). El panel de
materiales se ordena por urgencia (`scopeOrdenadasPorUrgenciaDeEntrega`) y muestra fecha de entrega, estado, quién entrega y anticipo.

## Dos pantallas y filtros (2026-10-13)

Reemplaza al toggle Servicios / Materiales del 2026-10-07. La decisión está en `docs/DECISIONES.md` (2026-10-13, segunda entrada).

- **Una sola tabla `ordenes_compra`** para los dos tipos (se evaluó dividirla y se descartó). Lo que se separa es la navegación y la vista.
- **Rutas:** `seguimientooc/servicios` (`seguimientooc.servicios.index`) y `seguimientooc/materiales` (`seguimientooc.materiales.index`), las
  dos al mismo `OrdenCompraController::index(string $tipo)`. La ruta `seguimientooc.ordenes-compra.index` **ya no existe**; `/seguimientooc`
  redirige a servicios. El resto (`create`, `store`, `show`, `edit`, `update`, archivos, archivar) sigue bajo `ordenes-compra`.
- **Sidebar** (`config/sidebar.php`): `seguimientooc` es un `dropdown` con Servicios y Materiales. En el detalle, la edición y el alta la
  subsección se marca según el tipo de la OC, que el controlador deja en el request (`marcarTipoEnElSidebar`) y lee el `active_when`.
- **Volver al listado:** `OrdenCompra::rutaDelListado()` da el listado del tipo de la OC (lo usan el detalle y el redirect del alta).
  «+ Nueva OC» lleva `?tipo=`, así el alta ya trae el tipo elegido y vuelve al listado de origen.
- **Panel** (`Index\Search`): el tipo llega por `mount()` y está bloqueado (`#[Locked]`). No hay pestañas de tipo en la barra: se cambia
  desde el sidebar. La vista se partió: `search.blade.php` (barra, contadores, grupos y cabecera de la tarjeta), `_tarjeta-servicio`,
  `_tarjeta-material` y `_filtros`.
- **Filtros** (quedan en la URL, se puede compartir el link):
  - **Rango desde / hasta** sobre la fecha del semáforo: inicio de obra en servicios, fecha de entrega en materiales. Con rango puesto,
    las OC sin esa fecha no salen.
  - **Sede**, en los dos.
  - **Estado** (evolutivo), solo en materiales.
  - Un valor inválido en la URL se ignora.
  - Los contadores de alerta **no** cambian con los filtros (igual que con la búsqueda).
- **Ajustes del mismo día, después de verlo andando:** se sacaron las pestañas Servicios / Materiales de la barra (alcanza con el sidebar) y
  el filtro «OK pendiente de…» de servicios; en materiales la tarjeta del panel muestra el recorrido «lugar de retiro → sede»; y quién
  entrega (proveedor o BAESA) se puede cambiar también desde el modal de la tarjeta Entrega (en el detalle de un material ya no figura
  en Datos generales, que no se redibuja sola).

## Servicios: OK por área, pedido de documentación, Legales, inicio real y póliza de reparo (2026-10-13)

Pedido de Producción. La decisión está en `docs/DECISIONES.md` (2026-10-13, cuarta entrada).

- **El semáforo de servicios no cambió:** inicio de obra **según OC** contra los OK pendientes (15 / 3 días).
- **Un modal por bloque** en «Documentación y OK de las áreas» (`Show\OkAreas`): cada área tiene su botón Editar y abre su propio modal
  (se necesita, fecha del OK, PDF de la respuesta). Ya no hay un modal con todo.
- **Pedido de documentación al proveedor:** bloque propio arriba de las áreas, con su modal (fecha + PDF opcional del correo). Desde esa
  fecha se cuentan los días de cada área: «tardó N días» si ya dio el OK, «van N días» si está pendiente (`OrdenCompra::diasDeOk`).
  Sin pedido cargado no hay conteo.
- **Legales tiene tres fechas** (el proveedor nunca trata con Legales): proveedor → Producción, Producción → Legales y Legales → Producción.
  La última es `fecha_ok_legales`, el OK de siempre. La tarjeta muestra el «Recorrido de Legales» con los días de cada tramo
  (`OrdenCompra::tramosDeLegales`). **Cada paso tiene su propio PDF** (2026-10-14): el de los dos primeros se sube con el resto de
  `ADJUNTOS` (`legales_proveedor_produccion`, `legales_produccion_legales`); el del tercero es el mismo `ok_legales` de siempre
  (el OK de Legales que se ve en la grilla de áreas, no se duplica). El modal de Legales muestra los tres pares fecha+PDF, uno
  por paso, y el «Recorrido de Legales» del detalle enlaza el PDF de cada uno.
- **Fechas de obra:** cuatro. «Inicio de obra (según OC)» (la de la alerta), **«Inicio real de obra»** (dato de registro, no dispara
  nada), «Fin de obra (según OC)» y «Fin real de obra» (desde el 2026-10-23 se rotula «Fin real de obra (act prov)»: el acta de
  recepción provisoria).
- **Póliza de fondo de reparo:**
  - La **fecha en que se debe devolver no se carga**: es el fin real de obra + 1 año (`OrdenCompra::fechaDevolucionReparo`). La columna
    `poliza_reparo_fecha_devolucion` ya no existe.
  - **Aviso en el detalle** (`OrdenCompra::alertaDeReparo`; desde el 2026-10-21 el panel también muestra los días, ver más abajo): amarillo si faltan 15 días o menos, rojo si faltan 3 o menos o ya venció
    (`ALERTA_REPARO_AMARILLO_DIAS` / `ALERTA_REPARO_ROJO_DIAS`). Aplica si la póliza es requerida y hay fin real de obra; se apaga al cargar
    la devolución confirmada por el proveedor. **Avisa aunque la OC esté archivada.** No sale en el panel ni cambia su orden.
  - La **devolución confirmada** puede llevar el PDF del correo.
- **Adjuntos nuevos** (`OrdenCompra::ADJUNTOS`, un PDF cada uno, disco `seguimientooc`): `pedido_documentacion`, `poliza_reparo_devolucion`
  y los dos primeros pasos de Legales (`legales_proveedor_produccion`, `legales_produccion_legales`). Se ven por la ruta
  `seguimientooc.ordenes-compra.adjunto` (`ordenes-compra/{id}/adjunto/{coleccion}`), con el mismo control de permiso y de área que el
  PDF de la OC. Subir y quitar quedan en el historial.
- **Se eliminó «Solicitar OK por mail»** (botón, modal, `App\Mail\SeguimientoOC\SolicitudOk` y su vista). El módulo vuelve a no mandar
  ningún correo.

## Exportador Excel de materiales (2026-10-14)

Botón «Exportar reporte» en el listado de materiales (solo ahí, con `SeguimientoOC/OC/Ver`). Un modal (Alpine, es un GET) elige el período:
últimos 3 o 6 meses, último año, un año calendario o todo, siempre sobre `fecha_oc_suscripta` (las OC sin esa fecha solo salen en «Todo»).
Ruta `seguimientooc.materiales.exportar` → `OrdenCompraController::exportarMateriales` → `App\Exports\SeguimientoOC\MaterialesExport`.
Incluye activas y archivadas, solo las visibles para el usuario. Columnas: Central (sedes), N° OC, proveedor, fecha de suscripción, SERV/MAT,
cond. de entrega, fecha de retiro, fecha de entrega en Central y tiempo de gestión (= `diasDeTraslado`). Retiro y entrega en Central se
pintan amarillo si entrega BAESA y negro si entrega el proveedor. La cabecera con logo y títulos queda pendiente. Cubierto por `ExportMaterialesTest`.

## Importe, duplicados y reportes de servicios y traslados (2026-10-14)

Decisión en `docs/DECISIONES.md` (2026-10-14, última entrada); detalle en `docs/updates/2026-10-14_reportes-servicios-traslados-seguimiento-oc.md`.

- **Importe:** columna `importe` (entero, nullable, siempre USD). Se carga en el alta y la edición, se ve en Datos generales y queda en el historial.
- **Duplicado:** badge «Duplicado» en el listado y el detalle cuando otra OC visible para el usuario repite el número (`OrdenCompra::numerosDuplicados`).
- **Reporte de servicios** (botón «Exportar reporte» en servicios; mismo modal de período sobre la fecha de suscripción; `ServiciosExport`, ruta
  `seguimientooc.servicios.exportar`): fecha de cada OK, N/A si el área no se necesita y días por área. **Tiempo de gestión**
  (`OrdenCompra::tiempoDeGestion`) = el mayor de los días de las áreas que ya contestaron, desde el pedido de documentación.
- **Reporte de traslados** (botón «Exportar traslados» en materiales; período sobre la **fecha de retiro**; `TrasladosExport`, ruta
  `seguimientooc.materiales.exportar-traslados`): OC de cualquier tipo con entrega a cargo de BAESA y fecha de retiro. OC, proveedor, salida
  (retiro), llegada (entrega en Central), moneda USD, valor carga (importe), origen (lugar de retiro), destino (sedes), transporte, y total del período.
- El modal de período es un parcial compartido (`_modal-exportar`).

## Versiones de archivos, límite de ingreso a planta y panel de servicios (2026-10-21)

Pedido de Producción para cerrar el módulo. Decisión en `docs/DECISIONES.md` (2026-10-21); detalle en `docs/updates/2026-10-21_versiones-ingreso-reparo-seguimiento-oc.md`.

- **Versiones de archivos:** todos los PDF de la OC (el de la OC, el de cada OK, el pedido de documentación, los pasos de Legales y el correo de
  devolución de la póliza de reparo) guardan versiones. Las colecciones de MediaLibrary ya no son `singleFile()`: subir un PDF nuevo **no borra**
  el anterior. La **versión actual** es la última subida (`OrdenCompra::archivoActual`); las anteriores (`versionesAnteriores`) se ven en un
  desplegable con fecha y quién la subió (`quienSubio`, custom property `user_id`; los PDF viejos no la tienen). **Quitar borra solo la versión
  actual** (para corregir un archivo mal subido) y la anterior vuelve a ser la actual. Todo queda en el historial con la misma columna de
  siempre. Los métodos son uno por colección: `subirVersion` / `quitarVersionActual` (`OrdenCompra::colecciones()` las lista a todas).
  Sigue siendo solo PDF, hasta 10 MB.
- **Ruta de una versión:** `seguimientooc.ordenes-compra.version` (`ordenes-compra/{id}/version/{media}`), mismo control de permiso y de área,
  y además el archivo tiene que ser de esa OC (si no, 404). Las rutas `archivo`, `ok-archivo` y `adjunto` siguen dando la versión actual.
- **Componente** `x-seguimientooc.versiones` (OC + colección): la versión actual y, debajo, el historial de las anteriores siempre a la vista
  (más chico, con el ícono de PDF en gris). Reemplazó al parcial `_ok-pdf`.
- **Dónde se ven** (ajuste del mismo día): los PDF del pedido de documentación, de cada OK y de los pasos de Legales viven **dentro de su
  modal**, que es más ancho y tiene dos columnas, **Fechas** y **Documentación** (parcial `show/_documentacion`); las cajas de la tarjeta ya
  no listan archivos. Quien solo puede ver abre el mismo modal en **modo lectura** (botón «Ver», sin campos ni Guardar). El PDF de la OC
  (que no tiene modal) y el de la devolución de reparo muestran su historial en la tarjeta.
- **Límite de ingreso a planta:** columna `fecha_limite_ingreso_planta`. Es la fecha que avisa RRHH como tope para que entre el personal
  contratado por la OC; se carga en el modal de RRHH, junto a la del OK, y se ve en su caja («Ingreso hasta …»). No dispara alertas.
- **Cajas de los OK:** muestran solo la fecha, sin el «OK» delante (el verde y el tilde alcanzan).
- **Panel de servicios:** la columna **Obra / servicio** (antes «Inicio de obra») suma debajo el **ingreso a planta**, y hay una columna nueva
  **Devolución reparo**, con «Faltan N días» / «Vence hoy» / «Venció hace N días» (`OrdenCompra::diasParaLimiteDeIngreso` /
  `diasParaDevolucionReparo`). En rojo: el ingreso a 3 días o menos (`ALERTA_INGRESO_ROJO_DIAS`) y la devolución a 15 o menos
  (`ALERTA_REPARO_PANEL_ROJO_DIAS`), también si ya vencieron; es solo el color, no cambia el semáforo. La devolución muestra «Devuelta» si
  el proveedor ya la confirmó. La sede pasó debajo del proveedor y se sacó la cuenta de OK dados («2/5»).
  - **Botones «Ingreso a planta» y «Devolución de reparo»** (`vencimiento`, en la URL; ajuste del mismo día, reemplazó a los filtros
    por vencer / vencidas y al selector «Ordenar por»): borran los demás filtros, dejan solo las OC con esa fecha (vencidas y por vencer) y
    las ordenan de la más vencida a la más lejana. Tocar el prendido lo apaga y vuelve el orden por urgencia. Con un botón prendido no se
    separa por grupos de color. La regla se repite en SQL en `Index\Search` (`DEVOLUCION_REPARO_SQL`); un test verifica que coincida con
    el modelo.
  - **El ingreso a planta deja de mostrarse con el fin real de obra cargado** (la obra terminó): no sale en la tarjeta ni con el botón.
  - Las archivadas no se tratan aparte: en la práctica una OC no se archiva hasta devolver el fondo de reparo.

## Póliza de adjudicación como la de reparo (2026-10-23)

Pedido de Producción. Decisión en `docs/DECISIONES.md` (2026-10-23); detalle en `docs/updates/2026-10-23_poliza-adjudicacion-seguimiento-oc.md`.

- **Campos:** número, fecha, **fecha en que se debe devolver** (no se carga: fin real de obra + 30 días, `OrdenCompra::fechaDevolucionAdjudicacion`)
  y **devolución confirmada por el proveedor** (`poliza_adjudicacion_devolucion_ok_proveedor`), que puede llevar el PDF del correo (adjunto
  `poliza_adjudicacion_devolucion`, con versiones). La columna `poliza_adjudicacion_vencimiento` **ya no existe**.
- **Aviso en el detalle** (`alertaDeAdjudicacion`): mismos umbrales que reparo, en constantes propias (`ALERTA_ADJUDICACION_AMARILLO_DIAS` 15,
  `ALERTA_ADJUDICACION_ROJO_DIAS` 3). Se apaga al cargar la devolución confirmada.
- **Panel de servicios:** la columna «Devolución reparo» perdió el rótulo y muestra dos renglones: **Garantía de adjudicación** arriba y
  **Fondo de reparo** abajo, cada uno con «Devuelta» o los días (`diasParaDevolucionAdjudicacion` / `diasParaDevolucionReparo`), en rojo a
  15 días o menos (`ALERTA_ADJUDICACION_PANEL_ROJO_DIAS`). Botón nuevo **«Devolución de adjudicación»** (`vencimiento=adjudicacion`), con la
  regla repetida en SQL (`DEVOLUCION_ADJUDICACION_SQL`).

## Transportista, línea de tiempo del traslado y «Acta Inicio» (2026-11-20)

Pedido de Producción. Decisión en `docs/DECISIONES.md` (2026-11-20); detalle en `docs/updates/2026-11-20_linea-de-tiempo-traslado-seguimiento-oc.md`.

- **Nombre del transportista** (`transportista_nombre`, texto libre): aparece en el modal de Entrega solo si la entrega es de BAESA y el
  traslado es «Transportista». Si el traslado pasa a otro tipo, se borra al guardar. Se ve como «Transportista · nombre» en la tarjeta y en el
  panel.
- **Línea de tiempo del traslado BAESA** (cualquier tipo de traslado): del **retiro** a la **entrega en Central**, con **eventos intermedios**
  (tabla `orden_compra_eventos_traslado`, modelo `OrdenCompraEventoTraslado`): texto libre y fecha opcional, que si está va entre el retiro y la
  entrega en Central. Se agregan, editan y borran desde `Show\LineaDeTiempo` (anidado en la tarjeta Entrega, permiso `SeguimientoOC/OC/Editar`);
  cada alta, cambio y baja queda en el historial como «Evento del traslado». Del otro lado, el modal de Entrega no deja mover el retiro después
  del primer evento con fecha ni la entrega en Central antes del último.
- **Orden** (`OrdenCompra::lineaDeTiempo`): por fecha; un evento sin fecha queda justo después del que se cargó antes que él (o al principio
  si es el primero). A igual fecha, por orden de carga.
- **Panel de materiales:** la fila «Retiro → Central · N días» pasó a ser una mini línea con puntos (retiro, eventos, Central; hueco = sin
  fecha), con el texto del evento al pasar el mouse. Solo lectura.
- **«Inicio real de obra» pasa a decir «Acta Inicio»** (tarjeta, modal, historial). La columna sigue siendo `fecha_inicio_real_obra`.

## Formulario de carga (requisitos)

- **Alta con lo básico**, igual para servicios y materiales: el formulario **no** cambia según el tipo.
  Campos básicos a definir con el usuario (número de OC, tipo, proveedor, sedes, quién entrega, fecha de OC suscripta).
- **Edición y detalle** (`edit` / `show`) muestran las opciones completas: fechas de obra, OK de cada área, pólizas.
- Sigue sin haber campos obligatorios ni validación del número de OC.

## Datos de ejemplo

`php artisan db:seed --class=SeguimientoOCEjemploSeeder` crea 90 OC falsas (55 servicios, 35 materiales) en el área de
un usuario con el rol `SeguimientoOC/OC/Administrar` y sus subáreas, con proveedores y sedes que ya existan. Se puede
repetir: antes de crear borra las que generó antes (las reconoce por el prefijo `[Ejemplo] ` en `observaciones`). No corre en
producción y no está en `DatabaseSeeder`. Se descarta cuando Producción valide el modelo y pase el Excel real.

## Comando de instalación (hecho)

El alta del módulo **no** se hace con seeder (decisión registrada en `docs/DECISIONES.md`, 2026-10-07). Se hace con un comando artisan
**específico de este módulo** (`App\Console\Commands\SeguimientoOCInstalar`; si aparece un segundo módulo que lo necesite, se generaliza).
Se corre una vez, en producción, **después de crear la base y completar `DB_*_SEGUIMIENTOOC` en el `.env`** (si no conecta, avisa y corta).
Pide confirmación en cada paso y se puede repetir sin duplicar nada:
1. Correr las migraciones: `--database=seguimientooc --path=database/migrations/SeguimientoOC`.
2. Dar de alta el módulo en la tabla `modulos` (base `usuarios`).
3. Crear los roles/permisos: `SeguimientoOC/Acceso` (`OC/Ver`) y `SeguimientoOC/OC/Administrar` (`OC/Crear`, `OC/Editar`).
   El permiso `OC/Eliminar` que existe en dev **no se crea**: el módulo no borra OC (se archivan).
4. Asignar los dos roles al usuario `--usuario` (por defecto el 156).

Al final recuerda `php artisan storage:link` (para que se vean los PDF). Cubierto por `InstalarTest`.

## Módulo, permisos y roles (definidos)

Siguen el patrón de Automotores/Tickets (guard `web`; modelos `App\Models\Usuarios\Role` y `Permission`).
Los **permisos** son granulares y los **roles** los agrupan: a los usuarios se les asignan roles, no permisos.

| Rol | Permisos | Para qué |
|-----|----------|----------|
| `SeguimientoOC/Acceso` | `SeguimientoOC/OC/Ver` | Entrar al módulo y consultar (solo lectura) |
| `SeguimientoOC/OC/Administrar` | `SeguimientoOC/OC/Crear`, `/Editar`, `/Eliminar` | Cargar y modificar OC |

Las rutas se protegen con `role:SeguimientoOC/Acceso` (como `routes/automotores.php`) y las acciones con `permission:`.
Fila en `modulos`: nombre `SeguimientoOC`, estado `activo`. El nombre en minúscula (`seguimientooc`) es el de `routes/seguimientooc.php`.

**En desarrollo** (2026-10-07) se levantó por tinker: fila del módulo, 4 permisos, 2 roles, y los dos roles asignados al
usuario 156 con `assignRole` (sin pisar los que ya tenía). Esos mismos pasos, con confirmaciones, son los que hará el
comando de instalación.

## Vistas y componentes (rediseño del 2026-10-08)

El detalle de la decisión está en `docs/DECISIONES.md` (2026-10-08) y el de los cambios en `docs/updates/2026-10-08_rediseno-visual-seguimiento-oc.md`.

| Pantalla | Cómo se arma |
|----------|--------------|
| Panel (`index`, uno por tipo) | `Index\Search`: barra única (tipo con cantidades, búsqueda, activas/archivadas), fila de filtros, contadores de alerta y una tarjeta por OC agrupadas por urgencia. |
| Detalle (`show`) | Dos columnas: ficha, PDF e historial a la izquierda; a la derecha, en servicios, OK de las áreas (con el aviso de alerta), fechas y pólizas; en materiales, entrega y anticipo financiero; y los mensajes. |
| Alta y edición | `_formulario` por secciones; el proveedor se elige con `Formulario\BuscadorProveedor`. |

**Componentes Blade del módulo** (`resources/views/components/seguimientooc/`):

- `tarjeta`: marco de las tarjetas del detalle (título, insignia, acciones, «Guardado» y el botón Editar, que respeta `SeguimientoOC/OC/Editar`).
- `pie-modal`: Cancelar / Guardar de los modales.
- `dato`: par etiqueta/valor; sin valor muestra una raya tenue.
- `insignia-requerida`: Requerida / No requerida / Sin definir de una póliza.
- `guardado` y `campo-fecha` ya existían.

**Buscador de proveedor** (`App\Livewire\SeguimientoOC\OrdenesCompra\Formulario\BuscadorProveedor`): busca por razón social, fantasía o CUIT
(desde dos letras, hasta ocho resultados, sin los de estado «Eliminado»), y deja el elegido en un input oculto `proveedor_id` que viaja con el
formulario; quien valida y guarda sigue siendo el controlador. Exige `SeguimientoOC/OC/Crear` o `/Editar`. Al tocar «Cambiar» recuerda al
anterior y permite volver a elegirlo. Cubierto por `BuscadorProveedorTest`.

**Otras notas:** `OkAreas` se redibuja con el evento `oc-actualizada` (para que el aviso de alerta siga al inicio de obra); `Search` suma un
conteo por tipo para las pestañas; el nombre del proveedor en el detalle enlaza a su ficha solo si el usuario tiene `Proveedores/Acceso` y
`Proveedores/Proveedores/Ver`; archivar y reactivar piden confirmación en el navegador; los mensajes muestran el `realname` de quien escribe.

## Decisiones de modelado ya cerradas

- `numero_oc` no es único. Ningún campo es obligatorio.
- `proveedor_id`, `area_id`, `user_id` y `sede_id` son columnas **sin constraint** (otras bases); la relación se resuelve en Eloquent.
- Los OK de RRHH, SeH, MA, tesorería y legales son fechas (vacía = pendiente). Legales tiene además dos fechas previas (2026-10-13).
- `tipo`, `entrega_a_cargo_de`, `estado_evolutivo` y `traslado_baesa` son `string` en la base; los valores válidos viven en el código
  (validación y constantes del modelo), no en un `ENUM` de MySQL ni en un `enum` de PHP (decidido el 2026-10-13).
- Migrar siempre con `php artisan migrate --database=seguimientooc --path=database/migrations/SeguimientoOC`.

## Hallazgos de la exploración

Módulo de referencia: **Automotores** (CRUD simple, sin mails ni archivos, con tests en `tests/Feature/Automotores/`).
Para mails, ver Tickets.

**Piezas que componen un módulo** (reemplazar `<Modulo>` por el nombre):

| Pieza | Dónde |
|-------|-------|
| Modelos | `app/Models/<Modulo>/` (con `protected $connection`) |
| Controladores | `app/Http/Controllers/<Modulo>/` |
| Vistas | `resources/views/<modulo>/` |
| Rutas | `routes/<modulo>.php` (en minúscula) |
| Migraciones | `database/migrations/<Modulo>/` |
| Seeder del módulo | `database/seeders/<Modulo>ModuleSeeder.php` (inserta en tabla `modulos`) |
| Sidebar | entrada en `config/sidebar.php` (`permission_check`, submenú con `permission`) |
| Conexión | `config/database.php` + `DB_DATABASE_<MODULO>`, `_USERNAME_`, `_PASSWORD_` en `.env` / `.env.example` |

**Cómo se carga:** `routes/web.php` recorre los `Modulo` con `estado != 'inactivo'` y hace `require` de
`routes/<nombre en minúscula>.php` si existe. Un módulo inactivo no carga sus rutas.

**Migraciones de base propia:** `php artisan migrate --database=<conexion> --path=database/migrations/<Modulo>`.

**Permisos:** patrón `Modulo/Accion` (ej. `Automotores/Vehículos/Ver`). Se chequean con middleware
`permission:` en el controlador, `role:Modulo/Acceso` en el grupo de rutas, `@can` en Blade y `authorize()` en Livewire.
Los permisos y roles se crean desde la UI de Usuarios, no por seeder.

**Usuarios/áreas:** viven en la base `usuarios`. Desde el modelo del módulo se relaciona con `belongsTo(User::class, ...)`;
sin joins ni FK cross-base (Eloquent resuelve la relación en PHP).

**Mails (Tickets):** Job encolado (`app/Jobs/Tickets/`) + Mailable (`app/Mail/Tickets/`), disparado vía `EmailHelper`
(`app/Helpers/EmailHelper.php`) que encola y registra en `email_logs`. Se verá recién en la etapa de mails.
