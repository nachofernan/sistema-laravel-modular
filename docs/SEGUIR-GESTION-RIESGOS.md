# Seguir acá con Auditoría

Punto de partida para retomar el trabajo sobre el módulo Auditoría (módulo 14) en una sesión nueva.
Leé esto primero y después, si hace falta detalle, los documentos que se nombran abajo. Cuando lo
pendiente se cierre, este archivo se borra o se reemplaza por los ítems que queden en `docs/ROADMAP.md`.

## Contexto en tres líneas

Auditoría (gestión de riesgos) se construyó como proyecto aparte (`c:\xampp\htdocs\auditoria`, con su
propio usuario, áreas y roles) y el 2026-12-01 se integró a plataforma en la rama `feat/auditoria`
(6 commits, **sin push ni PR**). El standalone queda sólo como referencia: no se trabaja más ahí.

## Qué leer

| Documento | Para qué |
|---|---|
| `docs/modulos/14-GESTION-RIESGOS.md` | Cómo vive el módulo en plataforma: dónde está cada cosa, roles y permisos, instalador |
| `docs/DECISIONES.md` (entrada 2026-12-01) | Las decisiones de la integración y lo que se descartó |
| `docs/updates/2026-12-01_integracion-auditoria.md` | Qué se trajo, cambios de semántica respecto del standalone, verificación |
| `docs/modulos/gestionriesgos/` | Docs del dominio traídas del standalone (`modulo-gestionriesgos.md`, `DECISIONES.md` D-001…D-060, manual, roadmap) |

## Estado

- Base `gestionriesgos_dev` migrada y con la carga inicial hecha (`php artisan gestionriesgos:instalar` ya corrió
  en dev: 165 riesgos, 173 controles, 92 objetivos, 63 planes, 191 tareas; mismos conteos que el
  standalone).
- El organigrama de `usuarios_dev` ya quedó ajustado: tipos de área, coordinación de Auditoría (id 3)
  con sus dos unidades y la tabla `gerencias` (tope).
- Tests: `tests/Feature/GestionRiesgos` 741/741 en verde (~7 min). Suite completa: sólo fallan los 3 de
  `ConcursoControllerTest` (`oferta_documentos`), que ya fallaban en `main`.

## Pendiente, en orden

1. **Prueba visual con usuarios reales** (la hace el usuario): Doncheff (responsable primario),
   Mercapidez (comité + responsable primaria), Barbarulo (auditor + colaborador), Biasi
   (colaborador) y alguien sin rol (no ve Auditoría en el menú, 403 en `/gestionriesgos`).
2. **Diseño**: llevar las vistas del módulo al diseño del resto del sistema.
   - Hecho (2026-12-02): cabecera y ancho. Todas las pantallas usan `<x-page-header>` a todo el ancho
     (fichas con badges y tipo · área · gerencia en el subtítulo, y «Volver» en las acciones). Los
     listados, el Panel, Pendientes, Vencimientos, Interno y la Revisión inicial van a ancho completo;
     las fichas, en `max-w-7xl`; los formularios simples, en `max-w-4xl`, y los que tienen panel lateral
     (control y riesgo, create/edit), en `max-w-7xl`. Los botones de la cabecera usan el estilo del
     sistema (`rounded-md`, `px-3 py-1.5`).
   - Pendiente: el cuerpo de las pantallas (cards `rounded-xl`, tablas, filtros, inputs, pestañas, el
     indigo), los modales de detalle y el PDF.
3. **Perfil de Munafó y Cufré** (hoy rol Comité provisorio): definir el perfil "semi-superusuario" y
   cómo Munafó reemplaza a Mercapidez en las aprobaciones. Se ajusta en
   `RolesInicialesSeeder::ROLES` antes de producción; después, desde Usuarios.
4. **Detalles chicos, sin apuro**: el layout de plataforma no muestra el `@section('title')` de cada
   pantalla; la entrada «Interno» del menú usa `GestionRiesgos/Riesgos/Editar` y también la ve el comité.
5. **Push, PR y producción**:
   - push de `feat/auditoria` y PR contra `main`;
   - en producción: crear la base, completar `DB_DATABASE_GESTIONRIESGOS` / `DB_USERNAME_GESTIONRIESGOS` /
     `DB_PASSWORD_GESTIONRIESGOS` en el `.env`, correr `php artisan gestionriesgos:instalar` (opcional
     `--admin=<id>`) y `php artisan storage:link`;
   - el instalador verifica que los ids de `MapeoCargaInicial::USUARIOS` sean las personas esperadas
     antes de cargar; las áreas nuevas se resuelven por nombre.
6. **Limpieza local**:
   - borrar la base `auditoria_esquema_tmp` (se usó para comparar esquema y conteos);
   - el backup de `usuarios_dev` previo al instalador quedó en una carpeta temporal de Claude
     (`...\scratchpad\usuarios_dev_antes_auditoria.sql`); si se quiere conservar, moverlo.

La clasificación de tipos de área (`OrganigramaSeeder::TIPOS_EXPLICITOS`) quedó revisada y aprobada
por ahora.

## Cuidados aprendidos (no repetir)

- **Nunca `getTableListing()` para vaciar/recorrer tablas de un módulo**: en MariaDB devuelve las
  tablas de *todas* las bases del servidor. Las tablas del módulo se listan explícitas
  (`tests/Concerns/BaseAuditoriaVacia.php`, `GestionRiesgosInstalar::TABLAS_DOMINIO`).
- **No cortar una corrida de tests a mitad de camino**: el `php.exe` queda vivo con su transacción
  abierta y bloquea las tablas de `usuarios` (lock wait). Si pasa, reiniciar MySQL desde XAMPP.
- **No correr dos suites en paralelo** contra la misma base: se pisan los locks.
- `gestionriesgos:instalar --force` vacía con TRUNCATE (commit implícito): no usarlo en tests.
- Los modelos de Auditoría viven en otra base: nada de `whereHas` hacia `user`/`area`, transacciones
  con `DB::connection('gestionriesgos')`, reglas `exists:` con la conexión (`exists:usuarios.areas,id`).
