# Decisiones de diseño y arquitectura

Bitácora **append-only** de las decisiones de diseño y arquitectura de la plataforma BAESA. Cada
entrada registra **qué se decidió, por qué, y qué se descartó**. Es la memoria del proyecto: cuando una
charla cierra algo, se anota acá.

**Reglas de la bitácora:**

- **No se reescribe el pasado.** Si una decisión se revierte o cambia, no se edita la entrada vieja: se
  agrega una **entrada nueva** que la reemplaza y referencia a la anterior por su fecha/título.
- Orden cronológico, la más reciente arriba de su bloque de fecha.
- Si hay contradicción entre el `CLAUDE.md` y una decisión registrada acá, **manda la decisión más
  reciente** (y conviene actualizar el `CLAUDE.md` para reflejarla).
- Esto es distinto del `CHANGELOG.md` (qué cambió en el código) y del `ROADMAP.md` (qué falta hacer).
  Acá va el **por qué** de las decisiones, no el detalle de la implementación.

Formato de cada entrada:

```
## YYYY-MM-DD — Título corto de la decisión

**Decisión:** qué se resolvió.
**Motivo:** por qué.
**Se descartó:** qué alternativas se consideraron y por qué no.
**Reemplaza a:** (opcional) fecha/título de la decisión previa que esta deja sin efecto.
```

---

## 2026-09-17 — Política de validación para el cambio de `cuit` a texto

**Decisión:** Se retoma el análisis de `docs/archivo/CAMBIO_TIPO_CAMPO_CUIT.md` (migrar `cuit` de
`proveedors` de `BIGINT` a texto, para admitir identificadores tributarios extranjeros con letras) y
se cierran los tres puntos que lo tenían pendiente:

- **Auditoría de datos:** confirmado que `proveedores_externos.users.username` es literalmente el
  `cuit` de `proveedores.proveedors` — no hay inconsistencias de formato entre ambas bases.
- **Alcance de la API externa:** el único consumidor de `cuit` vía API es el propio sistema de
  proveedores externos, y solo lo usa en registro y login — no hay otros integradores a coordinar.
- **Política de validación:** el CUIT/identificador se valida entre 6 y 20 caracteres, se sanitiza
  eliminando guiones, barras, espacios y puntos (queda alfanumérico puro), y las letras se normalizan
  a mayúsculas. La UX pasa a mayúsculas mientras se escribe (JS), pero la garantía real es el
  `strtoupper()` (u equivalente) del backend antes de persistir. No se agrega un campo
  `tipo_identificador` separado.

**Motivo:** Estas eran las tres condiciones que el análisis original dejaba pendientes antes de
poder implementar el cambio de tipo de campo sin riesgo. Con las tres resueltas, el cambio queda
listo para ejecutarse como tarea de núcleo sagrado (toca aislamiento multi-DB vía la relación
Eloquent con `proveedores_externos`, y el contrato de la API externa).

**Se descartó:** un campo `tipo_identificador` separado para distinguir CUIT argentino de
identificador extranjero — se prefiere unificar todo en `cuit` como texto libre normalizado, sin
metadata adicional que hoy no se necesita.

---

## 2026-09-16 — Se destraba el merge de `upgrade/laravel-13` a `main`

**Decisión:** El usuario confirma que el servidor de producción ya corre PHP 8.3+. Con la
precondición cumplida, se ejecuta el merge de `upgrade/laravel-13` a `main` (verificación final de
suite completa en 175 passed / 3 failed, mismos fallos preexistentes de siempre, merge `--no-ff`
sin conflictos, rama borrada). `main` queda en Laravel 13.30.1.

**Motivo:** Resuelve la única condición pendiente que dejó pausado el merge desde la decisión del
2026-09-04, de abajo.

**Se descartó:** nada nuevo, es la continuación directa de lo ya decidido — no hubo alternativas a
evaluar una vez cumplida la precondición.

**Reemplaza a:** 2026-09-04 — Se pausa el merge de `upgrade/laravel-13` a `main` por el PHP de
producción.

---

## 2026-09-04 — Se pausa el merge de `upgrade/laravel-13` a `main` por el PHP de producción

**Decisión:** El código y los tests del upgrade completo (Laravel 11 → 12 → 13) quedan terminados,
verificados (suite completa 175 passed / 3 failed preexistentes, smoke test manual OK incluyendo
envío real de email) y commiteados en la rama `upgrade/laravel-13`. El **merge a `main` se pausa a
propósito** hasta que se actualice el PHP del servidor de producción — puede quedar así sin
problema salvo que aparezca una urgencia real que obligue a tocar `main`.

**Motivo:** Producción corre **PHP 8.2**. Laravel 13 requiere PHP 8.3+ (confirmado puntualmente
porque `spatie/laravel-permission` 8.3.0 declara `"php": "^8.3"` en su `composer.json`, y es una
dependencia dura del framework en esta versión). Mergear ahora dejaría `main` con un framework que
no arranca en el servidor tal como está configurado hoy. Se estima retomar la semana del
2026-09-07, cuando se actualice el PHP de producción.

**Corrección sobre el relevamiento inicial** (ver la decisión del 2026-09-03, más abajo): en ese
momento se había anotado que "el PHP de este XAMPP ya es 8.3.33, cubre el mínimo de Laravel 13" —
eso era correcto para el **entorno local de desarrollo**, pero nunca se chequeó la versión de PHP
del **servidor de producción**, que resultó ser distinta (8.2). Queda como aprendizaje para
próximos upgrades de framework: confirmar la versión de PHP en todos los entornos relevantes, no
solo en el de desarrollo, antes de dar por cerrado el relevamiento previo.

**Se descartó:** mergear igual y postergar el bump de PHP de producción como tarea aparte —
implicaría dejar `main` roto en producción hasta que se resuelva el PHP, contra la regla del
proyecto de no dejar `main` en un estado que no funcione.

---

## 2026-09-03 — Se encara el upgrade de Laravel 11 a 13, pasando por 12, en una sola rama

**Decisión:** Se sube el framework de Laravel v11.45.1 a Laravel 13, en dos escalones (11→12,
12→13) pero sin quedarse a vivir en el 12 intermedio. Todo el trabajo se hace en una única rama
(`upgrade/laravel-13`), con un commit por paso lógico, y se mergea a `main` una sola vez al final,
cuando la suite completa pase y el smoke test manual esté OK en Laravel 13. Se marca el commit de
arranque con el tag liviano `pre-upgrade-laravel11` para tener un punto de referencia fácil.

Relevado antes de arrancar: `bootstrap/app.php` ya está en el formato moderno de Laravel 11 (sin
`Kernel.php`), el PHP de este XAMPP ya es 8.3.33 (cubre el mínimo de Laravel 13), y dos paquetes
tienen incompatibilidad confirmada con Laravel 12 tal como están hoy: `maatwebsite/excel` (3.1 →
4.0.2) e `innoge/laravel-msgraph-mail` (1.4 → 2.x). Se confirmó además que `innoge/laravel-msgraph-mail`
**no está en uso activo** hoy (`.env` tiene `MAIL_MAILER=smtp` contra `smtp.office365.com`; las
líneas de `microsoft-graph` están comentadas), así que su actualización es de bajo riesgo funcional
aunque sigue haciendo falta para que `composer update` del framework no se trabe. Livewire 3 no
soporta Laravel 13: hace falta subir a Livewire 4 dentro del escalón 12→13.

**Motivo:** Es un cambio que toca la infraestructura transversal completa (todos los axiomas a la
vez), no un módulo — se decide y ejecuta en el hilo principal. El análisis previo completo está en
`docs/updates/2026-09-03_upgrade-laravel-13.md` (se va actualizando a medida que avanza cada paso).

