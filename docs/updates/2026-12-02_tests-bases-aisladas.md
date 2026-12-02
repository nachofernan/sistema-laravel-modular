# 2026-12-02 — Tests sobre bases `*_testing` y suite dosificable

## Problema

- Los tests corrían contra las bases `*_dev`. `BaseAuditoriaVacia` borraba ~2.400 filas reales de
  `auditoria_dev` en cada uno de los 698 tests de Auditoría (se revertía, pero costaba ~70 ms cada
  vez). `ConcursoControllerTest` usaba `RefreshDatabase`, que hacía `migrate:fresh` sobre `plataforma_dev`.
- La suite tardaba más de 7 minutos (~1 s por test en Auditoría) y no había forma de correr solo una
  parte de Auditoría.

## Qué cambió

**Bases de test y candado**
- `phpunit.xml`: las 14 conexiones apuntan a `<modulo>_testing` (`force="true"`).
- `Tests\TestCase::createApplication()`: antes del boot, `exigirBasesDeTest()` aborta si alguna
  conexión no apunta a una base `*_testing`. Además fuerza conexiones PDO persistentes.
- `app/Console/Commands/TestsPrepararBases.php` (`tests:preparar-bases`): DROP + CREATE de cada base
  `*_testing`, migraciones por módulo, `BaseTestingSeeder`, y guarda la huella en
  `storage/framework/testing/bases.hash`.
- `tests/bootstrap.php`: si la huella de `database/migrations/**` y `database/seeders/Testing/**`
  cambió, crea las bases que falten y corre el comando.
- `database/seeders/Testing/BaseTestingSeeder.php`: filas de `modulos`, roles y permisos
  `Auditoria/*` (de `AuditoriaInstalar::roles()`), y estados de Concursos y Proveedores.
- Se eliminan `tests/Concerns/BaseAuditoriaVacia.php` y los `use RefreshDatabase` (31 archivos, uno activo).
- `tests/Feature/InfraestructuraTestsTest.php`: el candado, el rechazo del comando, las rutas cargadas
  y los roles sembrados.

**Bugs que aparecieron al migrar desde cero**
- `Documentos/2026_07_03_120000_add_categoria_id_to_documentos_table`: agregaba una columna que ya
  crea `2023_11_07_112607_create_categorias_table`, así que una base nueva no migraba. Ahora no hace
  nada si la columna existe.
- `Concursos\EstadosSeeder` tenía 3 estados viejos (Iniciado / En Curso / Finalizado). Pasa a los 5
  reales (Precarga, Activado, En Análisis, Terminado, Anulado), con ids fijos e idempotente.
  `Proveedores\EstadoSeeder` también queda idempotente.
- `Modulo::getEstados()` consultaba `usuarios.modulos` con el nombre de base hardcodeado; ahora usa
  la tabla de la conexión.
- `ConcursoControllerTest`: `assertDatabaseMissing/Has('oferta_documentos', …)` sin conexión miraba
  la base default; ahora pasa `'concursos'`.

**Tests**
- `Auditoria/InstalarTest`: queda lo genérico (alta del módulo, permisos y roles, idempotencia,
  `--admin`, freno de la carga inicial). Salen el organigrama, los roles iniciales y el mapeo de los
  CSV, que dependen de ids de producción.
- Auditoría en 9 grupos (`#[Group('auditoria-…')]`), ver `docs/TESTS.md`.
- `Auditoria/VisibilidadTest`: de 38 tests (uno por casilla de la matriz) a 9 con tablas de casos.
  Mantiene las mismas 47 aserciones y pasa de ~38 s a ~3 s.

## Resultado

- Suite completa: 1130 tests y 3808 aserciones en verde, en **173 s** (antes más de 7 min). Antes de consolidar Visibilidad eran 1159 tests con las mismas aserciones. Grupo `auditoria-acceso`: 161
  tests en 37 s.
- Las bases `*_dev` quedan idénticas antes y después de la suite (128 tablas, 418.015 filas, 0 diferencias).

## Cómo se usa

Ver `docs/TESTS.md`. En corto: `--filter` o `--group` mientras se programa, la carpeta del módulo
antes de commitear y `php artisan test` antes de mergear o deployar.
