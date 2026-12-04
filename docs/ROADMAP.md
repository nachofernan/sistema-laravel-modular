# Roadmap

Tareas pendientes y realizadas desde Julio 2026. Las tareas anteriores a esta fecha
están en `docs/archivo/HOJA_DE_RUTA.md` (legacy).

Leyenda: ✅ hecho · 🔲 pendiente · ⏸ postergado/a futuro · ❌ descartado

---

## Fundaciones

| Estado | Tarea |
|--------|-------|
| ✅ | Tests: infraestructura base (DatabaseTransactions multi-DB, Pest funcional) |
| ✅ | Tests: bases `*_testing` aisladas de dev con candado, rearmado automático, conexiones persistentes y grupos de Auditoría (2026-12-02; resuelve el `RefreshDatabase` pendiente de `ConcursoControllerTest`) |
| ✅ | Tests: cobertura básica de modelos — AdminIP, Usuarios, Tickets, Inventario, Documentos, Capacitaciones |
| ✅ | Tests: cobertura básica de modelos — Automotores, Despacho |
| ✅ | Tests: cobertura básica de modelos — Proveedores (ya existían, todos en verde) |
| ✅ | Tests: cobertura básica de modelos — Concursos (ya existían; limpieza de drift de esquema, ver sección Concursos) |
| 🔲 | Seeders de desarrollo: usuarios con roles, datos mínimos por módulo |
| ✅ | Upgrade Laravel 11 a 13 completo: código, tests y merge a `main` (PHP de producción ya en 8.3+) |
| ✅ | Documentación: CLAUDE.md, ARQUITECTURA.md, docs/modulos/ (12 módulos) |

---

## AdminIP

| Estado | Tarea |
|--------|-------|
| ✅ | Validación de formato de IP — ya existía en los componentes Livewire (`Crear`/`Editar`), no como `FormRequest`; tarea de la hoja de ruta legacy dada por cumplida |
| ✅ | Limpieza: eliminado `CategoriaController` (resource vacío), ruta `adminip.categorias.*` y link de nav comentado — sin ninguna vista ni uso real |
| ⏸ | Migración: índice único en campo `ip` (verificar duplicados antes de aplicar) |
| ⏸ | `categoria_id` existe en `ips` (FK a `categorias`) pero no está implementado en la app (sin relación Eloquent, sin campo en formularios): implementar la categorización real o eliminar la columna y la tabla `categorias` |

---

## Tickets

| Estado | Tarea |
|--------|-------|
| ✅ | Limpieza: eliminar código muerto comentado en los tres controllers (`Mail::to`, `dispatch` legacy) |
| ✅ | Rutas: comentario en `web.php` aclarando la separación usuario/encargado |

---

## Documentos

| Estado | Tarea |
|--------|-------|
| 🔲 | Campo `publico` en modelo/tabla para control de acceso por campo (actualmente es por ruta) |
| 🔲 | Versionado básico de archivos |
| ✅ | Bug de esquema: `documentos.categoria_id` existía en la base real (NOT NULL, FK a `categorias`) pero nunca se había migrado — un entorno nuevo rompía al crear cualquier documento. Agregada migración correctiva `add_categoria_id_to_documentos_table` |
| ✅ | Limpieza: eliminado `Home\DocumentoController` (resource vacío salvo un método que duplicaba `HomeController::documentoCategoria()`; ninguna ruta lo usaba) |
| ✅ | Fix menor: doble asignación redundante en `DocumentoController::store()` |

---

## Inventario

| Estado | Tarea |
|--------|-------|
| ⏸ | Migración: renombrar tabla `valors` → `valores` |
| ✅ | Limpieza: eliminar query muerto `Elemento::all()` en `index()` |
| ✅ | Validación en `ElementoController::store()` |
| ✅ | Exportación a Excel del listado de elementos |

---

## Capacitaciones

| Estado | Tarea |
|--------|-------|
| ✅ | Notificaciones por email al invitar a una capacitación |
| 🔲 | Vista de resultados/estadísticas de encuestas |
| ✅ | Limpieza: eliminado `RespuestaController` (resource 100% vacío, sin ninguna ruta registrada) |

---

## Automotores

| Estado | Tarea |
|--------|-------|
| ✅ | Extraer constantes en `getNecesitaServiceAttribute()` (KM_INTERVALO_SERVICE y ventanas) |
| ✅ | Documentar campo `kz` en `Copres` (identificador de factura SAP) |
| ✅ | Exportación a Excel de COPRES |
| ✅ | Limpieza: eliminar query muerto en `CopresController::index()` |
| ✅ | Tests feature: Vehiculo (incluye lógica de `necesita_service`), Copres, Service — con factories nuevas |

---

## Despacho

| Estado | Tarea |
|--------|-------|
| ✅ | Documentar el proceso de carga automática de archivos PRN — no es cron ni ruta de red: es carga manual desde el browser con autodetección del registrador por el header del archivo (Alpine.js lee los archivos como base64 y llama a Livewire) |
| ✅ | Tests feature: Maquina, Registrador, Lectura (relación many-to-many + agregación) — con factories nuevas |
| ✅ | Bug: `Maquina::lecturas()` (`hasManyThrough`) roto — asumía FK directa que no existe en una relación many-to-many. Eliminado (sin uso; `VisorDiario` ya arma las lecturas a mano) |
| ✅ | Bug: `Lectura::getMaquinaAttribute()` roto — llamaba a una relación singular inexistente en `Registrador`. Eliminado (sin uso) |