**Se descartó:** un salto directo 11→13 (acumula demasiado riesgo sin poder aislar qué rompió qué).
También se descartó mergear a `main` después de cada escalón (12 estable primero, 13 después): se
prefirió una sola rama larga para simplificar el trabajo con git, asumiendo que si aparece una
urgencia real de producción mientras tanto se resuelve aparte en `main` y se trae a la rama.

---

## 2026-08-19 — El gestor del concurso se corrige para que reciba sus notificaciones

**Decisión:** En `Concurso::getCorreosInteresados()`, el bloque que arma el grupo `'contactos_concurso'`
usaba `$this->usuario_id` (columna inexistente — la columna real de `concursos` es `user_id`) y
`$this->usuario->correo` (el modelo `User` no tiene `correo`, es `email`). Se corrigen ambos a
`user_id`/`email`.

**Motivo:** Surgió al armar la notificación de documentación adicional cargada en análisis (ver
`docs/updates/2026-08-19_documentacion-adicional-analisis-concursos.md`), que depende de que ese grupo
incluya al gestor. Con el bug, el `if($this->usuario_id)` siempre era falso: el gestor **nunca** se
agregó a ese grupo, en ningún envío. Como el mismo método sirve a prórroga, apertura, cierre y
anulación (`ProrrogaController`, `AccionesConcurso`), el fix cambia también el comportamiento de esos
envíos existentes: a partir de ahora el gestor sí los recibe, que es lo que el código siempre pretendió
hacer. Aprobado explícitamente por el usuario antes de tocar el método compartido, por el efecto en
cascada sobre notificaciones ya en producción.

**Se descartó:** resolver el caso nuevo agregando el email del gestor a mano solo en el controller de
la notificación nueva, dejando el bug intacto en el método compartido — hubiera dejado sin arreglo el
mismo problema en prórroga/apertura/cierre/anulación.

---

## 2026-08-04 — Los agentes son fases del trabajo, no rangos

**Decisión:** Se reemplazan los tres agentes por rango (`baesa-mentor` Opus, `baesa-senior` Opus,
`baesa-junior` Sonnet) por tres agentes por **fase**: `explorador` (Haiku, solo lectura — rastrea y
devuelve la conclusión con rutas exactas), `ejecutor` (Sonnet, edita periferia con la decisión ya
tomada) y `testeador` (Haiku, corre tests y devuelve el veredicto destilado). Se eliminan el mentor y
el senior. El criterio que ordena: **se delega el trabajo mecánico o de fan-out, no el juicio**; todo
lo que toca el núcleo sagrado se planea y se implementa en el hilo principal, con el usuario presente.
Se actualiza `CLAUDE.md` §"Los modos de trabajo" en consecuencia.

**Motivo:** Baja de consumo de tokens por tarea, verificada en otro proyecto (Consultorio) donde la
estructura ya venía funcionando. Mentor/senior/junior son el mismo trabajo a tres potencias:
`baesa-senior` era Opus arrancando **en frío**, y su propio prompt le mandaba leer `CLAUDE.md` +
`ARQUITECTURA.md` + el `docs/modulos/` correspondiente + `DECISIONES.md` (~650 líneas) antes de tocar
un archivo — contexto que el hilo principal ya tenía cargado, pagado dos veces a precio de Opus. Y
`baesa-mentor` era redundante por definición: el propio `CLAUDE.md` establecía que la sesión principal
trabaja con ese stance por defecto, con más contexto que el subagente y con capacidad de repreguntar.
Lo que sí paga es Haiku destilando volumen sin ejercer juicio: un barrido de archivos que vuelve como
tres rutas, una corrida de PHPUnit que vuelve como `110 passed`.

**Se descartó:** (a) Copiar el modelo tal cual de Consultorio — allá el núcleo es un dominio único
concentrado en `app/Services/` y `app/Actions/`, así que el ejecutor detecta el nervio **por ruta de
archivo**; en BAESA el núcleo es infraestructura transversal esparcida en 12 módulos, y el límite hubo
que definirlo **por tipo de cambio**. Se conservó para el `ejecutor` la lista de límites de
`baesa-junior`, que ya era esa traducción. (b) Conservar el `senior` para fan-out estructural ya
decidido: ese caso lo cubre el `ejecutor` con el paso cerrado, y dejarlo disponible reinstala la
tentación de usarlo para lo que no es fan-out. (c) Conservar el `mentor`, por lo dicho en el motivo.
(d) Adoptar dos cosas más que venían en el mismo paquete de Consultorio y no se tomaron: pasar
`DECISIONES.md` de append-only a "referencia viva" reescribible por tema (con 4 años de historia, el
*por qué cayó* una decisión vale más que la prolijidad) y bajar el piso de testing a "el default es no
testear" (allá el riesgo es un saldo que el usuario ve al día siguiente; acá es un módulo que rompe
otro en silencio — el ahorro real ya lo da la regla de alcance `--filter`/checkpoint, que no se toca).
Sí se tomó del paquete el docblock que **nombra el test que lo cubre**, para el núcleo sagrado.

**Reemplaza a:** 2026-07-23 — Adopción de la estructura de trabajo por roles y bitácora de decisiones
(solo en la parte de los agentes; el resto de esa entrada —principio cero, axiomas, testing dosificado,
esta bitácora— sigue vigente).

---

## 2026-08-04 — El número de versión lo pone la persona, no el sistema

**Decisión:** `documentos.version` deja de autoincrementarse. El número se escribe en el alta, en
la edición y en el modal de nueva versión, donde viene **sugerido** (el siguiente) pero es editable.
La única regla es que no puede pisar una versión ya archivada: al subir un archivo tiene que ser
mayor que la vigente, que es la que pasa al historial.

**Motivo:** los documentos no nacen en la Plataforma. Uno puede llegar a la Plataforma ya en la v4
de Control de Gestión, y con la numeración automática quedaba registrado como v1 —o como v2 al
reemplazarlo— sin forma de corregirlo. El número que importa es el del documento, no el de cuántas
veces se lo subió acá.

**Se descartó:** (a) derivar la versión del `_vN` del `codigo` parseándolo — vuelve a atar la
Plataforma al criterio de codificación de otra área, que es justo lo que se decidió no hacer el
2026-07-28; además hay documentos sin código. (b) Dejar el autoincremento y agregar aparte un
campo de "versión del documento": dos numeraciones para la misma cosa.

**Reemplaza a:** la parte de *2026-07-28 — El módulo Documentos publica, no gestiona el ciclo de
vida documental* que definía `version` como "entero propio que cuenta reemplazos de archivo". Sigue
en pie que **no se parsea el `codigo`**: que los dos números coincidan es decisión de quien carga,
no una sincronización del sistema.

---

## 2026-07-28 — El módulo Documentos publica, no gestiona el ciclo de vida documental

**Decisión:** Documentos se modela como **repositorio de publicación**: recibe el documento
terminado y lo pone a disposición. La codificación de Control de Gestión (`L-07.2-003_v3`,
`PG-07.2-012-v4`) se guarda en una columna `codigo` que es **string libre**, sin parsear, sin
catálogo de tipos documentales ni de procesos, y sin validación de formato. El `version` del
sistema es un entero propio que cuenta reemplazos de archivo y **no se sincroniza** con el `_vN`
del código.

**Motivo:** El criterio de codificación, la numeración y la aprobación son trabajo del área de
Control de Gestión, que los administra en Redmine. En la Plataforma se subían "sólo los públicos
y finales". Modelar acá el ciclo de elaboración sería duplicar un proceso que no controlamos y
que cambiaría por decisiones ajenas al sistema.

**Se descartó:** (a) tablas de tipos documentales (`Z`/`M`/`L`/`PG`/`PE`/`F`/anexos) y de procesos
(`07.2`, `09.0`, `17.1`) derivadas de los nombres de archivo — el patrón existe y es consistente,
pero convertirlo en esquema ata la Plataforma a un criterio de otra área. (b) Correlativo
autogenerado: lo asigna una persona. (c) Flujo de aprobación (elaboró/revisó/aprobó, vigencia
formal) — sobreingeniería para lo que el módulo hace; en su lugar, un campo `observaciones` libre.
(d) Un campo `estado`: `visible` y `publico` ya deciden todo lo que la aplicación decide, y un
estado que sólo se muestra es texto con reglas de más.

