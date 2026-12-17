# Changelog

Registro de cambios a partir de Julio 2026, punto de inflexión donde el proyecto
empieza a trabajarse de forma estructurada con documentación, tests y revisión de
deuda técnica. Los cambios anteriores a esta fecha no están registrados aquí.

El formato es: `[fecha] — descripción`. Los cambios de código van con el archivo
o módulo afectado. Los cambios de infraestructura (tests, docs, config) van agrupados.

---

## 2026-12-17

### Gestión de Riesgos — la revisión inicial es sólo para la carga inicial (D-102)
- Columna `carga_inicial` en riesgos, controles, objetivos y planes, puesta por `CargaInicialSeeder` (PEIS afuera).
- Lo creado en el sistema ya no muestra el aviso, no aparece en la pantalla ni cuenta en el avance.
- Con la revisión apagada, un rechazo del comité ya no anula firmas. Detalle en `docs/updates/2026-12-17_revision-inicial-solo-carga.md`.

## 2026-12-16

### Gestión de Riesgos — ajustes de tableros, modales de asociar y reuniones de comité (D-098 a D-101)
- Tableros: «criticidad» pasa a «valor de riesgo» (vistas del panel y títulos de los reportes por gerencia y por tipo).
- Modales de asociar: «Agregar» pasa a «Asociar», se suma una línea de ayuda con link al listado, el
  filtro muestra solo gerencias y arranca en la del usuario, y el modal es más ancho.
- `ActualizacionPolicy::rechazar()`: el autor no rechaza su propia propuesta en borrador, la retira.
- Reunión realizada: el orden del día (PDF/Word) lista lo tratado (aprobado y rechazado).
- Panel de Riesgos: botón «Manual de usuario», que muestra `MANUAL_USUARIO.md` renderizado.
- Reunión de comité: documentos PDF (orden del día, acta, informe) con MediaLibrary. Detalle en
  `docs/updates/2026-12-16_ajustes-tableros-comite.md`.

### Gestión de Riesgos — manual de usuario al día (docs)
- `docs/modulos/gestionriesgos/MANUAL_USUARIO.md` revisado completo contra D-060 a D-097: menú
  lateral y contadores, todo nace en borrador, cancelar envío y rechazo del comité con destino,
  valor en tres escalones (inherente, residual, gestionado) con piso 1 y eje del control, aviso de
  cobertura, alcance y Tablero del panel, cambio de área, asociar riesgos desde control y plan,
  tarjetas y modal de tareas, fecha obligatoria, reuniones realizadas/en curso y orden del día en
  Word, y los errores nuevos de la revisión inicial. Reuniones de comité pasa a sección propia (§14).

### Gestión de Riesgos — reuniones de comité: lo que mandó mi gerencia (D-096)
- **Bloque «Lo que \<gerencia\> mandó al comité» en el panel de reuniones:** lo enviado que espera
  decisión, haya o no una reunión programada.
- **Cada reunión del historial cuenta cuántas resoluciones fueron de la gerencia.** En la ficha, esas
  filas se marcan y se pueden dejar solas con «Solo \<gerencia\>».
- **Admin, comité e Integridad eligen la gerencia.** Se recuerda junto con la de los listados.
- El bloque arranca plegado, con la cantidad en el encabezado.
- Detalle: `docs/updates/2026-12-16_comite-mi-gerencia.md`.

### Sidebar — contadores en el menú lateral (Gestión de Riesgos, D-097)
- **Los ítems del menú pueden mostrar un número**, declarado en `config/sidebar.php` con la clave
  `contador`.
- **Pendientes:** violeta, con lo que hay para decidir.
- **Vencimientos:** rojo con las tareas vencidas o amarillo con las que vencen en 30 días.
- **Menú plegado:** punto en el título del módulo, del color más urgente.

### Gestión de Riesgos — los listados arrancan en la gerencia del usuario (D-095)
- **Riesgos, Controles, Objetivos y Planes arrancan filtrados por la gerencia del usuario.**
  Admin, comité e Integridad arrancan en "Todas".
- **La gerencia elegida se recuerda en la sesión** y se comparte entre los cuatro listados.
  Un link con la gerencia en la URL manda.
- **En Objetivos, los PEIS se ven con cualquier gerencia elegida.**

### Gestión de Riesgos — revisión inicial: lo que pasa a ser obligatorio (D-094)
- **Pasan a error (bloquean completar):** control sin cuestionario, control sin eje, plan sin
  valor estimado y plan con tareas sin fecha.
- **Una fecha propuesta en la tarea, enviada a comité, deja al plan en curso.** Si el comité la
  rechaza, se anula la firma del plan (`DetectorInconsistencias`).
- **Se quita la advertencia "el control mitiga 0":** el valor sale del cuestionario.
- **Con la eliminación propuesta, el checklist ya no da los temas por resueltos.** Muestra "Se
  propone eliminarlo", en borrador o enviada a comité. Un arreglo en borrador ya no deshabilita
  «Enviar a comité y completar».
- Guía de la revisión inicial actualizada.

### Gestión de Riesgos — la revisión inicial de cada ficha es un checklist lateral (D-093)
- **El aviso de la ficha queda en una línea,** con el botón «Ver qué falta».
- **Panel lateral con todos los ítems:**
  - cada ítem tiene un estado vivo (falta / propuesto en borrador / enviado a comité / listo), qué
    es, por qué importa y un botón que abre el bloque de la ficha donde se arregla (evento
    `revision-arreglar`) o lleva a Recalcular;
  - al pie, completar la revisión;
  - en el plan, las tareas sin fecha o vencidas se abren desde su ítem (`PendientesFicha` y doce
    bloques de las fichas).

### Gestión de Riesgos — las tareas se trabajan desde el plan (D-092)
- **Tarjetas de tarea en el plan:** muestran las propuestas pendientes de la tarea (por ejemplo
  "Avance 40% → 80% · enviado a comité"), su última novedad y la acción Cargar fecha /
  Actualizar avance (`GestionTareas`).
- **Modal de la tarea:** una columna con los datos en una línea y la ficha compacta embebida (aviso,
  propuestas en una línea con sus acciones, edición). Las notas quedan en la página de la tarea
  (`Modal/DetalleTarea`, `FichaTarea` compacto, `propuesta-pendiente` compacto).
- El aviso "Sin fecha" o "Vencida" no se muestra si ya hay una propuesta de fecha o avance.

### Gestión de Riesgos — la tarea se revisa con su plan en la revisión inicial (D-091)
- **Revisión inicial:** se van la pestaña "Tareas" y la card de la ficha de tarea. El plan suma las
  advertencias `tareas_sin_fecha` y `tareas_vencidas`, que nombran las tareas. Las tareas borradas
  (rechazadas) dejan de contar para el plan (`DetectorInconsistencias`, `RevisionInicial\Index`).
- **Fix:** las firmas viejas de tareas ya no rompen la reapertura tras un rechazo. `plan.sin_valor`
  lleva al bloque Valor.