---

## Proveedores

| Estado | Tarea |
|--------|-------|
| ⏸ | Migración: renombrar tabla `proveedors` → `proveedores` (alto impacto, requiere backup) |
| ✅ | Repair loop en `ValidacionController::index()` → movido a comando `proveedores:reparar-validaciones` |
| ✅ | Limpieza de código muerto en `DocumentoController` y `Proveedor` model |
| ✅ | Documentar `falta_a_vencimiento()` (addYear = workaround 32-bit + fechas lejanas) |
| ❌ | Extraer lógica de validación a un servicio (descartado: lógica ya bien distribuida, sin duplicación) |

---

## Concursos

| Estado | Tarea |
|--------|-------|
| ❌ | Job/comando para auto-actualizar estados en DB (descartado: transición manual por diseño, decisión del comité) |
| ✅ | Documentar gestión de claves de encriptación (ConcursoEncryptionService + docs/modulos/12-CONCURSOS.md) |
| ✅ | Panel de resumen previo a apertura de sobres (invitados, ofertas, docs a desencriptar/eliminar) |
| ✅ | Limpieza de código muerto en Concurso model, ProrrogaController y AccionesConcurso |
| ✅ | Limpieza de drift de esquema post-migración `reestructurar_documentos_concursos` (jul 2025): eliminado modelo `Documento`/factory/test viejos (tabla `documentos` ya no existe), corregidos `DocumentoTipoFactory` y `OfertaDocumentoFactory` (campos `encriptado`/`validado` que no existen en las tablas actuales) |
| ✅ | `ConcursoControllerTest` (API JWT) fallaba con 401 en los 9 tests del archivo (2026-08-25): `setUp()` no mandaba `email` a `/api/generate-token` (la query `where('correo', $email)` no matcheaba) y leía `data.token` en vez de `token` (el endpoint devuelve el token plano). Bug del test, no del contrato JWT (`AuthController`/`VerifyJWT` estaban bien). Sigue pendiente: `RefreshDatabase` vs `DatabaseTransactions` en este archivo (inconsistente con el resto de la suite) |
| 🔲 | En `ConcursoControllerTest`, 3 tests de `eliminarDocumento`/`darBajaOferta` fallan con `Table 'plataforma_dev.oferta_documentos' doesn't exist` (2026-08-25): la query corre contra la conexión `mysql` default en vez de `concursos`, aparentemente al pasar por `getFirstMedia()`/`$media->delete()` de Spatie MediaLibrary (gotcha conocido: el modelo `Media` de Spatie usa la conexión default salvo config explícita). Toca aislamiento multi-DB (axioma 1) — requiere investigación aparte antes de tocar código |

---

## Usuarios

| Estado | Tarea |
|--------|-------|
| ✅ | Historial de cambios de usuarios (spatie/activitylog) y log de accesos completo (logout, login fallido, resets de contraseña) |
| ⏸ | Migración: consolidar campos duplicados `name`/`realname`/`nombre`/`apellido` en `users` |
| ✅ | Limpieza: constructor comentado sin uso en `UserController` (reemplazado hace tiempo por `middleware()` estático) |
| ✅ | Limpieza: ruta de `email-queue.index` duplicada (una comentada) y comentarios de relleno sin valor en `routes/usuarios.php` |
| ✅ | Limpieza: eliminado `EmailQueueController::updateEnvFile()` (privado, nunca llamado — sus dos call-sites estaban comentados) |
| 🔲 | Bug: los toggles del panel `/usuarios/email-queue` (envíos automáticos y filtro de dominio) no persisten — solo afectan el proceso PHP de esa request AJAX, ni el worker de la cola ni el próximo request los ven. Ver `docs/modulos/01-USUARIOS.md` para el detalle y una propuesta de fix (Cache o tabla de configuración en vez de `config()` en runtime) |
| 🔲 | `destroy()`/`show()` vacíos sin implementar en `AreaController`, `SedeController`, `ModuloController`, `PermissionController`, `RoleController` (y `UserController::destroy()`, sin uso — el borrado real de usuarios vive en el componente Livewire `EliminarModal`) — nunca se implementó baja para esos recursos, no es código muerto sino feature incompleta |

---

## Gestión de Riesgos

| Estado | Tarea |
|--------|-------|
| ✅ | Reuniones de comité: programables a futuro, orden del día desde Pendientes, resumen en altas / cambios / bajas, visibles para todo el módulo (D-070, 2026-12-03) |
| ✅ | Ajustes de cierre: Enviar a comité, revisión completa, rol Unidad de Integridad, mínimo 1-1, responsable del riesgo = gerente, tareas dentro del plan, planes con tareas vencidas (D-074 a D-079, 2026-12-04) |
| 🔲 | Borrar sola la tarea recién creada desde un plan si se rechaza la propuesta que la vinculaba (D-078) |
| 🔲 | Ficha de tarea: no listar planes que el usuario no puede ver |
| 🔲 | Asociar los rechazos del comité a la reunión, para que el resumen de una reunión los muestre (descartado por ahora en D-070) |

---

## A eliminar (módulos deprecados)

| Estado | Tarea |
|--------|-------|
| ✅ | Eliminar módulo Fichadas (rutas, controllers, modelos, vistas, registro en `modulos`) — 2026-08-25 |
| ✅ | Eliminar módulo Mesa de Entradas (ídem) — 2026-08-25 |