**Pendiente, no decidido:** absorber el contenido de Redmine es una idea conversada, sin acuerdo
con la gerencia. Este modelo no la presupone ni la bloquea.

---

## 2026-07-28 — La visibilidad pública es un atributo, no una consecuencia

**Decisión:** Que algo se vea sin iniciar sesión se declara en el modelo: `categorias.publica` y
`documentos.publico`. Un documento es público sólo si él y toda su rama de categorías lo son, y el
controlador lo verifica antes de servir el archivo.

**Motivo:** La visibilidad se derivaba de la estructura y de la ruta: el menú público listaba toda
categoría raíz que existiera (con la query adentro del Blade, repetida en tres navegaciones), y la
descarga pública entregaba cualquier documento a quien conociera el ID —incluidos los marcados como
no visibles— sin registrar la descarga. No había forma de tener una categoría interna.

**Se descartó:** resolverlo con un filtro en la vista. La vista decide qué mostrar; qué se puede
entregar es una regla del dominio y tiene que estar donde no se pueda esquivar.

---

## 2026-07-23 — Reorganización de la carpeta `docs/`

**Decisión:** Se reordena `docs/` en subcarpetas por propósito: la raíz queda con lo canónico y vigente
(`ARQUITECTURA`, `CHANGELOG`, `ROADMAP`, `DECISIONES`, `TESTS`, más `modulos/` y `updates/`); `guias/`
para manuales operativos vigentes (email, mantenimiento, sidebar, TitoBot); `api/` para la doc de la
API externa, con un `README.md` índice que marca las fuentes canónicas; y `archivo/` para material
superado o histórico, que se conserva pero no se mantiene. Se agrega un `docs/README.md` como mapa de
entrada. Se corrigieron los links internos afectados por los movimientos.

**Motivo:** La carpeta tenía 21 archivos sueltos mezclando lo vigente con lo viejo, con solapamientos
(`SISTEMA_GENERAL` superado por `ARQUITECTURA`) y la doc de la API fragmentada en 9 archivos. Costaba
saber qué era fuente de verdad y qué era histórico.

**Se descartó:** (a) reescribir los 9 docs de la API en uno solo — es un contrato con una app externa y
reescribir a mano tiene riesgo de introducir imprecisiones; se prefirió ordenar + indexar sin tocar el
contenido de los endpoints. (b) Borrar el material superado — se archivó en `archivo/` en vez de
eliminarlo, para no perder el registro.

---

## 2026-07-23 — Adopción de la estructura de trabajo por roles y bitácora de decisiones

**Decisión:** Se reestructura el `CLAUDE.md` alrededor de una guía de **cómo se trabaja** (no de qué
hace el sistema): principio cero (nada está en piedra), tres modos de trabajo encarnados como agentes
en `.claude/agents/` (`baesa-mentor` asesor de solo lectura, `baesa-senior` para trabajo estructural,
`baesa-junior` para ediciones mecánicas), axiomas de arquitectura que definen el "núcleo sagrado", y
testing dosificado por zona y checkpoint. Se crea este archivo (`docs/DECISIONES.md`) como bitácora
append-only.

**Motivo:** La estructura viene de otro proyecto (auditoría de riesgos) donde resultó práctica y
cómoda. Se adaptó a la realidad de BAESA: en vez de un dominio único con núcleo sagrado propio, el
núcleo sagrado es la **infraestructura transversal** que sostiene a todos los módulos (aislamiento
multi-DB, permisos `Modulo/Rol` + módulos dinámicos, contrato de la API JWT externa, email en cola).
Ajustes de realidad: Livewire 3 (no 4) y tests con `DatabaseTransactions` multi-base (no
`RefreshDatabase`).

**Se descartó:** Copiar tal cual el `CLAUDE.md` del proyecto de origen (sus axiomas de dominio —
cálculo de riesgo, ciclo de estados, autorización por área — no aplican a BAESA). También se descartó
no crear los agentes y dejar solo los stances descritos en el `CLAUDE.md`: se prefirió tener los tres
agentes reales para poder delegar.

---

## 2026-10-07 — Livewire usa sus rutas por defecto; se elimina el prefijo manual (`LIVEWIRE_URL_PREFIX`)

**Decisión:** Se borra de `routes/web.php` el override de `Livewire::setUpdateRoute` y `setScriptRoute`
(y la variable `LIVEWIRE_URL_PREFIX`). Livewire registra sus rutas por defecto y la única regla es que
la raíz forzada por `AppServiceProvider` (`APP_INTERNAL_URL_PROD`/`_DEV`) coincida con la URL real de
entrada del entorno. Reemplaza el parche del prefijo manual, que reemplaza a su vez el ajuste previo
hecho al pasar de local a producción.

**Motivo:** Livewire 4 pide la ruta de update en forma relativa y luego le aplica `url()`; con una raíz
forzada que ya trae path (`/plataforma`) y un prefijo manual, el path salía duplicado. En producción
funcionaba solo porque el prefijo `plataforma` compensaba el duplicado (Laravel descarta la base y
la ruta coincidía); en local, además, la raíz forzada apuntaba a una URL de entrada inexistente.

**Se descartó:** Dejar el parche y solo corregir el `.env` local (opción A): mantenía el contrapeso
frágil en producción y dos entornos dependiendo de valores que se compensan entre sí.

---

## 2026-10-07 — Módulo Seguimiento de OC: módulo beta dentro de la plataforma, una sola tabla, sedes sin join entre bases

**Decisión:** Seguimiento de OC (pedido de la Gerencia de Producción) se construye como un módulo más de la
plataforma, con base propia (`seguimientooc`), sin validaciones fuertes ni campos obligatorios, y se
complejiza a medida que haga falta. Detalle en `docs/modulos/13-SEGUIMIENTO-OC.md`.
- **Una sola tabla** `ordenes_compra` para materiales y servicios (columna `tipo`); lo que no aplica se oculta en la vista.
- **`numero_oc` no es único** (el Excel de origen repite números).
- **Visibilidad por `area_id`** del creador y sus subáreas. Gerencia queda para más adelante.
- **Sedes (multi-selección):** tabla pivote `orden_compra_sede` con modelo mínimo `OrdenCompraSede`; las `Sede` se
  buscan en `usuarios` con una consulta aparte, sin join entre bases.
- **Alta del módulo con un comando artisan propio** (a hacer al final, para producción, con confirmaciones por
  paso) en lugar de un `*ModuleSeeder`. Es un comando específico del módulo, no un `module:up` genérico.

**Motivo:** El pedido es chico y urgente, y se prefiere complejizar después antes que descomplejizar algo no
pedido. El comando evita hacer a mano, en producción, el alta del módulo, los permisos y el usuario inicial.

**Se descartó:** Un Laravel independiente sin integración (se pierden usuarios, áreas y proveedores); dos tablas
separadas para materiales y servicios (duplica modelo, controlador y vistas sin necesidad); `belongsToMany` con el
nombre de la base en la pivote, como hizo Concursos (join entre bases, contra el axioma 1); un `module:up`
genérico (YAGNI: todavía no hay un segundo módulo que lo use). Alta por seeder: se aparta del axioma 3, que lo
nombra, por decisión explícita del responsable del proyecto.

---

## 2026-10-07 — Seguimiento de OC: historial y mensajes separados, y observaciones como descripción de la OC

**Decisión:** La OC tiene dos registros distintos y a propósito separados.
- **Historial** (`orden_compra_historial`): una fila por columna modificada (OC, usuario, columna, antes, después). Se escribe
  desde el modelo (`OrdenCompra::booted()` y `asignarSedes()`), así que captura todo cambio sin importar desde dónde se haga.
  No registra la creación. Las sedes (pivote) se registran como una sola fila `sedes` con la lista de nombres.
