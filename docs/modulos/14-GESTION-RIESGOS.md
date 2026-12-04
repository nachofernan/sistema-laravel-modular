# 14 — Gestión de Riesgos

> Hasta el 2026-12-03 el módulo se llamó **Auditoría** (ver `docs/DECISIONES.md`, 2026-12-03). Los docs
> históricos (decisiones, updates, changelog) conservan el nombre viejo.

Módulo de gestión de riesgos: riesgos, controles que los mitigan, objetivos (incluido el PEIS),
planes de acción y tareas, con ciclo de estados `borrador → validado → aprobado` (o `borrado`),
historial polimórfico de actualizaciones y autorización por jerarquía de áreas. Se construyó como
proyecto aparte y se integró a plataforma en diciembre de 2026.

El **qué** detallado del dominio (modelos, cálculo del residual, wizard, componentes Livewire) sigue
en [`gestionriesgos/modulo-gestionriesgos.md`](gestionriesgos/modulo-gestionriesgos.md), y sus decisiones de negocio
(D-001 a D-060) en [`gestionriesgos/DECISIONES.md`](gestionriesgos/DECISIONES.md). Este archivo documenta cómo
vive el módulo **dentro de plataforma**: lo que cambió al integrarlo.

## Dónde vive cada cosa

| Capa | Ubicación |
|---|---|
| Base | conexión `gestionriesgos` (`DB_DATABASE_GESTIONRIESGOS`), migraciones en `database/migrations/GestionRiesgos/` |
| Modelos | `app/Models/GestionRiesgos/` (todos con `$connection = 'gestionriesgos'`, salvo `Area`) |
| Usuario | trait `app/Models/Concerns/UsuarioGestionRiesgos.php` en el `User` de plataforma |
| Policies | `app/Policies/GestionRiesgos/`, registradas en `AuthServiceProvider` |
| Controladores / Livewire | `app/Http/Controllers/GestionRiesgos/`, `app/Livewire/GestionRiesgos/` |
| Servicios / enums / exports | `app/Services/GestionRiesgos/`, `app/Enums/GestionRiesgos/`, `app/Exports/GestionRiesgos/` |
| Vistas | `resources/views/gestionriesgos/`, `livewire/gestionriesgos/`, `components/gestionriesgos/`; layout `layouts/gestionriesgos.blade.php` (hereda `app-sidebar`, las vistas llenan la sección `gestionriesgos`) |
| Rutas | `routes/gestionriesgos.php` (prefijo `gestionriesgos`, nombres `gestionriesgos.*`, middleware `role:GestionRiesgos/Acceso`) |
| Menú | entrada `gestionriesgos` en `config/sidebar.php` |
| Adjuntos | MediaLibrary, tabla `media` central, disco `gestionriesgos` |
| Config del dominio | `config/gestionriesgos.php`, `riesgo_preguntas.php`, `control_preguntas.php`, `plan_preguntas.php`, `riesgo_ambiental.php` |
| Seeders | `database/seeders/GestionRiesgos/` (catálogos, organigrama, roles iniciales) y `CargaInicial/` con los CSV en `datos/` |
| Tests | `tests/Feature/GestionRiesgos/` |

## Áreas y usuarios

- **El área es la del organigrama** (`usuarios.areas`). `App\Models\GestionRiesgos\Area` extiende
  `App\Models\Usuarios\Area` y le suma los recorridos del árbol (`obtenerIdsSubarbol`,
  `idsAreasDeResponsables`, `gerencia()`…). El padre es `area_id`.
- **El tope ("gerencia") es una marca del módulo**: tabla `gerencias` de la base `gestionriesgos`. No es el
  tipo de área del organigrama: Prensa es una Coordinación y valida sus propios riesgos.
- **No hay FKs cross-base**: `user_id`, `area_id`, `*_por_id`, `gerencia_id` son índices; las
  relaciones se resuelven en Eloquent. Nada de `whereHas('user')` desde un modelo de gestión de riesgos
  (subconsulta en otra base): se resuelve con `whereIn` de ids (ver `HasVisibilityScope`).
- `User::area()` sigue siendo el área core; para los métodos del módulo está `areaGestionRiesgos()`.

## Roles y permisos

Patrón de plataforma: `GestionRiesgos/Acceso` es solo lectura y los demás roles suman acciones.

| Rol | Ex rol del standalone | Permisos |
|---|---|---|
| `GestionRiesgos/Acceso` | — | `GestionRiesgos/<Recurso>/Ver` |
| `GestionRiesgos/Colaborador` | empleado | `*/Editar`, `RevisionInicial/Revisar` |
| `GestionRiesgos/ResponsablePrimario` | gerente | `*/Editar`, `*/Validar`, `RevisionInicial/Firmar` |
| `GestionRiesgos/CoordinacionComite` | comite | `*/Editar`, `*/Aprobar`, `Comites/Gestionar` |
| `GestionRiesgos/Auditor` | auditor | `Controles/Testear`, `Propuestas/Auditar` |
| `GestionRiesgos/UnidadDeIntegridad` | — | `Planes/Editar`, `Tareas/Editar`, `Propuestas/Integridad` (D-069) |
| `GestionRiesgos/Admin` | usuario sin área | todos |

