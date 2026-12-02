# 14 — Auditoría (gestión de riesgos)

Módulo de gestión de riesgos: riesgos, controles que los mitigan, objetivos (incluido el PEIS),
planes de acción y tareas, con ciclo de estados `borrador → validado → aprobado` (o `borrado`),
historial polimórfico de actualizaciones y autorización por jerarquía de áreas. Se construyó como
proyecto aparte y se integró a plataforma en diciembre de 2026.

El **qué** detallado del dominio (modelos, cálculo del residual, wizard, componentes Livewire) sigue
en [`auditoria/modulo-auditoria.md`](auditoria/modulo-auditoria.md), y sus decisiones de negocio
(D-001 a D-060) en [`auditoria/DECISIONES.md`](auditoria/DECISIONES.md). Este archivo documenta cómo
vive el módulo **dentro de plataforma**: lo que cambió al integrarlo.

## Dónde vive cada cosa

| Capa | Ubicación |
|---|---|
| Base | conexión `auditoria` (`DB_DATABASE_AUDITORIA`), migraciones en `database/migrations/Auditoria/` |
| Modelos | `app/Models/Auditoria/` (todos con `$connection = 'auditoria'`, salvo `Area`) |
| Usuario | trait `app/Models/Concerns/UsuarioAuditoria.php` en el `User` de plataforma |
| Policies | `app/Policies/Auditoria/`, registradas en `AuthServiceProvider` |
| Controladores / Livewire | `app/Http/Controllers/Auditoria/`, `app/Livewire/Auditoria/` |
| Servicios / enums / exports | `app/Services/Auditoria/`, `app/Enums/Auditoria/`, `app/Exports/Auditoria/` |
| Vistas | `resources/views/auditoria/`, `livewire/auditoria/`, `components/auditoria/`; layout `layouts/auditoria.blade.php` (hereda `app-sidebar`, las vistas llenan la sección `auditoria`) |
| Rutas | `routes/auditoria.php` (prefijo `auditoria`, nombres `auditoria.*`, middleware `role:Auditoria/Acceso`) |
| Menú | entrada `auditoria` en `config/sidebar.php` |
| Adjuntos | MediaLibrary, tabla `media` central, disco `auditoria` |
| Config del dominio | `config/auditoria.php`, `riesgo_preguntas.php`, `control_preguntas.php`, `plan_preguntas.php`, `riesgo_ambiental.php` |
| Seeders | `database/seeders/Auditoria/` (catálogos, organigrama, roles iniciales) y `CargaInicial/` con los CSV en `datos/` |
| Tests | `tests/Feature/Auditoria/` |

## Áreas y usuarios

- **El área es la del organigrama** (`usuarios.areas`). `App\Models\Auditoria\Area` extiende
  `App\Models\Usuarios\Area` y le suma los recorridos del árbol (`obtenerIdsSubarbol`,
  `idsAreasDeResponsables`, `gerencia()`…). El padre es `area_id`.
- **El tope ("gerencia") es una marca del módulo**: tabla `gerencias` de la base `auditoria`. No es el
  tipo de área del organigrama: Prensa es una Coordinación y valida sus propios riesgos.
- **No hay FKs cross-base**: `user_id`, `area_id`, `*_por_id`, `gerencia_id` son índices; las
  relaciones se resuelven en Eloquent. Nada de `whereHas('user')` desde un modelo de auditoría
  (subconsulta en otra base): se resuelve con `whereIn` de ids (ver `HasVisibilityScope`).
- `User::area()` sigue siendo el área core; para los métodos de auditoría está `areaAuditoria()`.

## Roles y permisos

Patrón de plataforma: `Auditoria/Acceso` es solo lectura y los demás roles suman acciones.

| Rol | Ex rol del standalone | Permisos |
|---|---|---|
| `Auditoria/Acceso` | — | `Auditoria/<Recurso>/Ver` |
| `Auditoria/Colaborador` | empleado | `*/Editar`, `RevisionInicial/Revisar` |
| `Auditoria/ResponsablePrimario` | gerente | `*/Editar`, `*/Validar`, `RevisionInicial/Firmar` |
| `Auditoria/CoordinacionComite` | comite | `*/Editar`, `*/Aprobar`, `Comites/Gestionar` |
| `Auditoria/Auditor` | auditor | `Controles/Testear`, `Propuestas/Auditar` |
| `Auditoria/Admin` | usuario sin área | todos |