- **Mensajes** (`orden_compra_mensajes`): la charla entre usuarios sobre la OC. Escribe cualquiera con acceso al módulo y un
  mensaje enviado no se edita ni se borra. Es una conversación, no una auditoría.
- **`observaciones`** se conserva como descripción libre de la OC (qué se trata), en Datos generales; no se reemplaza por los mensajes.
- La edición de la ficha va en `/edit` y cada tarjeta del detalle (fechas, OK de áreas, pólizas) edita con su propio modal
  Livewire; un trait (`EditaOrdenCompra`) concentra el chequeo de permiso y de visibilidad de todos esos modales.

**Motivo:** Mezclar auditoría y conversación hace que ninguna de las dos sirva: el historial tiene que ser confiable y automático,
y los mensajes tienen que poder ser charla. Un componente por tarjeta evita un modal que se "metamorfosea" según el caso.

**Se descartó:** Un solo modal genérico para todas las tarjetas (concentra reglas de todas las secciones en un lugar); registrar
la creación en el historial (ya está en la fecha de carga y en quién la cargó); permitir editar o borrar mensajes (se puede
revisar más adelante).

---

## 2026-10-07 — Seguimiento de OC: un solo PDF por OC, en un disco público como el resto de los módulos

**Decisión:** Cada OC tiene como máximo un PDF (Spatie MediaLibrary, colección `archivo`, disco `seguimientooc`), solo PDF y hasta
10 MB. Subir uno nuevo reemplaza al anterior y subir o quitar queda en el historial. Sube, reemplaza y quita quien tiene
`SeguimientoOC/OC/Editar`; lo ve quien puede ver la OC (su área o subáreas). La descarga pasa por el controlador, que chequea permiso y
área. El disco es **público** (`storage/app/public/seguimientooc`), el mismo patrón que los demás módulos.

**Motivo:** El módulo es una referencia para ordenar otras cosas, el original de cada OC vive en el legajo, y el sistema corre en una
red interna. No se justifica un disco privado distinto al resto.

**Límite conocido:** con un disco público, quien conozca la URL exacta del archivo en `/storage/seguimientooc/...` lo puede abrir sin
pasar por el chequeo de área. El chequeo solo rige cuando se baja desde la pantalla. Se acepta por lo anterior.

**Se descartó:** un disco privado fuera de la carpeta pública (más seguro, pero se aparta del patrón del proyecto); varios archivos por
OC (los archivos "de verdad" están en el legajo).

**Observaciones de testing (no son del módulo):**
- `App\Models\Media::getConnectionName()` hace `DB::purge('mysql')` en cada uso. Eso descarta la transacción de `DatabaseTransactions`, así
  que **los tests que suben archivos dejan filas sueltas en la tabla `media`** (los de Documentos dejan unas 30 por corrida). Agregar `mysql`
  a `$connectionsToTransact` no lo arregla. El módulo lo resuelve borrando a mano sus filas en `ArchivoTest` (`afterEach`). Queda pendiente
  decidir qué hacer con el `purge` y con los tests de Documentos.
- `UserFactory` genera `legajo` y `email` únicos al azar; con muchos usuarios en la base de desarrollo, una colisión ocasional hace fallar un test
  de forma intermitente.

---

## 2026-10-07 — Seguimiento de OC: sin mails de aviso; el listado es el panel; una sola alerta (inicio de obra vs. OK de las áreas)

**Decisión:** Después de consultar a Producción:
- **No habrá mails de aviso** de ningún tipo en este módulo (se descarta el envío por cola y el registro en `email_logs` para esto).
- **El listado (`index`) es el panel**, con un toggle Servicios / Materiales: no se ven juntos.
- **Una sola alerta por ahora:** el inicio de obra contra los OK de las áreas externas (RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería,
  Legales). Amarillo a 15 días del inicio, rojo a 3 días, mostrando qué área no contestó. Alertas de pólizas y de fin de obra quedan afuera.
- **Cada OK es «se necesita» / «no se necesita»** (un OK que no se necesita no alerta), y puede llevar un **PDF adjunto** (uno por OK, opcional).
- La ficha suma el **mail de contacto del proveedor** (a mano) y el **número de legajo electrónico**.

**Motivo:** Un panel con muchas alertas, y peor con mails, termina ignorado. Producción pidió lo mínimo que les cambia el día: saber quién
no contestó cuando se acerca el inicio de obra.

**Se descartó:** Avisos por mail (resumen diario o semanal); una pantalla de panel separada del listado; las alertas de pólizas y de fin de
obra (se pueden retomar si hacen falta); avisar por datos vacíos (generaría cientos de alertas con las OC viejas del Excel).

## 2026-10-08 — Seguimiento de OC: solicitar el OK de un área por correo

**Decisión:** Cada OK pendiente tiene un botón «Solicitar OK» (quien puede editar). Se escribe el mail de destino a mano y se envía un aviso fijo
«se solicita el OK» por la infraestructura de mails que ya existe (`EmailHelper::enviarPrioritario`: cola, filtro de dominios y `email_logs`).
Cada solicitud queda en el historial de la OC.

**Motivo:** Es una acción manual de una persona, no un aviso automático (no contradice el «sin mails de aviso» del 2026-10-07). Reusar el
despachador evita infraestructura nueva y cumple el axioma 5.

**Quedó abierto:** texto definitivo del mail y copia (CC) al usuario logueado; el job actual no soporta CC y se agregaría después, si se confirma.

## 2026-10-08 — Seguimiento de OC: rediseño visual del panel, el detalle y el formulario

**Decisión:** Se rediseñan las vistas del módulo sin tocar reglas de negocio, rutas ni permisos.

- **El panel deja de ser una tabla:** una tarjeta por OC, agrupadas en «Urgentes», «Próximas» y «Sin alerta» (el orden ya venía así de
  `scopeOrdenadasPorUrgencia`), con contadores arriba y las pestañas con su cantidad.
- **Los chips de OK van en cinco posiciones fijas.** El OK que no se necesita (y no se dio) deja un hueco punteado en vez de no mostrarse,
  para poder leer los chips en columna. Sigue sin color y sin alertar.
- **Vuelve una señal de alerta además de los chips**, pero distinta de la que se sacó: una franja fina a la izquierda de la tarjeta en el panel
  (la tarjeta no se tiñe) y, en el detalle, un aviso dentro de la tarjeta de OK que dice cuándo empieza la obra y qué áreas faltan.
- **El detalle va en dos columnas:** ficha, PDF e historial (plegado) a la izquierda; OK, fechas, pólizas y mensajes a la derecha.
- **El proveedor se elige con un buscador** (componente Livewire `Formulario\BuscadorProveedor`) en lugar de un select con todos. No ofrece los
  proveedores en estado «Eliminado» (`estado_id` 4), igual que Anexo Solped; el que una OC ya tenía se conserva y se puede recuperar.
- **Los mensajes muestran el nombre real** (`realname`) de quien escribe; el historial sigue con el nombre de usuario.

**Motivo:** El módulo se le va a mostrar a Producción y la información estaba toda con el mismo peso visual. El buscador evita cargar la lista
completa de proveedores en cada formulario.

**Se descartó:** Filtrar el panel por nivel de alerta (obligaría a repetir la regla de alerta en SQL por tercera vez); teñir la tarjeta entera.


## 2026-10-13 — Seguimiento de OC: seguimiento de la entrega en las OC de materiales

**Decisión:** Las OC de materiales pasan a tener su propio seguimiento, centrado en la entrega.

- **El semáforo de materiales es la fecha de entrega contra hoy:** rojo a 3 días o menos (o vencida), amarillo a 10 o menos, el resto sin
  alerta. Los umbrales viven en `OrdenCompra::ALERTA_ENTREGA_ROJO_DIAS` y `ALERTA_ENTREGA_AMARILLO_DIAS`. Sin fecha de entrega no alerta.