- **Tareas sin fecha o vencidas a la vista:** en la lista del plan, una tarea sin fecha lleva la
  marca "Sin fecha". El modal y la ficha de la tarea avisan qué falta. El modal trae un atajo,
  «Cargar fecha» o «Actualizar», que abre la ficha con la edición ya abierta (`?editar=1`,
  `FichaTarea`, `Modal/DetalleTarea`).
- Guía de la revisión inicial y manual actualizados.

### Gestión de Riesgos — borradores visibles en su columna, con tope en la gerencia (D-090)
- **Visibilidad de borradores y borrados:** los ven el área del elemento, sus sub-áreas y sus
  ancestros hasta la gerencia. Las sub-áreas pasan a ver lo de su coordinación y su gerencia. Lo que
  está por encima de una gerencia deja de ver sus borradores. Ver no habilita editar (`Area`,
  `UsuarioGestionRiesgos`, `HasVisibilityScope`, `view()` de las cinco Policies de entidad).
- **Manual:** tabla de visibilidad actualizada. Se corrige «Enviado a comité», que ya era público.
- Detalle: [updates/2026-12-16_columna-borradores.md](updates/2026-12-16_columna-borradores.md).

## 2026-12-15

### Gestión de Riesgos — dónde se ve cada escalón del valor (D-089, etapa 2 de D-088)
- **Listado, modales, Pendientes y riesgos de un control, objetivo o plan:** inherente → gestionado.
  El listado ordena por los dos.
- **Reportes por gerencia y por tipo, y su Excel:** se suma la criticidad gestionada.
- **Resumen y Tablero:** KPIs en tres pasos, barras de evolución por escalón, tres donas, criticidad por
  gerencia en los tres escalones y la reducción partida entre controles y planes.
- **Matrices de calor:** tres (inherente, residual y gestionada), con la posición real de cada riesgo
  (`Riesgo::ejesPorEscalon()`). Ya no hay simulación.
- **Fix:** los modales de control, objetivo y plan hacían lazy-loading al calcular el valor de sus riesgos.
- Detalle: [updates/2026-12-15_riesgo-gestionado.md](updates/2026-12-15_riesgo-gestionado.md).

### Gestión de Riesgos — inherente, residual y gestionado (D-088, etapa 1)
- **Cálculo:** el residual descuenta sólo los controles, por eje; un control de ambos mitiga la mitad
  hacia abajo en cada eje. El nuevo **gestionado** descuenta además los planes aprobados, según su
  avance y sobre lo que dejaron los controles (`Riesgo`).
- **Ficha del riesgo:** la card «Valor del riesgo» muestra los tres escalones y la cuenta por eje. Las
  previews de controles y planes muestran residual y gestionado.
- **Pendiente (etapa 2):** el valor «oficial» en listados, panel, Tablero, reportes y export.
- Detalle: [updates/2026-12-15_riesgo-gestionado.md](updates/2026-12-15_riesgo-gestionado.md).

## 2026-12-10

### Gestión de Riesgos — panel con alcance y Tablero
- **Alcance del panel (D-086):** cualquiera elige ver su área, su gerencia o toda la empresa, o una
  gerencia puntual. El recorte vale para todas las pestañas y los Excel (`FiltrosReporte::idsAreas`).
- **Pestaña Tablero (D-087):** KPIs con porcentaje y gráficos de riesgos, controles, planes, evolución
  y comité. Un clic en una gerencia acota el panel a ella (`ReporteTablero`).
- **Infraestructura:** dependencia `chart.js`, con carga diferida, componente Alpine `grafico` y tarjeta
  `<x-gestionriesgos.grafico>`. La matriz de calor pasa a ser un parcial compartido.
- Tests: `AlcancePanelTest`, `TableroTest`.

## 2026-12-09

### Gestión de Riesgos — tanda de 11 ajustes (A–D)
- **Fichas:**
  - el lateral ya no tiene scroll propio;
  - el modal de Actividad se superpone al menú;
  - aviso antes de que una tarea quede borrada;
  - el recálculo muestra las preguntas que cambiaron.
- **Residual:** no baja de 1 (D-080), y la ficha avisa si un riesgo crítico o moderado no tiene cobertura en plazo (D-081).
- **Controles:** asociar y quitar riesgos desde la ficha del control (D-082).
- **Comité:**
  - el rechazo pide reunión y destino (borrador o borrado), y se puede cancelar un envío (D-083);
  - una reunión se marca realizada a mano y la en curso dictamina desde su orden del día, con la reunión preseleccionada (D-084);
  - el orden del día también sale en Word (D-085, `phpoffice/phpword`).

Detalle en `docs/updates/2026-12-09_tanda-ajustes-diciembre.md`.

## 2026-12-04

### Gestión de Riesgos — tanda de ajustes de cierre
"Validar" se lee "Enviar a comité" y la revisión inicial se "marca como completa" (D-074); el rol pasa a Unidad de Integridad (D-075);
un riesgo nace con 1-1 (D-076); su responsable es el gerente de su gerencia (D-077); las tareas viven dentro de un plan, sin listado
propio, y sin plan quedan borradas (D-078); el listado de planes marca y filtra los que tienen tareas vencidas (D-079).
`docs/updates/2026-12-04_ajustes-cierre-gestion-riesgos.md`.

### Gestión de Riesgos — card «Por validar» en las fichas
Arriba de Actividad, sólo cuando hay algo para validar: las propuestas en borrador y los elementos nuevos que vinculan,
de a uno o todo junto ("enviar al comité"). En borrador, abre la validación en cascada. D-073, `docs/updates/2026-12-04_todo-nace-en-borrador.md`.

### Gestión de Riesgos — todo lo que crea o propone el responsable primario nace en borrador
Las propuestas de cambio del responsable primario y la tarea que crea desde un plan nacen en borrador.
Validar es su "enviar al comité". El comité no cambia. D-072, `docs/updates/2026-12-04_todo-nace-en-borrador.md`.

### Gestión de Riesgos — asociar y quitar riesgos desde el plan
La ficha del plan permite asociar y quitar riesgos. Cada alta o baja es un cambio del riesgo (como desde el objetivo, D-055):
en borrador se aplica, si no queda propuesta en el riesgo. D-071, `docs/updates/2026-12-04_riesgos-desde-el-plan.md`.

## 2026-12-03

### Gestión de Riesgos — reuniones de comité con orden del día
Las reuniones se pueden programar a futuro: la próxima muestra como orden del día lo que espera al comité en Pendientes
(Altas / Cambios / Bajas, PDF descargable) y la ficha de cada reunión separa lo resuelto igual. Las ve todo el módulo; al aprobar
solo se eligen reuniones de hoy o pasadas. D-070, `docs/updates/2026-12-03_reuniones-comite-orden-del-dia.md`.

