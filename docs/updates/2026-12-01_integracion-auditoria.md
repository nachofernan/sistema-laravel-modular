# 2026-12-01 — Integración del módulo Auditoría

El proyecto standalone `auditoria` (Laravel + Breeze, base única, ~724 tests) se integra como
módulo 14. Referencia estable: `docs/modulos/14-AUDITORIA.md`; decisión: `docs/DECISIONES.md`
(2026-12-01).

## Qué se trajo y cómo

| Etapa | Contenido |
|---|---|
| Infraestructura | conexión y disco `auditoria`, `.env.example`, `TestCase::$connectionsToTransact`, config del dominio |
| Esquema | 3 migraciones consolidadas en `database/migrations/Auditoria/` (catálogos, entidades, historial) más la tabla `gerencias`. Verificado columna por columna (182) contra el esquema que dejan las ~60 migraciones originales. Sin FKs a `users`/`areas` |
| Núcleo | `Auditoria\Area` extiende `Usuarios\Area`; trait `UsuarioAuditoria` en `User`; policies con permiso + jerarquía; `Gate::before` sin efecto en Auditoría; `veTodasLasAreas()` para el panorama del comité |
| Código | modelos (con `$connection`), controladores, Livewire, servicios, enums, exports y vistas copiados. `DB::transaction` → `DB::connection('auditoria')`; reglas `exists:` con conexión; el único `whereHas('user')` cross-base pasó a `whereIn` |
| UI | `layouts/auditoria` hereda `app-sidebar` (vistas con `@section('auditoria')`); navegación en `config/sidebar.php` |
| Tests | 66 archivos portados (`RefreshDatabase` → transacciones del `TestCase`; `Area::create(['tipo' => Gerencia])` → `Area::factory()->gerencia()`; estados de factory `colaborador`/`responsablePrimario`/`comite`/`auditor`/`adminAuditoria`; aserciones de base con conexión `auditoria`). Nuevos: `UsuarioAuditoriaTest`, `InstalarTest` |
| Carga inicial | seeders y CSV en `database/seeders/Auditoria/CargaInicial/`; `MapeoCargaInicial` con ids reales; `OrganigramaSeeder` y `RolesInicialesSeeder` |
| Instalador | `php artisan auditoria:instalar` |

## Cambios de semántica respecto del standalone

- Un usuario **sin área** ya no es superusuario: sin rol no ve nada; el alcance total es
  `Auditoria/Admin` (los tests que usaban "sin área" pasan a `adminAuditoria()`).
- **Editar exige el permiso** `Editar` (rol Colaborador). Antes cualquier usuario con área editaba
  en su subárbol y sólo el auditor quedaba afuera; ahora el auditor solo no edita y, con
  Colaborador, sí (test `el auditor solo no edita ni elimina y con colaborador edita su area`).
- El **comité** ya no está en la raíz del árbol: ve el panorama completo (panel, vencimientos,
  reportes) por regla explícita (`veTodasLasAreas()`), igual que antes por jerarquía. Crear sigue
  atado a su subárbol (D-052); el viejo «comité sin área crea en cualquier área» era el superusuario
  y hoy es `Auditoria/Admin`.
- Los tests del standalone suponen tablas vacías: `Tests\Concerns\BaseAuditoriaVacia` las vacía con
  DELETE dentro de la transacción de cada test de `tests/Feature/Auditoria` (se revierte).
- `CoherenciaSeedersTest` se eliminó: probaba los seeders de demo, que no se trajeron.
- `controles.nombre` y `tareas.nombre` pasan a `text` (validación `max:2000`): la carga trae 5
  controles y 1 tarea con nombres de hasta 1049 caracteres. El standalone corría en SQLite, que no
  controla el largo, y en MySQL la carga fallaba.

## Datos de la carga (revisados con el usuario)

- Áreas sin equivalente: Riesgos Estratégicos → Unidad de Integridad (sus riesgos quedan a cargo de
  Munafó en lugar de Zuliani); Comercio Exterior → Coordinación Administrativa; SMEC y COG →
  Gerencia de Comercialización.
- Organigrama: área 3 → «Auditoría Interna, Cumplimiento Normativo y Gestión de Riesgos»
  (Mercapidez) con Unidad de Auditoría Interna (Castiglioni, Bayón, Barbarulo) y Unidad de
  Integridad, Transparencia y Gestión de Riesgos (Munafó, Cufré).
- Roles: ver `RolesInicialesSeeder::ROLES`.

## Verificación

- Suite de Auditoría: 741 tests en verde. Suite completa de plataforma: sólo fallan los 3 de
  `ConcursoControllerTest` (`oferta_documentos`), que ya fallaban en `main`.
- `auditoria:instalar` sobre dev (backup previo de `usuarios_dev`): conteos idénticos a la carga del
  standalone (165 riesgos, 173 controles, 92 objetivos, 63 planes, 191 tareas y sus relaciones). Una
  segunda corrida no duplica nada y no recarga.