- **La alerta dura hasta que la OC se archive**, sin mirar el estado evolutivo: una OC «Cumplida (total)» o «Finalizada» sigue alertando.
  La única excepción es «Se dio de baja», que queda en el panel de activas pero sin alerta. **Provisorio:** Producción lo va a revisar.
- **El estado evolutivo es manual y de referencia** (un select); no se calcula a partir de las fechas ni dispara nada, salvo la excepción de
  «Se dio de baja». Valores, en orden: Pendiente fecha, Pendiente retiro proveedor, Pendiente entrega proveedor, Pendiente entrega Central,
  Cumplida (parcial), Cumplida (total), Se dio de baja, Finalizada.
- **Archivar sigue siendo un estado aparte** (`estado` activa/archivada), que manda sobre todo lo demás. El pedido original traía «Archivada»
  dentro del evolutivo: se reemplazó por «Finalizada» para no tener dos fuentes de verdad.
- **Estado evolutivo y traslado de BAESA son `string`**, con la lista en constantes del modelo (`ESTADOS_EVOLUTIVOS`, `TRASLADOS_BAESA`) y
  validación con `Rule::in`.
- **La póliza de anticipo pasa a ser «anticipo financiero»:** sí/no sin «sin definir» (por defecto No) y una fecha de pago opcional; con
  anticipo y sin fecha, está pendiente de pago. La tarjeta se muestra solo en materiales.
- **Traslado, fecha de retiro y fecha de entrega en Central solo aplican si la entrega está a cargo de BAESA.** Si la OC pasa a Proveedor,
  esos datos se ocultan pero no se borran. Los días de traslado se calculan al mostrar (`diasDeTraslado()`), no se guardan.
- **Se editó la migración consolidada de `ordenes_compra`** (y se recreó solo la base del módulo en desarrollo) en lugar de agregar una
  `add_*`: el módulo todavía no está en producción.

**Motivo:** Producción necesita ver qué entregas están por vencer y en qué tramo está cada una; cuando la entrega es de BAESA, la última
parte depende de la propia empresa y tiene que seguir a la vista hasta que alguien la archive.

**Se descartó:** `ENUM` de MySQL (las listas las define Producción y van a cambiar: cada cambio sería una migración) y `enum` de PHP (no hay
ninguno en el proyecto); calcular el estado evolutivo por fechas; que «Se dio de baja» archive sola la OC; apagar la alerta al cargar la
entrega en Central.

## 2026-10-13 — Seguimiento de OC: una sola tabla, dos pantallas (servicios y materiales) y filtros en el panel

**Decisión:**

- **La tabla `ordenes_compra` no se divide.** Servicios y materiales siguen en una sola tabla, con las columnas del otro tipo vacías.
- **Lo que se separa es la navegación:** cada tipo tiene su listado con URL propia (`seguimientooc/servicios`, `seguimientooc/materiales`)
  y el sidebar pasa de enlace directo a un desplegable con las dos subsecciones. Reemplaza al toggle interno del panel (2026-10-07).
  El tipo sale de la ruta; en el componente Livewire es una propiedad bloqueada.
- **«Volver al Listado» y el redirect del alta van al listado del tipo de la OC** (`OrdenCompra::rutaDelListado()`).
- **Fuera de los listados, el sidebar marca la subsección por el tipo de la OC**, que el controlador anota en el request. Así no hubo que
  tocar `SidebarService` ni el Blade del sidebar: solo cambió la entrada `seguimientooc` de `config/sidebar.php`.
- **Filtros del panel:** rango desde/hasta sobre la fecha del semáforo de cada tipo, sede, estado evolutivo (materiales) y «OK pendiente
  de…» (servicios). Quedan en la URL. Los contadores de alerta y las cantidades de las pestañas no cambian con los filtros.
- **La vista del panel se partió** en un parcial por tipo y uno de filtros.

**Motivo:** Volviendo del detalle de un material se caía siempre en servicios. Y lo compartido entre los dos tipos (historial, mensajes,
sedes, PDF, visibilidad por área, archivar) es lo más caro de duplicar; como ningún dato es obligatorio, una tabla por tipo no permitiría
exigir nada que hoy no se pueda. El costo real estaba en la vista, llena de condicionales por tipo.

**Se descartó:** Una tabla base más una de detalle por tipo, y dos tablas totalmente separadas. Filtrar por nivel de alerta (sigue
descartado desde el 2026-10-08). Atajos de «próximos N días» (alcanza con el rango). Que los filtros recalculen los contadores.

**Para revisar:** si materiales suma algo 1:N (entregas parciales, ítems), eso es una tabla nueva colgando de la OC. Y dividir la tabla
es barato solo hasta el PR a `main`: después implica migrar datos reales.

## 2026-10-13 — Seguimiento de OC: ajustes al panel y a la tarjeta Entrega después de verlo andando

**Decisión:** Corrige dos puntos de la entrada anterior del mismo día.

- **Se quitan las pestañas Servicios / Materiales de la barra del panel.** Con las dos subsecciones en el sidebar eran redundantes.
- **Se quita el filtro «OK pendiente de…» de servicios.** Había sido una interpretación propia del pedido y no hacía falta. Servicios
  queda con rango de fechas y sede.
- **En materiales, la tarjeta del panel muestra el recorrido «lugar de retiro → sede»** cuando hay lugar de retiro cargado.
- **Quién entrega (proveedor o BAESA) se puede cambiar desde el modal de la tarjeta Entrega**, además de la ficha. Al pasar a BAESA
  aparecen ahí mismo el traslado y sus fechas. En el detalle de un material ese dato ya no se repite en Datos generales.

**Motivo:** Uso real del panel con los datos de ejemplo.

## 2026-10-13 — Seguimiento de OC (servicios): OK por área, pedido de documentación, Legales en tres pasos y póliza de reparo

**Decisión:**

- **El semáforo de servicios no cambia:** sigue siendo el inicio de obra según OC contra los OK pendientes (decisión del 2026-10-07).
  Lo que se cuenta desde el pedido de documentación son los **días de cada área**, que es un dato informativo y no una alerta.
- **Cada bloque de OK se edita en su propio modal** (pedido de documentación y cada una de las cinco áreas). Se resolvió con un solo
  componente y un modal que se arma según el bloque elegido, no con seis componentes.
- **El pedido de documentación lleva fecha y un PDF opcional.**
- **Legales pasa a tener tres fechas.** La tercera (Legales → Producción) es la `fecha_ok_legales` que ya existía, así la alerta, el
  contador y el orden del panel no se tocan.
- **Se agrega el inicio real de obra**, solo como registro.
- **La fecha de devolución de la póliza de reparo se calcula** (fin real de obra + 1 año) y deja de ser un campo. Avisa en amarillo a 15
  días y en rojo a 3, **solo en el detalle** y **aunque la OC esté archivada**.
- **La devolución confirmada por el proveedor puede llevar el PDF del correo.**
- **Se elimina «Solicitar OK por mail»** (paso 7 del plan del 2026-10-07). El módulo no manda correos.
- Se volvió a editar la migración consolidada y a recrear solo la base del módulo en desarrollo.

**Motivo:** Pedido de Producción después de usar el detalle de servicios: el modal único era incómodo, el dato que les importa es cuánto
tarda cada área desde que se pide la documentación, y la devolución de la póliza de reparo se les pasaba.

**Se descartó:** Que el semáforo pase a contar días desde el pedido de documentación. Que el inicio real reemplace al de OC en la alerta.
Llevar el aviso de la póliza de reparo al panel (mezcla dos alertas en un mismo orden; queda para más adelante). Aceptar `.msg` / `.eml`
como correo: se adjunta en PDF, igual que los OK.

**Quedó abierto:** cómo avisar de la póliza de reparo sin entrar a la OC, ya que vence cuando la OC suele estar archivada.