Recursos: `Riesgos`, `Controles`, `Objetivos`, `Planes`, `Tareas`. Los paquetes están en
`AuditoriaInstalar::roles()` y se pueden retocar desde Usuarios › Módulos; reinstalar los realinea.

Cada método de policy es **permiso (qué acción) + jerarquía de área y estado (dónde y cuándo)**. El
permiso no agranda el alcance por área y la jerarquía no habilita una acción sin permiso. La
calidad en que actúa alguien con dos roles (D-052) sigue saliendo de los roles (`esComite()`,
`tieneRolResponsablePrimario()`, `esSoloComite()`).

- **Sin área ya no es superusuario** (la mitad de los usuarios de plataforma no tiene área): el
  alcance total es `Auditoria/Admin` o el superadmin (`esAdminAuditoria()`).
- **Comité**: opera (edita, aprueba) en cualquier área y ve el panorama completo (panel, vencimientos,
  reportes: `veTodasLasAreas()`), como en el standalone donde estaba en la raíz del
  árbol. No ve borradores ajenos y crea sólo en su subárbol (D-052).
- **Reuniones de comité** (D-061): ABM y ficha (`auditoria.reuniones-comite.*`) sólo con
  `Auditoria/Comites/Gestionar` (coordinación del comité y admin). Las aprobaciones se asocian a
  una reunión por `actualizaciones.reunion_comite_id`. El rol se llamó `Auditoria/Comite` hasta
  2026-12-02; `auditoria:instalar` renombra el viejo (`AuditoriaInstalar::ROLES_RENOMBRADOS`).
- **Superadmin**: el `Gate::before` de plataforma no aplica a modelos de Auditoría; decide la
  policy (para no saltear el ciclo de estados) y el superadmin cuenta como `Auditoria/Admin`.

## Instalación

```
php artisan auditoria:instalar [--admin=<id>] [--sin-carga] [--force]
```

Pasos (cada uno se confirma; idempotente): migraciones · alta en `modulos` · permisos y roles ·
organigrama (`OrganigramaSeeder`) · catálogos · roles de las personas de la carga
(`RolesInicialesSeeder`) · `--admin` · carga inicial del Excel (`CargaInicialSeeder`).

- **Organigrama** (toca la base `usuarios`, la leen otros módulos): tipos de área por regla de nombre
  más excepciones explícitas, sin pisar tipos ya cargados; la coordinación de Auditoría (id 3) con su
  nombre real, responsable Mercapidez y sus dos unidades (Auditoría Interna; Integridad,
  Transparencia y Gestión de Riesgos) con la gente movida; `responsable_id` donde el responsable es
  miembro; tope de Auditoría en `gerencias`.
- **Carga inicial**: resuelve código de área y apellido del Excel a ids reales con
  `MapeoCargaInicial` (ids de producción; la base de dev es copia). Antes de cargar verifica que
  cada id sea la persona esperada. Si ya hay riesgos no recarga, salvo `--force` (vacía las tablas
  del dominio con TRUNCATE y borra sus adjuntos).
- Requiere la base creada y `DB_*_AUDITORIA` en el `.env`; después, `php artisan storage:link`.

## Pendiente

- Perfil "semi-superusuario" de Munafó y Cufré (hoy comité) y el reemplazo de Mercapidez por
  Munafó en las aprobaciones.
- Responsable primario derivado del organigrama (`responsable_id`) en lugar de rol.
- El título de pestaña de cada pantalla (`@section('title')`) no lo muestra el layout de plataforma.
- La entrada «Interno» del menú usa `Riesgos/Editar` (también la ve el comité).
- Lo abierto del dominio sigue en [`auditoria/ROADMAP.md`](auditoria/ROADMAP.md).
