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
- [ ] Recibir el CSV y diseñar la tabla de OC (columnas).
- [ ] Base de datos + conexión + migración + modelo.
- [ ] Alta del módulo en la tabla `modulos` + permisos.
- [ ] Listado / alta / edición.
- [ ] Panel con alertas de vencimiento.
- [ ] Mails de aviso (cola + `email_logs`).
- [ ] Test del flujo principal, docs, PR.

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