## 2026-10-14 — Seguimiento de OC (materiales): estado seguimiento, color por estado, fechas de traslado en el panel y contacto de envío

**Decisión:**

- **«Estado evolutivo» se renombra a «estado seguimiento»** (columna, constante `ESTADOS_SEGUIMIENTO`, filtro, historial). Se hizo con una
  migración nueva (`renameColumn`), no editando la migración de creación: ya estaba aplicada en la base de desarrollo.
- **El estado ambiguo «Pendiente entrega proveedor» se divide en dos:** «Pendiente entrega al proveedor» (nosotros le entregamos algo) y
  «Pendiente entrega del proveedor» (esperamos que él entregue). No hizo falta migrar datos: todavía no hay OC reales, solo el seeder de
  ejemplo.
- **Cada estado tiene un color** (`OrdenCompra::COLORES_ESTADO_SEGUIMIENTO`), usado como chip en el panel y en la insignia del detalle.
- **El panel de materiales suma la fecha de retiro, la fecha de entrega en Central y los días de traslado entre ambas**, cuando la entrega
  está a cargo de BAESA. Ya existían en el modelo (`fecha_retiro`, `fecha_entrega_central`, `diasDeTraslado()`) y solo se veían en el
  detalle.
- **La tarjeta Entrega suma horario de entrega y contacto de envío/distribución** (teléfono y mail), todo texto libre a mano, sin validar
  formato. Es el contacto de quien efectivamente entrega o traslada, que puede no ser el proveedor registrado en la OC — por eso no se
  saca de ningún otro dato ya cargado, y se edita sin depender de quién entrega formalmente.

**Motivo:** Pedido de Producción. «Estado evolutivo» generaba confusión con la fecha de entrega, y el estado único no distinguía quién
tenía que entregar qué a quién. Las fechas de traslado y el contacto de envío son datos que ya hacían falta ver sin entrar al detalle.

**Se descartó:** Migrar datos existentes (no hay). Validar el mail de contacto como email: es un dato informal a mano, no se usa para
nada automático.

## 2026-10-14 — Seguimiento de OC: importe, duplicados y reportes de servicios y traslados

- **`importe` en la OC:** entero, nullable, siempre en USD (sin moneda configurable ni decimales). Es un dato de la ficha, para los dos tipos.
- **«Compra externa» pasa a «Comercio exterior»:** solo cambió la etiqueta; la clave `compra_externa` en la base se conserva (no hay migración
  de datos). Los renglones viejos del historial conservan el texto anterior.
- **Aviso «Duplicado»:** badge sin link cuando otra OC **visible para el usuario** (activa o archivada) repite el número. No cruza áreas: lo que el
  usuario no ve no cuenta (aislamiento por área). Una sola consulta por pantalla (`OrdenCompra::numerosDuplicados`).
- **Reporte de servicios:** columnas de la planilla de gestión de ingreso a planta. **Tiempo de gestión** = el mayor de los días de las áreas
  que **ya dieron el OK**, contados desde el pedido de documentación; las pendientes no suman, y crece cuando otra contesta. Los días por
  área también quedan vacíos mientras el OK está pendiente.
- **Reporte de traslados:** OC de **cualquier tipo** con entrega a cargo de BAESA y fecha de retiro; el período filtra por la fecha de retiro
  («Salida»). Origen = lugar de retiro, Destino = sedes de la OC, Moneda fija USD, Valor carga = `importe`, y fila «Total del período».
  Sin pesos ni tipo de cambio.

**Motivo:** Pedido de Producción, a partir de sus planillas reales (servicios y «Traslados»).

**Se descartó:** Contar las áreas pendientes («van N días») en el tiempo de gestión (se eligió solo las contestadas). Un rango libre de fechas
en traslados (se reusó el modal de período). Referencias y leyenda de póliza del Excel de traslados (texto fijo no pedido).

## 2026-10-21 — Seguimiento de OC: versiones de archivos, límite de ingreso a planta y vencimientos en el panel

- **Archivos con versiones, no una lista suelta:** cada lugar donde hay un PDF tiene una versión actual (la última subida) y las anteriores
  quedan guardadas y se pueden ver. Se implementa sacando `singleFile()` de las colecciones de MediaLibrary (sin tabla nueva: el orden de la
  colección alcanza); los PDF ya cargados quedan como versión actual sin migrar datos.
- **Quitar = borrar solo la versión actual** (para corregir un archivo mal subido); la anterior vuelve a ser la actual. Queda en el historial.
- **Solo PDF**, como hasta ahora (no se suman .msg/.eml ni imágenes).
- **Límite de ingreso a planta:** fecha propia de RRHH, al lado del OK. Es dato de referencia: no cambia el semáforo.
- **Panel de servicios:** ordenar por límite de ingreso o por devolución de reparo y filtrar por vencer / vencidas. Las archivadas no se
  incluyen aparte porque una OC no se archiva hasta devolver el fondo de reparo.

**Motivo:** Pedido de Producción para cerrar el módulo: cargan varios correos por área y quieren ver hasta cuándo puede entrar el personal y
cuánto falta para devolver el fondo de reparo.

**Se descartó:** Una lista de archivos que se acumula sin noción de «actual» (se eligieron versiones). Aceptar correos .msg/.eml. Tabla propia
de versiones como la de Documentos (MediaLibrary ya ordena la colección). Sumar las archivadas al panel cuando se filtra por reparo.

## 2026-10-23 — Seguimiento de OC: la póliza de adjudicación se devuelve 30 días después del fin real de obra

- **Igual que la de reparo:** número, fecha, fecha en que se debe devolver y devolución confirmada por el proveedor (con PDF del correo, con
  versiones). La fecha en que se debe devolver **no se carga**: es el fin real de obra + 30 días.
- **Se elimina `poliza_adjudicacion_vencimiento`** (se cargaba a mano), como pasó con la fecha de devolución de reparo el 2026-10-13.
- **Mismos umbrales que reparo** (detalle amarillo ≤15 / rojo ≤3; panel rojo ≤15), en constantes propias para poder cambiarlos por separado.
- **Panel:** las dos devoluciones comparten la última columna, sin rótulo, en dos renglones (adjudicación arriba, reparo abajo), y hay un botón
  por cada una.

**Motivo:** Pedido de Producción.

**Se descartó:** Conservar el vencimiento manual al lado de la fecha calculada. Un solo botón «Devolución de pólizas» para las dos.

## 2026-11-10 — Historial de cambios (auditoría) con spatie/laravel-activitylog

**Decisión:** Los cambios sobre usuarios (alta, edición campo por campo con valor anterior → nuevo,
baja, restauración y roles agregados/quitados) se registran con `spatie/laravel-activitylog` v4, con la
tabla `activity_log` en la base central `usuarios` (conexión fija en `config/activitylog.php`, no por
`.env`). El causante es el usuario autenticado. Los roles se registran a mano en
`User::sincronizarRoles()` porque `syncRoles()` no dispara eventos de Eloquent. La tabla `logs` sigue
existiendo, pero solo como log de **accesos y seguridad** (logins, logout, cambios de contraseña).
Alcance inicial: solo usuarios; el mecanismo queda listo para sumar otros módulos con el trait
`LogsActivity`.

**Motivo:** Hacía falta saber quién creó o editó un usuario y qué cambió. Activitylog es del mismo
ecosistema Spatie que ya usamos (permission, medialibrary) y resuelve old/new, causante y sujeto sin
código propio. Se usa v4 (no v5) porque v5 exige PHP 8.4 y el entorno corre 8.3.

**Se descartó:** Una tabla de historial propia con trait/observer escrito a mano (más código a
mantener para lo mismo). También unificar los logins dentro de `activity_log`: son eventos de acceso,
no cambios sobre una entidad, y la tabla `logs` ya los muestra en la ficha.

---

## 2026-11-10 — `activity_log` se muda a la base general `plataforma` (reemplaza la conexión de la entrada anterior)