### Gestión de Riesgos — Oficial de Cumplimiento y cambio de gerencia validado por el destino
Rol nuevo `GestionRiesgos/OficialDeCumplimiento` (asesores de integridad: Munafó, Cufré): ve todas las áreas, crea planes y tareas en su
área y en riesgos de corrupción propone planes y cambios en sus planes, sin validar ni aprobar. Un cambio de área a otra gerencia ahora lo
valida el destino, para todos. `tipos_riesgo.admite_peis` pasa a `es_integridad`. D-068, D-069,
`docs/updates/2026-12-03_oficial-de-cumplimiento.md`.

### Gestión de Riesgos — fecha de tarea, nombre real, cambio de área y listados
La tarea tiene fecha obligatoria (error en la revisión inicial); el módulo muestra y graba `realname` (migración de datos que además
destraba propuestas aplicadas que figuraban pendientes); el área/gerencia de cualquier elemento se cambia por propuesta; los listados
comparten filtros (gerencia, área, responsable), arrancan sin filtro de área y muestran los PEIS. D-062 a D-065,
`docs/updates/2026-12-03_gestion-riesgos-mejoras.md`.

### Gestión de Riesgos — renombre del módulo Auditoría
El módulo Auditoría pasa a llamarse Gestión de Riesgos en todas las capas: namespaces, permisos y roles (`GestionRiesgos/...`), conexión,
base (`gestionriesgos`), rutas y URL (`/gestionriesgos`), vistas, comando (`gestionriesgos:instalar`) y grupos de tests. El rol Auditor
conserva el nombre. Ver `docs/DECISIONES.md` (2026-12-03) y `docs/updates/2026-12-03_renombre-gestion-riesgos.md`.

## 2026-12-02

### Auditoría — reuniones de comité
Nueva entidad Reunión de comité (N° y fecha) con ABM y ficha para coordinación del comité y admin (`Auditoria/Comites/Gestionar`). Las
aprobaciones, los cambios y bajas establecidos por el comité y las cargas posteriores se asocian a una reunión elegida de un select (opcional),
en lugar de N° y fecha sueltos. El rol pasa a `Auditoria/CoordinacionComite`. Ver D-061 y `docs/updates/2026-12-02_reuniones-comite.md`.

### Tests — bases `*_testing` aisladas, candado y grupos de Auditoría
Los tests dejan de correr contra las bases de dev: cada conexión apunta a `<modulo>_testing`, el `TestCase` aborta si alguna no lo es, y
`tests:preparar-bases` las rearma solo cuando cambian las migraciones (con una base mínima en `database/seeders/Testing/`). Se van el vaciado
por test de Auditoría y el `RefreshDatabase` que pisaba `plataforma_dev`. Conexiones persistentes en tests y 9 grupos `auditoria-*`. Suite
completa de más de 7 min a ~3 min. Fixes de paso: migración duplicada de Documentos, estados de Concursos, `Modulo::getEstados()`. Ver
`docs/updates/2026-12-02_tests-bases-aisladas.md`.

### Usabilidad — usuarios desde el rol, login al buscador y «Sistemas»
El modal «Usuarios» de cada rol en el detalle del módulo (y Editar Rol) permite agregar (con buscador) y quitar usuarios; queda en el historial del usuario. El login lleva al
buscador (`/`) y no al espacio de Sistemas. Ese espacio deja de llamarse «dashboard»: ruta `home.sistemas` (`/home/sistemas`, con redirect
desde la URL vieja) y componentes `App\Livewire\Sistemas\*`; además se compacta su pantalla. Ver
`docs/updates/2026-12-02_usabilidad-roles-sistemas.md`.

## 2026-12-01

### Auditoría — integración del módulo de riesgos (módulo 14)
El proyecto standalone de auditoría pasa a plataforma: base `auditoria` con esquema consolidado, áreas y usuarios reales
(`Auditoria\Area` sobre `usuarios.areas`, tope de Auditoría en la tabla `gerencias`), roles `Auditoria/Acceso|Colaborador|ResponsablePrimario|Comite|Auditor|Admin`
con permisos granulares por recurso, layout y menú de plataforma, y `php artisan auditoria:instalar` (migraciones, módulo, permisos,
organigrama, roles iniciales y carga inicial del Excel con ids reales). Toca el core: trait `UsuarioAuditoria` en `User`,
`Gate::before` sin efecto sobre Auditoría, `SidebarService` con permisos múltiples por ítem, `AuthorizesRequests` en el `Controller`
base. Ver `docs/DECISIONES.md` (2026-12-01), `docs/modulos/14-AUDITORIA.md` y `docs/updates/2026-12-01_integracion-auditoria.md`.

## 2026-11-20

### Seguimiento de OC — transportista, línea de tiempo del traslado BAESA y «Acta Inicio»
Nombre del transportista a mano cuando el traslado de BAESA es por transportista. Línea de tiempo del traslado (retiro → eventos libres
con fecha opcional → entrega en Central), editable en el detalle con historial y visible en chico en el panel de materiales. «Inicio real de
obra» pasa a decir «Acta Inicio». Ver `docs/updates/2026-11-20_linea-de-tiempo-traslado-seguimiento-oc.md`.

## 2026-11-10

### Usuarios — Historial de cambios y log de accesos completo
Se instala `spatie/laravel-activitylog` v4 (v5 exige PHP 8.4) con la tabla `activity_log` en la base
general `plataforma` (infraestructura transversal, como `media` y `email_logs`). Se registran alta, edición (valor anterior → nuevo), baja, restauración y roles
agregados/quitados (`User::sincronizarRoles()`), visibles en la ficha del usuario. El middleware
`LogUserActivity` se reemplaza por el listener `RegistrarAccesoUsuario` (suma logout, login fallido,
login con 2FA y resets por mail/perfil). `ResetPasswordModal` ahora exige `Usuarios/Usuarios/Editar`
(antes no chequeaba permiso). Ver `docs/DECISIONES.md` (2026-11-10) y
`docs/updates/2026-11-10_historial-usuarios.md`.

### Usuarios — `app:split-user-names` reescrito
El comando no funcionaba: el modelo `llama-3.1-8b-instant` ya no existe en Groq, `chunk()` salteaba
usuarios (modificaba las columnas del filtro), no reintentaba ante el límite de uso (429) y guardaba
texto generado por el modelo. Ahora usa `openai/gpt-oss-120b` (configurable con `GROQ_MODELO`,
`config/services.php`), el modelo solo indica cuántas palabras son apellido y el corte se hace sobre
el `realname` original. Por defecto es vista previa; `--aplicar` guarda vía `$user->update()` (queda
en el historial). Probado contra Groq real sin guardar: 50/50 casos difíciles correctos.

### Limpieza — migraciones legacy duplicadas
Se borran cuatro migraciones de la raíz que creaban `users`, `sessions`, `password_reset_tokens`,
roles/permisos, 2FA y `personal_access_tokens` en `plataforma` (todo eso vive en `usuarios`; en prod
figuraban `Pending`), y `Usuarios/…create_failed_jobs_table` (los jobs fallidos van a `plataforma`).
Ver `docs/DECISIONES.md` (2026-11-10, limpieza de migraciones legacy).