Recursos: `Riesgos`, `Controles`, `Objetivos`, `Planes`, `Tareas`. Los paquetes están en
`GestionRiesgosInstalar::roles()` y se pueden retocar desde Usuarios › Módulos; reinstalar los realinea.

Cada método de policy es **permiso (qué acción) + jerarquía de área y estado (dónde y cuándo)**. El
permiso no agranda el alcance por área y la jerarquía no habilita una acción sin permiso. La
calidad en que actúa alguien con dos roles (D-052) sigue saliendo de los roles (`esComite()`,
`tieneRolResponsablePrimario()`, `esSoloComite()`).

- **Sin área ya no es superusuario** (la mitad de los usuarios de plataforma no tiene área): el
  alcance total es `GestionRiesgos/Admin` o el superadmin (`esAdminGestionRiesgos()`).
- **Comité**: opera (edita, aprueba) en cualquier área y ve el panorama completo (panel, vencimientos,
  reportes: `veTodasLasAreas()`), como en el standalone donde estaba en la raíz del
  árbol. No ve borradores ajenos y crea sólo en su subárbol (D-052).
- **Unidad de Integridad** (D-069, renombrado en D-075; antes "Oficial de Cumplimiento"): asesor de integridad. Ve el panorama completo como el comité,
  crea planes y tareas en su área y, en riesgos de integridad (`tipos_riesgo.es_integridad`, hoy
  Corrupción) validados o aprobados, propone planes y cambios en sus planes. No valida ni aprueba.
- **Cambio a otra gerencia** (D-068): lo valida quien gestiona el área de destino
  (`Actualizacion::areaQueValida()`).
- **Reuniones de comité** (D-061, D-070): ABM (`gestionriesgos.reuniones-comite.*`) sólo con
  `GestionRiesgos/Comites/Gestionar` (coordinación del comité y admin); listado y ficha los ve todo el
  módulo. Las aprobaciones se asocian a una reunión por `actualizaciones.reunion_comite_id`. Se pueden
  programar a futuro: la próxima muestra el orden del día armado desde Pendientes (`PendientesService`)
  y sólo las de hoy o pasadas se eligen al aprobar. El rol se llamó `GestionRiesgos/Comite` hasta
  2026-12-02.
- **Superadmin**: el `Gate::before` de plataforma no aplica a modelos de Gestión de Riesgos; decide la
  policy (para no saltear el ciclo de estados) y el superadmin cuenta como `GestionRiesgos/Admin`.

## Instalación

```
php artisan gestionriesgos:instalar [--admin=<id>] [--sin-carga] [--force]
```

Pasos (cada uno se confirma; idempotente): migraciones · alta en `modulos` · permisos y roles ·
organigrama (`OrganigramaSeeder`) · catálogos · roles de las personas de la carga
(`RolesInicialesSeeder`) · `--admin` · carga inicial del Excel (`CargaInicialSeeder`).

- **Organigrama** (toca la base `usuarios`, la leen otros módulos): tipos de área por regla de nombre
  más excepciones explícitas, sin pisar tipos ya cargados; la coordinación de Auditoría Interna (id 3) con su
  nombre real, responsable Mercapidez y sus dos unidades (Auditoría Interna; Integridad,
  Transparencia y Gestión de Riesgos) con la gente movida; `responsable_id` donde el responsable es
  miembro; tope de Gestión de Riesgos en `gerencias`.
- **Carga inicial**: resuelve código de área y apellido del Excel a ids reales con
  `MapeoCargaInicial` (ids de producción; la base de dev es copia). Antes de cargar verifica que
  cada id sea la persona esperada. Si ya hay riesgos no recarga, salvo `--force` (vacía las tablas
  del dominio con TRUNCATE y borra sus adjuntos).
- Requiere la base creada y `DB_*_GESTIONRIESGOS` en el `.env`; después, `php artisan storage:link`.

## Pendiente

- Perfil "semi-superusuario" de Munafó y Cufré (hoy comité) y el reemplazo de Mercapidez por
  Munafó en las aprobaciones.
- Responsable primario derivado del organigrama (`responsable_id`) en lugar de rol.
- El título de pestaña de cada pantalla (`@section('title')`) no lo muestra el layout de plataforma.
- La entrada «Interno» del menú usa `Riesgos/Editar` (también la ve el comité).
- Lo abierto del dominio sigue en [`gestionriesgos/ROADMAP.md`](gestionriesgos/ROADMAP.md).