**Decisión:** La tabla `activity_log` vive en la base general `plataforma` (conexión por defecto
`mysql`) y no en `usuarios`. Su migración pasa a `database/migrations/` (raíz). El resto de la
entrada "Historial de cambios (auditoría) con spatie/laravel-activitylog" sigue vigente. De paso, la
conexión `mysql` se suma a `$connectionsToTransact` del `TestCase`, para que los tests no dejen datos
en `plataforma_dev`.

**Motivo:** `activity_log` es infraestructura transversal polimórfica (el sujeto puede ser un modelo de
cualquier módulo), igual que `media` y `email_logs`, que ya viven en `plataforma`. Dejarla en
`usuarios` habría guardado, por ejemplo, el historial de un concurso en la base de Usuarios cuando se
sume otro módulo. El causante siempre es un usuario, pero esa relación se resuelve en Eloquent igual
desde cualquier base. Se movió antes de llegar a producción, sin datos que migrar.

**Se descartó:** Mantenerla en `usuarios` porque hoy solo registra usuarios: describe el alcance
inicial, no la naturaleza de la tabla.

---

## 2026-11-10 — Limpieza de migraciones legacy duplicadas

**Decisión:** Se borran cinco migraciones que crean tablas en la base equivocada:
- en la raíz (`plataforma`): `0001_01_01_000000_create_users_table` (users, password_reset_tokens,
  sessions), `2024_05_31_085906_create_permission_tables`,
  `2024_05_31_103051_add_two_factor_columns_to_users_table` y
  `2024_05_31_103127_create_personal_access_tokens_table`;
- en `Usuarios/`: `2019_08_19_000000_create_failed_jobs_table`.

Regla que queda: en la raíz (`plataforma`) solo va la infraestructura transversal (cache, jobs y
failed_jobs, email_logs, managed_jobs, media, activity_log). Auth, usuarios, roles, permisos,
sesiones, tokens de reset y tokens de API viven en `usuarios`.

**Motivo:** Vienen del "Respaldo inicial" (2025-07) y duplicaban tablas que viven en `usuarios`
(sesiones por `SESSION_CONNECTION=usuarios`, tokens de reset por `passwords.users.connection`).
En producción las cuatro de la raíz figuraban `Pending`: un `php artisan migrate` sin `--path` las
habría creado como basura en `plataforma`. A la inversa, `failed_jobs` se escribe en `plataforma`
(`queue.failed.database` = conexión por defecto) y la copia de `usuarios` estaba muerta. Test que
fija dónde van los tokens de reset: `el_token_de_reset_por_mail_se_guarda_en_la_base_usuarios`.

**Se descartó:** Dejarlas como "historia". No documentan nada real y son una trampa para un migrate
pelado. Tampoco se borran por ahora las tablas huérfanas que ya existen en las bases (por ejemplo
`users`/`roles` en `plataforma_dev`, `failed_jobs` en `usuarios`): es un paso aparte, sobre datos.

## 2026-11-20 — Seguimiento de OC: nombre del transportista, línea de tiempo del traslado BAESA y «Acta Inicio»

- **Transportista:** columna de texto libre en la OC; solo vale con entrega de BAESA y traslado «Transportista», y se borra si el traslado
  cambia de tipo.
- **Línea de tiempo:** retiro y entrega en Central son los extremos (las fechas que ya existían); los eventos del medio van en una tabla
  propia, con texto libre y fecha opcional acotada entre los dos extremos. Se editan y se borran (con permiso de editar la OC) y cada
  cambio queda en el historial de la OC. Un evento sin fecha se ordena justo después del que se cargó antes que él.
- **Coherencia:** el retiro y la entrega en Central no se pueden mover dejando afuera a un evento con fecha.
- **«Acta Inicio»:** cambia solo la etiqueta; la columna `fecha_inicio_real_obra` se conserva.

**Motivo:** Pedido de Producción.

**Se descartó:** Eventos fijos como los mensajes (sin editar ni borrar). Eventos sin fecha al final de la línea. Mostrar en el panel solo el
último evento o un desplegable por fila (se eligió la mini línea con puntos). Renombrar la columna a `fecha_acta_inicio`. Una lista de
transportistas: se escribe a mano.

## 2026-12-01 — Integración del módulo Auditoría

El módulo de riesgos, construido como proyecto aparte con su propio usuario, áreas y roles, pasa a
ser el módulo 14 de plataforma (ver `docs/modulos/14-AUDITORIA.md`).

- **Base propia `auditoria`** con el esquema consolidado del standalone (arranca de cero, sin datos
  que migrar) y **sin FKs** hacia `users`/`areas`.
- **Áreas y usuarios reales**: el área es la de `usuarios.areas` (`Auditoria\Area` extiende la de
  plataforma). El "tope" de Auditoría es una marca propia del módulo (tabla `gerencias`), no el
  tipo de área: el organigrama refleja la realidad (Prensa es Coordinación) y Auditoría decide quién
  valida sus riesgos.
- **Tipos de área**: se cargan y asignan los de `tipos_area` (Gerencia, Coordinación, Área, Central,
  Unidad, Sector). La coordinación de Auditoría (id 3) toma su nombre real y sus dos unidades.
- **Vocabulario**: empleado → Colaborador, gerente → Responsable Primario.
- **Permisos granulares** `Auditoria/<Recurso>/<Ver|Editar|Validar|Aprobar>` + Testear, Auditar,
  Revisar, Firmar; `Auditoria/Acceso` es solo lectura, como en el resto de plataforma. Las policies
  combinan permiso (qué) con jerarquía y estado (dónde/cuándo).
- **"Sin área" deja de ser superusuario** (246 de 460 usuarios no tienen área): rol `Auditoria/Admin`.
- **El `Gate::before` del superadmin no aplica a Auditoría**: un `true` ciego salteaba el ciclo de
  estados (validar lo aprobado). El superadmin entra como `Auditoria/Admin` por la policy. Test:
  `el superadmin no saltea el ciclo de estados de auditoria`.
- **Comité con panorama global** (`veTodasLasAreas()`): en el standalone estaba en la raíz del árbol;
  acá está en su área real, así que se explicita para la lectura (panel, vencimientos, reportes). No
  le abre borradores ajenos y crear sigue atado a la jerarquía (D-052).
- **Instalación** con `php artisan auditoria:instalar` (patrón 2026-10-07), que también ajusta el
  organigrama y hace la carga inicial con los ids reales.
- `SidebarService`: el `permission` de un ítem de submenú acepta un array (alcanza con alguno).
  `Controller` base suma `AuthorizesRequests`.

**Motivo:** Fase 6 del cronograma de Auditoría: que viva en el sistema de la empresa con los usuarios,
el organigrama y los permisos reales, "que ande y no rompa el resto".

**Se descartó:** Portar las ~60 migraciones una por una (no hay datos productivos). Un flag
`es_unidad_de_gestion` en `usuarios.areas` (mete en el core una regla de un solo módulo) o
clasificar a Prensa como Gerencia (el organigrama deja de ser fiel). Derivar el responsable primario
de `areas.responsable_id` en vez de un rol (reescribía el núcleo de autorización; queda para después).
Permisos por acción sin recurso (no permitían, por ejemplo, validar solo controles).

## 2026-12-02 — El login lleva al buscador; el espacio de Sistemas deja de llamarse «dashboard»

- Después del login se cae en el buscador de la plataforma (`fortify.home = '/'`), que es la puerta de entrada común a todos. El espacio de
  tickets e inventario personal es un lugar al que se va, no el inicio.
- Ese espacio se llama **Sistemas** en todas las capas (ruta `home.sistemas`, URL, vista, componentes Livewire), como Capacitaciones.
  `/home/dashboard` queda como redirect para no romper links guardados.
- Los usuarios de un rol se pueden asignar desde el propio rol, pasando por `User::sincronizarRoles()` para que quede en el historial.