Se actualiza la versión del stack en `CLAUDE.md`, `ARQUITECTURA.md` y agentes (Laravel 13 / Livewire 4),
y `composer.json` pasa de `php ^8.2` a `^8.3` (mínimo real de Laravel 13; producción corre 8.3.36).
El `TestCase` suma la conexión `mysql` a las transacciones de los tests.

## 2026-10-23

### Seguimiento de OC — póliza de adjudicación como la de reparo
La póliza de adjudicación se debe devolver 30 días después del fin real de obra (se calcula; se eliminó el vencimiento manual) y suma la
devolución confirmada por el proveedor con PDF. En el panel de servicios, adjudicación y reparo comparten columna en dos renglones, con un
botón por cada una. «Fin real de obra» pasa a «Fin real de obra (act prov)». Ver `docs/updates/2026-10-23_poliza-adjudicacion-seguimiento-oc.md`.

## 2026-10-21

### Seguimiento de OC — versiones de archivos, límite de ingreso a planta y vencimientos en el panel
Todos los PDF de la OC guardan versiones (subir uno nuevo no borra el anterior). RRHH suma el límite de ingreso a planta. El panel de servicios
muestra los días al límite de ingreso y a la devolución de la póliza de reparo, con orden y filtro por vencer / vencidas. Las cajas de los OK
ya no dicen «OK». Ver `docs/updates/2026-10-21_versiones-ingreso-reparo-seguimiento-oc.md`.

## 2026-10-14

### Seguimiento de OC — importe, duplicados y reportes de servicios y traslados
Campo `importe` (USD), aviso «Duplicado», «Compra externa» → «Comercio exterior», reporte Excel de servicios (tiempo de gestión por área) y
reporte de traslados. Ver `docs/updates/2026-10-14_reportes-servicios-traslados-seguimiento-oc.md`.

### Seguimiento de OC — exportador Excel de materiales
Botón «Exportar reporte» en el listado de materiales: un modal elige el período (3 meses, 6 meses, último año, un año o todo; sobre la fecha de
suscripción) y descarga un .xlsx con las OC de materiales visibles, activas y archivadas. Ver `docs/updates/2026-10-14_exportador-materiales-seguimiento-oc.md`.

## 2026-10-13

### Seguimiento de OC — seguimiento de la entrega en materiales
Las OC de materiales suman fecha de entrega con semáforo (rojo a 3 días, amarillo a 10), estado evolutivo, lugar de retiro,
peso y dimensiones y, si entrega BAESA, traslado y fechas de retiro y de entrega en Central (con los días de traslado).
La póliza de anticipo pasa a ser «anticipo financiero» (sí/no + fecha de pago). El panel de materiales se ordena por urgencia.
Ver `docs/updates/2026-10-13_materiales-seguimiento-oc.md` y `docs/DECISIONES.md` (2026-10-13).

### Seguimiento de OC — servicios y materiales como dos pantallas, y filtros en el panel
El sidebar pasa de enlace directo a dos subsecciones (`config/sidebar.php`); cada tipo tiene su listado con URL propia
(`seguimientooc.servicios.index` / `seguimientooc.materiales.index`, desaparece `seguimientooc.ordenes-compra.index`) y «Volver al
Listado» respeta el tipo. El panel suma filtros: rango de fechas, sede, estado evolutivo (materiales) y OK pendiente (servicios).
La vista del panel se partió en un parcial por tipo. La tabla sigue siendo una sola.

### Seguimiento de OC — servicios: OK por área, pedido de documentación, Legales en tres pasos y póliza de reparo
Cada bloque de OK se edita en su propio modal; el pedido de documentación lleva fecha y PDF y es la base del conteo de días de cada área;
Legales tiene tres fechas; se suma el inicio real de obra; la fecha de devolución de la póliza de reparo se calcula (fin real + 1 año) y
avisa en el detalle a 15 y 3 días, con PDF del correo de devolución. Se elimina «solicitar OK por mail». El semáforo de servicios no cambia.

## 2026-10-08

### Seguimiento de OC — rediseño visual del panel, el detalle y el formulario
El listado pasa de tabla a panel de tarjetas agrupadas por urgencia; el detalle va en dos columnas con tarjetas
compartidas y un aviso de alerta en los OK; el formulario se ordena por secciones y elige el proveedor con un
buscador Livewire (sin los proveedores eliminados). Sin cambios de reglas, rutas ni permisos.
Ver `docs/updates/2026-10-08_rediseno-visual-seguimiento-oc.md` y `docs/DECISIONES.md` (2026-10-08).

## 2026-10-07

### Livewire — URLs de assets y update duplicaban el path de la raíz forzada
Se elimina el parche de prefijo en `routes/web.php` (`setUpdateRoute`/`setScriptRoute` con `LIVEWIRE_URL_PREFIX`)
y la variable del `.env.example`. Con Livewire 4 el prefijo manual duplicaba `/plataforma` en `data-update-uri`;
en producción solo andaba porque el parche compensaba el duplicado. Ver `docs/DECISIONES.md` (2026-10-07).
Requiere que `APP_INTERNAL_URL_DEV` en cada `.env` local coincida con la URL real de entrada.

## 2026-09-18

### Proveedores — Cambio de `cuit` de bigint a varchar(30), soporte a identificadores extranjeros
Implementa `docs/archivo/CAMBIO_TIPO_CAMPO_CUIT.md` y la política definida en `docs/DECISIONES.md`
(2026-09-17). Tres etapas, cada una con su test:

- Migración `proveedors.cuit` de `bigint` a `varchar(30)` (sin `doctrine/dbal`, Laravel 13 lo
  soporta nativo) + factory ajustado para generar CUIT alfanumérico.
- Sanitización (trim de guiones/barras/espacios/puntos + mayúsculas) y validación nueva
  (`required|string|min:6|max:20|regex:/^[A-Z0-9]+$/`) en alta/edición de `ProveedorController`,
  con JS cosmético de mayúsculas en los formularios. De paso, fix de un bug preexistente en
  `store()` (`Undefined array key "webpage"` cuando el campo quedaba vacío).
- `AuthController::generateToken()` (API JWT del Portal de Proveedores) alineado con
  `validateProvider()`: valida `cuit` como string y lo normaliza a mayúsculas antes de la query y
  del payload del token.

Suite completa: 185 passed / 3 failed (mismos 3 preexistentes de Concursos, tabla
`oferta_documentos` faltante en la base de test — ajenos a este cambio).

**Pendiente:** activación en producción (backup + migración manual + verificación del login
externo) — ver runbook en el plan de la sesión.

## 2026-09-16

### Upgrade — Merge de `upgrade/laravel-13` a `main` (escalón 2.5, cierre del upgrade)
Confirmado que producción ya corre PHP 8.3+, se destraba la pausa registrada el 2026-09-04. Suite
completa verificada una vez más antes de mergear: 175 passed / 3 failed (mismos 3 preexistentes de
siempre). Merge `--no-ff` de `upgrade/laravel-13` a `main`, rama borrada. `main` queda en Laravel
13.30.1. Detalle completo en `docs/updates/2026-09-03_upgrade-laravel-13.md`.

## 2026-09-04

### Upgrade — Laravel 12 a 13 (escalón 2 de 2, código y tests cerrados)
`laravel/framework` v12.69.1 → v13.30.1, en la rama `upgrade/laravel-13`. Trabajado en detalle en
`docs/updates/2026-09-03_upgrade-laravel-13.md`.

- `innoge/laravel-msgraph-mail` 1.4.0 → 2.0.0, `livewire/livewire` 3.8.7 → 4.4.3 (con ajuste de
  firma en `Livewire::setUpdateRoute()`/`setScriptRoute()` en `routes/web.php` por el nuevo
  parámetro `$path` de Livewire 4, preservando el prefijo custom que necesita producción).
- Paquetes que quedaron atados al mismo bump del framework: `spatie/laravel-permission` 6.20.0 →
  8.3.0 (paquete de permisos, axioma 2 — revisado el changelog, sin cambios en los métodos de uso
  común), `laravel/jetstream` 5.3.7 → 5.5.3, `laravel/fortify` 1.27.0 → 1.39.0, `laravel/sanctum`
  4.1.1 → 4.3.3 (no usado en rutas activas), `laravel/tinker` 2.10.1 → 3.0.2, `laravel/sail`
  1.43.1 → 1.67.0 (dev).
- Suite completa y smoke test manual verificados sin regresiones: login/sesión, Livewire de los
  módulos grandes, endpoint JWT del Portal de Proveedores, y **envío real de email** — quedaba
  pendiente de todo el recorrido 11→12→13, se probó en este cierre sin problemas.
- **El merge de `upgrade/laravel-13` a `main` queda pausado**: producción corre PHP 8.2 y Laravel
  13 necesita 8.3+. Ver `docs/DECISIONES.md` (2026-09-04). Retomar cuando se actualice el PHP de
  producción.

## 2026-09-03

### Upgrade — Laravel 11 a 12 (escalón 1 de 2 hacia Laravel 13)
`laravel/framework` v11.45.1 → v12.69.1, en la rama `upgrade/laravel-13`. Trabajado en detalle en `docs/updates/2026-09-03_upgrade-laravel-13.md`.

- Paquetes que quedaron atados al mismo bump (no resolvían contra Laravel 12 en su versión anterior): `maatwebsite/excel` 3.1.56 → 4.0.2, `barryvdh/laravel-dompdf` 2.2.0 → 3.1.2, `pestphp/pest` 2.36.0 → 4.7.8 (trae PHPUnit 10 → 12).
- **Parche de seguridad de paso**, sin relación con el upgrade: RCE crítica en `livewire/livewire` 3.6.3 → 3.8.7, y dos vulnerabilidades más en `spatie/laravel-medialibrary` 11.13.0 → 11.23.7.
- Migrados los 66 tests que usaban `/** @test */` (ya no soportado por PHPUnit 12) al atributo `#[Test]`, en 34 archivos de `tests/Feature/`.
- Suite completa y smoke test manual (login, flujos de todos los módulos, exports a Excel y PDF, endpoint JWT del Portal de Proveedores) verificados sin regresiones. Envío real de email queda para probar al final del recorrido completo (no se tocó nada del mailer en este escalón).
- Pendiente, sin bloquear el resto del upgrade: `firebase/php-jwt` tiene una vulnerabilidad de severidad baja, se encara aparte por tocar el JWT del Portal de Proveedores (núcleo sagrado); un test flaky preexistente en `BusquedaTest` (colisión de `legajo` contra datos reales) quedó anotado, sin arreglar.

## 2026-08-25

### Eliminación de módulos deprecados Fichadas y Mesa de Entradas
Ambos módulos nunca se usaron en producción y estaban marcados como deprecados desde hace tiempo. Se elimina todo el código: rutas, controllers, modelos, vistas, componente Livewire de Fichadas, migración de Mesa de Entradas, y las referencias cruzadas (`User::fichadas()`, `SidebarService`, `config/sidebar.php`, sidebar de navegación, `SyncModuleData`, `tests/TestCase.php`). Se quitan también las conexiones y variables de entorno de ambas bases (`fichadas`, `mesadeentradas`) sin dropear ninguna base física — `fichadas` es una base externa ajena al proyecto. El registro en la tabla `modulos` y los permisos Spatie asociados se eliminaron manualmente en la base `usuarios` (no estaban versionados en ningún seeder).

## 2026-08-19

### Concursos — notificación interna de documentación adicional cargada en análisis
Cuando un concurso está en estado análisis con carga adicional habilitada, el proveedor puede seguir subiendo documentos a su oferta y nadie de BAESA se enteraba salvo revisión manual.

- **`app/Mail/Concursos/DocumentacionAdicionalAnalisis.php`** (nuevo) + vista — se dispara desde `ConcursoController::subirDocumento()` cuando `estado_id == 3`, solo a `getCorreosInteresados(['contactos_concurso'])` (gestor + contactos técnicos/administrativos, nunca al proveedor).
- **Bug corregido en `Concurso::getCorreosInteresados()`** — el grupo `'contactos_concurso'` comparaba una columna inexistente (`usuario_id` en vez de `user_id`) y leía un campo inexistente del gestor (`correo` en vez de `email`): el gestor nunca recibía nada, tampoco en prórroga/apertura/cierre/anulación. Ver `docs/DECISIONES.md` (2026-08-19).
- `ConcursoMailableTrait::getConcursoId()` — nuevo fallback vía `entidad->invitacion->concurso_id` para entidades sin `concurso_id` directo (caso `OfertaDocumento`).
- `tests/Feature/Concursos/ConcursoControllerTest.php` — 2 tests nuevos, bloqueados por el bug preexistente de JWT en tests de este archivo (ver `docs/ROADMAP.md` → Concursos).
- Detalle completo en `docs/updates/2026-08-19_documentacion-adicional-analisis-concursos.md`.

---

## 2026-08-04

### Documentos — el número de versión lo pone la persona
`documentos.version` dejó de autoincrementarse: un documento puede llegar a la Plataforma ya en la v4 de Control de Gestión y no había forma de indicarlo.

- **Campo de versión** en el alta (default 1), en la edición (corregible sin subir archivo) y en el modal de nueva versión, donde viene sugerido el siguiente número pero se puede pisar.
- **`reemplazarArchivo()`** acepta el número de versión; sin él sigue la numeración automática.
- **Validación** — la versión nueva tiene que ser mayor que la vigente, que es la que pasa al historial: repetir un número rompería el índice único `(documento_id, version)` de `documento_versiones`. Sin archivo nuevo, el mínimo es la última versión archivada.
- Ver `docs/DECISIONES.md` (2026-08-04), que reemplaza la definición de `version` de la entrada del 2026-07-28.

---

## 2026-07-28

### Documentos — visibilidad declarativa, versionado de archivos y limpieza
El módulo llevaba 10 meses sin cargas nuevas pero con uso alto (3.853 descargas en producción). Se lo modeló sin cambiar lo que hace: publicar documentos institucionales.