**Motivo:** Usabilidad: el nombre «dashboard» no decía qué era, y asignar un rol nuevo obligaba a recorrer usuario por usuario.

**Se descartó:** Renombrar solo lo visible y dejar los componentes en el namespace `Dashboard`. Una pantalla aparte para los usuarios del
rol: se edita dentro del modal «Usuarios» del detalle del módulo y en Editar Rol, con el mismo componente.

## 2026-12-02 — Los tests corren sobre bases `*_testing`, nunca sobre las de dev

- Cada conexión apunta en `phpunit.xml` a su base `<modulo>_testing`. `Tests\TestCase` aborta antes
  del boot si alguna no termina en `_testing` (el candado), y `tests:preparar-bases` repite el chequeo
  antes de tirar o crear una base. Reemplaza el criterio anterior de correr contra la MySQL de dev con
  `DatabaseTransactions`.
- Las bases se arman desde las migraciones de cada módulo más una base mínima
  (`database/seeders/Testing/BaseTestingSeeder`: `modulos`, roles `Auditoria/*`, estados de Concursos
  y Proveedores). `tests/bootstrap.php` las rearma solo si cambió la huella de migraciones o seeders.
- Se va `BaseAuditoriaVacia` (vaciaba ~2.400 filas reales en cada test de Auditoría) y el
  `RefreshDatabase` de `ConcursoControllerTest`, que hacía `migrate:fresh` sobre `plataforma_dev`.
- Conexiones PDO persistentes en tests: sin eso, ~16.000 conexiones TCP por suite agotaban los
  puertos de Windows.
- Auditoría se parte en 9 grupos PHPUnit (`auditoria-riesgos`, `-acceso`, `-planes`…). Se corre en
  tres niveles: archivo o grupo mientras se programa, módulo antes de commitear, suite completa antes
  de mergear o deployar.
- `InstalarTest` prueba solo lo genérico del instalador: el organigrama y la carga inicial usan ids
  de producción y son pasos de una sola vez.

**Motivo:** Los tests tocaban la base real (vaciados revertidos, un `migrate:fresh` sobre la principal) y
la suite tardaba más de 7 minutos, sin forma de acotar dentro de Auditoría. Sobre bases vacías y con
conexiones persistentes, la suite completa baja a ~3 minutos.

**Se descartó:** SQLite en memoria (las migraciones y algunas queries son de MySQL; probaría otro
motor). `db:wipe` para limpiar las bases de test (en MariaDB lista tablas de todas las bases del
servidor). `--parallel` (sin bases por proceso, los procesos se bloquean entre sí). Revisar los 700
tests de Auditoría buscando redundancias: con el costo por test en ~0,3 s, consolidar más matrices que
`VisibilidadTest` ahorraría ~15 s sobre 3 minutos.

## 2026-12-03 — El módulo Auditoría pasa a llamarse Gestión de Riesgos

- La empresa pidió que el módulo no se llame «Auditoría»: lo que hace es gestión de riesgos, no un
  encargo de auditoría. Se renombra todo el módulo, no solo la etiqueta del menú.
- Convención, la misma que SeguimientoOC: `GestionRiesgos` en namespaces, carpetas PHP, nombre en
  `modulos` y prefijo de permisos y roles (`GestionRiesgos/Riesgos/Ver`, `GestionRiesgos/Admin`), y
  `gestionriesgos` todo junto en conexión, disco, config, base (`gestionriesgos`, `gestionriesgos_testing`),
  env (`DB_*_GESTIONRIESGOS`), URL, nombres de ruta, vistas y grupos de tests. En la UI: «Gestión de Riesgos».
  Excepción: los componentes Livewire se nombran `gestion-riesgos.…` (`<livewire:gestion-riesgos.panel-riesgos />`),
  porque Livewire deriva el nombre del namespace en kebab-case. Con `gestionriesgos.…` anda en Windows, que no
  distingue mayúsculas, pero en Linux no encuentra la clase.
- El actor **Auditor** conserva su nombre (`GestionRiesgos/Auditor`, `.../Propuestas/Auditar`): es la
  persona de Auditoría Interna. También conservan el nombre las áreas reales del organigrama
  (Coordinación y Unidad de Auditoría Interna) y los usos de «auditoría» como registro de cambios.
- El módulo no estaba en `main` ni deployado: no hay migración de datos. La base de dev se rearma con
  `gestionriesgos:instalar`. Por eso se borra `ROLES_RENOMBRADOS` del instalador (renombraba roles
  viejos del comité) junto con su test.
- La historia (esta bitácora, `docs/CHANGELOG.md`, `docs/updates/`, `docs/modulos/gestionriesgos/DECISIONES.md`
  y `reconstruccion*.md`) no se reescribe: ahí el módulo sigue diciendo «Auditoría».

**Motivo:** Pedido de la empresa. Hacerlo ahora, antes del primer deploy, sale gratis. Después habría
exigido migrar permisos, roles, `modulos`, `media.model_type` y `activity_log.subject_type` en producción.

**Se descartó:** Cambiar solo la etiqueta del menú y dejar `Auditoria` por dentro. Mezclar dos nombres
para lo mismo es justo la deuda que este proyecto viene pagando. `gestion_riesgos` con guion bajo:
se aparta de cómo `routes/web.php` arma el archivo de rutas (`strtolower` del nombre del módulo).

## 2026-12-10 — Gráficos con Chart.js, cargado sólo donde se usa

- La plataforma no tenía librería de gráficos: lo que había eran tiles y tablas en HTML y Tailwind.
  El Tablero de Gestión de Riesgos (D-087 del módulo) la necesita, así que entra **`chart.js`** (MIT)
  como dependencia npm.
- No es un framework front nuevo ni cambia el axioma 7. Todo sigue server-rendered: el servidor
  arma una especificación chica de cada gráfico, y un componente Alpine (`grafico`,
  `resources/js/graficos.js`) la dibuja. El componente se registra en `app.js` sobre la instancia de
  Alpine que arranque, la de Livewire o la propia.
- **Carga diferida:** `import('chart.js')` dinámico. Vite lo separa en su propio chunk (~76 KB gzip)
  y sólo se descarga en pantallas con gráficos.
- **Reutilizable desde cualquier módulo:** hoy la tarjeta Blade vive en `components/gestionriesgos/`.
  Si otro módulo la necesita, se mueve a `components/` común.

**Motivo:** Pedido del usuario, un panel de visualización interactivo.

**Se descartó:** ApexCharts, la primera elección. Desde la v5 exige licencia paga a organizaciones
con más de USD 2M de facturación, aun en uso interno, y la última MIT (4.7) está congelada.

## 2026-12-16 — Contadores en el menú lateral

- Un ítem de submenú de `config/sidebar.php` puede declarar `'contador' => [Clase::class, 'metodo']`.
  `SidebarService::getContador()` resuelve la clase del contenedor y llama al método con el usuario.
  El método devuelve `null`, y entonces no se muestra nada, o `['valor', 'color', 'titulo']`, con
  `color` en `rojo`, `amarillo` o `violeta`.
- Se calcula **una vez por request**, y solo para los ítems visibles con ruta existente.
- **El ítem lleva una pastilla con el número.** El título de un desplegable lleva además un punto con
  el color más urgente, que se ve solo con el menú plegado.
- Lo usa primero Gestión de Riesgos con Pendientes y Vencimientos (`ContadoresMenu`, ver D-097 del
  módulo).
- **Costo:** cada contador son consultas en cada página. Conviene que sean conteos, no que armen
  pantallas.

**Motivo:** Pedido del usuario: ver en el menú si tiene pendientes o vencimientos sin entrar a cada
pantalla.

**Se descartó:** un caso puntual en la vista del sidebar para Gestión de Riesgos. Hardcodea el módulo
en la navegación, que se deriva de la config (axioma 3).

Tests: `SidebarContadorTest`.