- **Migraciones** — `categorias` suma `publica` y `orden`, y `categoria_padre_id` pasa de `string` sin FK a `unsignedBigInteger` con FK. `documentos` suma `codigo` (codificación de Control de Gestión, string libre), `publico` (separado de `visible`), `observaciones` y SoftDeletes; se eliminan `sede_id` (NULL en los 76 documentos, nunca se filtró por sede) y `file_storage` (guardaba el nombre al crear y el path absoluto del servidor al actualizar, truncado y repetido entre documentos). `descargas` suma `ip` y admite `user_id` nulo. Nueva tabla `documento_versiones`.
- **Acceso público** — `HomeController` verifica que el documento y toda su rama de categorías sean públicos antes de servir el archivo: antes bastaba conocer el ID para bajar cualquier documento, incluidos los ocultos, sin pasar por el log. El menú público se arma desde un View Composer con las raíces marcadas públicas, en vez de una query dentro de tres Blade.
- **Versionado** — `Documento::reemplazarArchivo()` archiva el archivo vigente en la colección `historial` de MediaLibrary y registra la versión en `documento_versiones` (número, archivo, notas, quién). `version` pasa de string libre a entero. Antes, reemplazar un archivo borraba el anterior del disco. El detalle del documento lista el historial con descarga por versión.
- **CRUD** — validación real de tipo y tamaño en el upload (antes ninguna), `destroy()` implementado como baja lógica, edición de categorías con `publica`/`orden` y chequeo de permiso en el componente Livewire. Los links de descarga del panel dejan de apuntar a la URL directa del disco y pasan por el controlador, que registra la descarga.
- **Eliminado** — `MigrarDocumentosASpatie` (comando one-shot ya ejecutado sobre los 76 documentos, dependía de `file_storage`).

### Documentos — buscador del panel y modal de nueva versión
- **Búsqueda** — `Documento::scopeBuscar()` (nombre, código, descripción) enganchado al componente `Index/Search`, que hasta ahora sólo listaba. El término queda en la URL (`?q=`) y las categorías sin coincidencias se ocultan mientras se busca. El contador de cada categoría pasa a salir de la colección ya cargada en vez de un `withCount` que divergía del filtro.
- **Nueva versión** — componente `Show/NuevaVersion`: modal en el detalle del documento para reemplazar el archivo sin abrir la edición completa. Pide archivo, nota del cambio y `codigo` (que suele traer su propio `_vN`), con la misma validación que el CRUD y chequeo de permiso en el componente.
- **Modal de categoría** — el contenido salía centrado y con el texto de ayuda cortado: el modal se declara dentro de una celda con `text-center whitespace-nowrap` y heredaba ambas. Se corta la herencia en el componente `x-modal` (afecta a todos los modales del sistema) y se rehízo el formulario. Además, en el listado los modales de las subcategorías usaban la `key()` de la categoría padre: Livewire quedaba con componentes de clave repetida en la misma página.

### Tests e infraestructura
- `tests/Feature/Documentos/` — nuevos `PortalPublicoTest` (10 tests de acceso público), `VersionadoTest` (10, incluidos los del modal) y `BusquedaTest` (6); ampliado `DocumentoTest`. Factories con estados `interna`/`interno`/`oculto`/`hijaDe`/`anonima`. Suite del módulo: 36 tests verde.
- `phpunit.xml` — se fija `APP_URL=http://localhost`: la URL local apunta a un subdirectorio y con ella ningún test HTTP del proyecto podía matchear una ruta.

## 2026-07-16

### Usuarios — Organigrama (áreas tipificadas, responsables y cargos)
Las áreas eran un árbol plano (solo `nombre` + `area_id`). Se las dotó de semántica de organigrama sin romper la recursión existente.

- **Migración** `2026_07_16_090000_create_organigrama_structure` — catálogos `tipos_area` y `cargos`; `areas` suma `tipo_area_id`, `responsable_id`, `orden`, `activa`; `users` suma `cargo_id`. Se eliminó `users.puesto` (string libre nunca usado, no era `fillable`); su rol lo cubre `cargo_id`.
- **Modelos** — `TipoArea` y `Cargo` (catálogos). `Area`: relaciones `tipo()`/`responsable()`, `hijos()` ordenado por `orden`, y `descendantIds()` (evita ciclos padre↔descendiente). `User`: relación `cargo()` y accessor `nombreCompleto` (prioriza `realname`).
- **ABM de áreas** — `AreaController` con validación real (antes `$request->all()` pelado) y guarda anti-ciclos en `update`. Alta con tipo; edición con tipo/orden/activa. Catálogos `TipoAreaController` y `CargoController` (ABM inline, reutilizan permisos existentes).
- **Personal del área** — componente Livewire `Areas/Miembros`: lista/agrega (modal con buscador)/quita personal y define el responsable en vivo (solo miembros del área, validado server-side). El cargo se elige en el ABM de usuario.
- **Listado de áreas** — `ForeachTableTr` rehecho como árbol tipo explorador de archivos (indentación, íconos de carpeta, líneas guía `├`/`└`), con badges de tipo/estado y responsable. Reemplaza el prefijo `— —`.
- **Fix** — `ForeachSelect` (select de área padre): el `disabled` marcaba mal la opción del padre actual (salía deshabilitada y sin seleccionar). Rediseñado con `selected` + `excludeId`: preselecciona el padre y deshabilita el área editada y su subárbol.

### Tests y documentación
- `tests/Feature/Usuarios/` — nuevos `TipoAreaTest`, `CargoTest`, `AreaMiembrosTest` (componente Livewire); ampliados `AreaTest` (tipo, responsable, orden, `descendantIds`, activa) y `UsuarioTest` (cargo, `nombreCompleto`). Factories `TipoAreaFactory` y `CargoFactory`. Suite del módulo: 29 tests verde.
- `docs/modulos/01-USUARIOS.md` — sección de organigrama, tabla de modelos y componentes Livewire actualizadas, nota sobre la baja de `puesto`.

---

## 2026-07-02

### Documentación inicial del proyecto
- Creado `CLAUDE.md` con contexto real del proyecto (empresa, stack, decisiones tomadas).
- Creado `docs/ARQUITECTURA.md` — documento madre con estructura general, multi-DB, auth/permisos, módulos.
- Creados `docs/modulos/01` al `12` — descripción de cada módulo, modelos, flujos, deuda técnica.
- Creado `docs/HOJA_DE_RUTA.md` — plan de refactorización por fases (reemplazado por `ROADMAP.md`).
- Módulos Fichadas y Mesa de Entradas marcados como deprecados (nunca se usaron en producción).

### Tests — Fase 0
- `tests/TestCase.php` — reemplazado `RefreshDatabase` por `DatabaseTransactions` con todas las conexiones del sistema. Los tests corren contra las bases de desarrollo sin dejar datos.
- `tests/Pest.php` — limpiado; solo vincula `TestCase` base sin traits globales.
- Tests convertidos a sintaxis Pest funcional: AdminIP, Usuarios, Tickets, Inventario, Documentos, Capacitaciones.
- `database/factories/Capacitaciones/CapacitacionFactory.php` — campo `fecha` → `fecha_inicio` + `fecha_final` (alineado con migración de 2025).
- `database/factories/Capacitaciones/InvitacionFactory.php` — agregado campo `tipo` (`presencial|virtual`).
- **Resultado: 62 tests, 111 assertions, verde.**

### Tickets — limpieza de código muerto
- `app/Http/Controllers/Home/TicketController.php` — eliminados bloques comentados de `Mail::to()` y `EnviarTicketNuevoEmail::dispatch()` anteriores a la migración a `EmailHelper`.
- `app/Http/Controllers/Home/MensajeController.php` — eliminada línea comentada `Mail::to()`.
- `app/Http/Controllers/Tickets/MensajeController.php` — eliminada línea comentada `Mail::to()`.

### Concursos — limpieza, documentación y panel de apertura
- `app/Models/Concursos/Concurso.php` — eliminados bloques comentados (`proveedores()`, dos versiones viejas de `sedes()`). Eliminado `use ConcursoProveedor` sin uso y línea comentada en `editable()`.
- `app/Http/Controllers/Concursos/ProrrogaController.php` — eliminado `use Mail` sin uso.
- `app/Livewire/Concursos/Concurso/Show/AccionesConcurso.php` — eliminados `//Mail::to()` comentado y bloque `/* if subDays */` comentado.
- `app/Services/ConcursoEncryptionService.php` — docblock completo explicando qué encripta, cuándo, algoritmo, dónde vive la clave, advertencia de backup, y diferencia con `FileEncryptionService`.
- `docs/modulos/12-CONCURSOS.md` — sección de encriptación reescrita con flujo completo de apertura, advertencia de backup de clave, y clarificación de que los estados vencido/cerrado son virtuales por diseño.
- `resources/views/livewire/concursos/concurso/show/acciones-concurso.blade.php` — panel de resumen debajo del botón "Abrir Ofertas": invitados totales, con oferta (intencion=3), sin respuesta, no participan, documentos a desencriptar y documentos a eliminar.

### Proveedores — limpieza y documentación
- `app/Http/Controllers/Proveedores/ValidacionController.php` — eliminado repair loop de `index()`. La corrección de datos se movió al comando `proveedores:reparar-validaciones`.
- `app/Console/Commands/RepararValidacionesProveedores.php` — nuevo comando Artisan para crear registros `Validacion` faltantes. Ejecutar una vez; si devuelve cero, el loop del controller nunca estaba haciendo nada.
- `app/Http/Controllers/Proveedores/DocumentoController.php` — eliminado `Mail::to()` comentado. Emails desactivados (`jprojeda`, `mmartin`) reformateados a una línea por dirección con comentario explícito. Eliminados `use Mail` y `use Storage` sin uso.
- `app/Models/Proveedores/Proveedor.php` — eliminados bloques comentados (versión anterior de `falta_a_vencimiento()`, relación `documentos()` y `concursos()` obsoletas). `falta_a_vencimiento()` documentado: centinelas de retorno (-1/15/1000) y motivo del `addYear()` (overflow en servidor 32-bit con fechas > ~2038). Corregido `subDays(30)` → `copy()->subDays(30)` para evitar mutación del objeto Carbon.

### Inventario — limpieza y mejoras
- `app/Http/Controllers/Inventario/ElementoController.php` — eliminado `Elemento::all()` muerto en `index()` (la tabla la renderiza Livewire). Agregada validación en `store()`.
- `app/Exports/Inventario/ElementosExport.php` — nuevo export Excel del listado de elementos (código, categoría, estado, usuario, sede, área).
- `routes/inventario.php` — nueva ruta `GET inventario/elementos/exportar`.
- `resources/views/inventario/elementos/index.blade.php` — botón "Exportar Excel" en el header.

### Automotores — limpieza, constantes y export
- `app/Models/Automotores/Vehiculo.php` — números mágicos de `getNecesitaServiceAttribute()` extraídos a constantes (`KM_INTERVALO_SERVICE`, `KM_VENTANA_ALERTA_ANTES`, `KM_VENTANA_ALERTA_DESPUES`, `KM_MAXIMO_DESDE_ULTIMO_SERVICE`).
- `app/Models/Automotores/Copres.php` — comentario en campo `kz` explicando que es el identificador de factura del sistema SAP.
- `app/Http/Controllers/Automotores/CopresController.php` — eliminado query muerto en `index()` (la tabla la renderiza Livewire). Agregado método `exportar()`.
- `app/Exports/Automotores/CopresExport.php` — nuevo export Excel de COPRES (fecha, vehículo, litros, precios, KM, KZ, ticket, CUIT).
- `routes/automotores.php` — nueva ruta `GET automotores/copres/exportar`.
- `resources/views/automotores/copres/index.blade.php` — botón "Exportar Excel" en el header.

### Capacitaciones — email al invitar
- `app/Mail/Capacitaciones/InvitacionCapacitacion.php` — nuevo mailable para notificar al usuario invitado.
- `resources/views/emails/capacitaciones/invitacion.blade.php` — vista del mail con nombre de capacitación, fechas, modalidad y link.
- `app/Livewire/Capacitaciones/Capacitacions/Show/Invitaciones.php` — `agregar()` ahora envía email al usuario invitado vía `EmailHelper::enviarNotificacion()`.

### AdminIP — aclaración en rutas
- `routes/web.php` — agregado comentario explicando que las rutas del grupo `home` son las rutas de usuario de Tickets y Capacitaciones, distintas de las rutas de encargado/admin en sus propios archivos de rutas.

## 2026-07-03

### AdminIP — limpieza y documentación
- `app/Http/Controllers/Adminip/CategoriaController.php` — eliminado. Resource controller con los 7 métodos vacíos, sin vista asociada (`resources/views/adminip/categorias/` no existe) y sin uso real.
- `routes/adminip.php` — eliminada la ruta `Route::resource('categorias', ...)` y el import correspondiente.
- `resources/views/components/navigation-links/adminip.blade.php` — eliminado el link a "Categorías" que estaba comentado.
- `docs/modulos/04-ADMINIP.md` — documentado que `categoria_id` existe en `ips` (FK a `categorias`, agregada en `create_categorias_table.php`) pero no está implementado a nivel de aplicación: sin relación Eloquent, sin campo en los formularios Livewire. Aclarado que la validación de formato/unicidad de IP ya vive en los componentes Livewire (`Crear`/`Editar`), no como `FormRequest`.
- `docs/ROADMAP.md` — agregada sección AdminIP (faltaba); ítem de validación de IP de la hoja de ruta legacy marcado como cumplido.

### Concursos — limpieza de drift de esquema en tests
- La migración `2025_07_27_000001_reestructurar_documentos_concursos.php` (jul 2025) reemplazó la tabla `documentos` por `concurso_documentos`/`oferta_documentos` y eliminó `documento_tipos.encriptado`, pero quedaron restos del modelo viejo sin limpiar.
- `app/Models/Concursos/Documento.php` — eliminado. Apuntaba a la tabla `documentos`, que ya no existe; reemplazado por `ConcursoDocumento`/`OfertaDocumento`. No tenía otro uso en el código.
- `database/factories/Concursos/DocumentoFactory.php` y `tests/Feature/Concursos/DocumentoTest.php` — eliminados junto con el modelo.
- `app/Models/Concursos/DocumentoTipo.php` — eliminada la relación `documentos()`, que referenciaba la clase `Documento` ya borrada (rota desde la migración de reestructuración).
- `database/factories/Concursos/DocumentoTipoFactory.php` — eliminado el campo `encriptado` (ya no existe en `documento_tipos`, se movió a `oferta_documentos`).
- `database/factories/Concursos/OfertaDocumentoFactory.php` — eliminado el campo `validado` y el state `validado()` (nunca existió esa columna en `oferta_documentos`, drift del factory).
- Resultado: suite de Concursos pasa de 10 tests rotos a solo los de `ConcursoControllerTest` relacionados con JWT (ver `docs/ROADMAP.md`, pendiente aparte).
- Confirmado que la suite de Proveedores (16 tests) ya estaba en verde — el ROADMAP no lo reflejaba.

### Automotores — tests feature (Fase 0)
- `database/factories/Automotores/{Vehiculo,Copres,Service}Factory.php` — nuevas, no existían.
- `tests/Feature/Automotores/{VehiculoTest,CopresTest,ServiceTest}.php` — nuevos. `VehiculoTest` cubre los distintos casos de `getNecesitaServiceAttribute()` (fuera de ventana, dentro de ventana sin service previo, service reciente, service lejano).

### Despacho — tests feature (Fase 0) y bugs en métodos sin uso
- `app/Models/Despacho/{Maquina,Registrador,Lectura}.php` — agregado `HasFactory` (faltaba, impedía crear factories).
- `database/factories/Despacho/{Maquina,Registrador,Lectura}Factory.php` — nuevas, no existían.
- `tests/Feature/Despacho/{MaquinaTest,RegistradorTest,LecturaTest}.php` — nuevos, cubren la relación many-to-many Maquina↔Registrador y el armado manual de lecturas por máquina.
- `app/Models/Despacho/Maquina.php` — eliminado `lecturas()` (`hasManyThrough`): asumía una FK directa `registradores.maquina_id` que no existe (la relación es many-to-many vía `maquina_registrador`), rompía en runtime. Sin uso en la app — `VisorDiario.php` ya arma las lecturas a mano.
- `app/Models/Despacho/Lectura.php` — eliminado `getMaquinaAttribute()`: llamaba a `$this->registrador->maquina` (relación singular inexistente; `Registrador` solo define `maquinas()` plural). Sin uso.
- `docs/modulos/10-DESPACHO.md` — documentados ambos bugs eliminados.

### Documentos — fix de test flaky
- `database/factories/Documentos/DocumentoFactory.php` — `visible` generaba `faker->boolean()` (50/50), haciendo flaky el test "un documento nuevo es visible por defecto". Cambiado a `true` fijo, acorde a lo que el test espera como comportamiento por defecto.

### Fase 2 (revisión superficial) — Documentos, Capacitaciones, Despacho
- `database/migrations/Documentos/2026_07_03_120000_add_categoria_id_to_documentos_table.php` — nueva. `documentos.categoria_id` existía en la base real (NOT NULL, FK a `categorias`, `onDelete cascade`) pero nunca había quedado versionado en ninguna migración; un entorno nuevo corriendo `migrate` desde cero rompía el módulo al crear cualquier documento. Migración marcada como ya aplicada en la tabla `migrations` de la conexión `documentos` (la columna ya existe, no hace falta re-ejecutarla).
- `app/Http/Controllers/Home/DocumentoController.php` — eliminado. Resource controller vacío salvo `categoria_show()`, que duplicaba exactamente lo que ya hace `HomeController::documentoCategoria()`. Ninguna ruta lo referenciaba; las rutas públicas reales de documentos van a `HomeController`.
- `app/Http/Controllers/Documentos/DocumentoController.php` — corregida doble asignación redundante (`$documento->file_storage = $documento->file_storage = ...`) en `store()`.
- `docs/modulos/02-DOCUMENTOS.md` — corregidos campos del modelo (`titulo` no existe, es `nombre`), documentado el drift de `categoria_id`, aclarado qué controller sirve las rutas públicas.
- `app/Http/Controllers/Capacitaciones/RespuestaController.php` — eliminado. Resource controller 100% vacío (los 7 métodos), sin ninguna ruta registrada en `routes/capacitaciones.php`.
- `docs/modulos/06-CAPACITACIONES.md` — quitada mención desactualizada de "no hay notificaciones al invitar" (ya se implementó, ver entrada del 2026-07-02).
- `docs/modulos/10-DESPACHO.md` — documentado en detalle el proceso de carga de archivos PRN: tanto `CargaPrn` como `CargaAutomatica` son cargas manuales disparadas desde el browser (no hay cron ni ruta de red). "Automática" se refiere a que el registrador se autodetecta del header del archivo, no a que el proceso sea periódico — corrige una suposición equivocada que traía la documentación original.

## 2026-07-07

### Usuarios — limpieza y bug documentado en el panel de emails
- `app/Http/Controllers/Usuarios/UserController.php` — eliminado constructor comentado (`__construct` viejo con `$this->middleware(...)`), reemplazado hace tiempo por el método `middleware()` estático que ya está activo.
- `routes/usuarios.php` — eliminada ruta `email-queue.index` duplicada (una copia estaba comentada justo arriba de la activa) y comentarios de relleno sin información real ("Rutas existentes...", comentario desprolijo sobre organización de rutas).
- `app/Http/Controllers/Usuarios/EmailQueueController.php` — eliminado `updateEnvFile()`, método privado que nunca se llamaba (sus dos únicos call-sites estaban comentados desde el principio).
- Investigado y documentado un bug real: los toggles "Habilitar/deshabilitar envíos" y "Filtro de dominio" del panel `/usuarios/email-queue` hacen `config([...])` en tiempo de ejecución, lo que solo afecta el proceso PHP de esa request AJAX puntual. Ni el worker de la cola (disparado manualmente desde el mismo panel, no hay scheduler corriendo `queue:work` en background) ni el siguiente request ven el cambio — vuelven a leer la config real desde `.env`. El botón no hace nada persistente. Documentado en `docs/modulos/01-USUARIOS.md` con propuesta de fix (no implementado: requiere reemplazar `config()` runtime por `Cache` o una tabla de configuración).
- `docs/modulos/01-USUARIOS.md` — documentados además los `destroy()`/`show()` vacíos sin implementar en `Area`/`Sede`/`Modulo`/`Permission`/`RoleController` (feature incompleta, no código muerto: nunca se dio de baja esos recursos desde la UI).
- `docs/ROADMAP.md` — nueva sección de tareas de Usuarios con lo de arriba.
