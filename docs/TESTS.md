# Tests

Cómo están armados los tests de la plataforma, contra qué corren y cuánto correr en cada momento.

## Contra qué corren: bases `*_testing`

Los tests **nunca** tocan las bases reales (`*_dev` ni producción). Cada conexión apunta a su base de
test, fijada en `phpunit.xml`:

| Conexión | Base de test |
|---|---|
| `mysql` (default) | `plataforma_testing` |
| `usuarios`, `tickets`, `inventario`, … `gestionriesgos` | `<modulo>_testing` |
| `proveedores_externos` | `portalproveedores_testing` (vacía: no tiene migraciones) |

Las credenciales siguen saliendo del `.env`. MySQL de XAMPP tiene que estar levantada.

**El candado.** `Tests\TestCase` verifica, antes de que la app bootee, que todas las conexiones
apunten a una base que termine en `_testing`. Si alguna no, aborta el test con una excepción. El
comando que arma las bases repite el mismo chequeo antes de tirar o crear nada. Lo cubren los tests
de `tests/Feature/InfraestructuraTestsTest.php`.

**Cómo se arman.** `tests/bootstrap.php` (el bootstrap de PHPUnit) compara una huella de
`database/migrations/**` y `database/seeders/Testing/**`. Si cambió, o es la primera vez, corre
`php artisan tests:preparar-bases --env=testing`, que:

1. hace `DROP` + `CREATE` de cada base `*_testing`. No usa `db:wipe`: en esta MariaDB el listado de
   tablas incluye las de todas las bases del servidor;
2. migra cada módulo en su conexión (`migrate --database=<conn> --path=database/migrations/<Modulo>`);
3. siembra la base mínima (`Database\Seeders\Testing\BaseTestingSeeder`): las filas de `modulos`
   (sin ellas no se cargan las rutas), los roles y permisos `GestionRiesgos/*`, y los estados de
   Concursos y Proveedores.

Tarda alrededor de un minuto y solo pasa cuando agregás o cambiás una migración. Para forzarlo, borrá
`storage/framework/testing/bases.hash`.

**Aislamiento entre tests.** `DatabaseTransactions` sobre las 14 conexiones: cada test empieza con la
base mínima y lo que crea se revierte al terminar. Las conexiones son persistentes en tests. Sin eso
son ~16.000 conexiones TCP por suite, y Windows se queda sin puertos (`SQLSTATE[HY000] [2002]
Solo se permite un uso de cada dirección de socket`).

**Datos.** Cada test crea lo que usa con factories (`database/factories/<Módulo>/`). Si un test
necesita un catálogo fijo que el código busca por id o por nombre, va a `BaseTestingSeeder`, no a un
dato que "ya estaba en dev".

## Estructura

- `tests/Feature/<Módulo>/`: un directorio por módulo.
- `tests/Feature/InfraestructuraTestsTest.php`: el candado y la base mínima.
- Gestión de Riesgos, con 698 tests, además está partida en **grupos** (atributo `#[Group]` en cada clase, o
  `uses()->group()` en los archivos Pest):

| Grupo | Qué cubre |
|---|---|
| `gestionriesgos-riesgos` | ficha, wizard, dimensiones, sedes, evaluación, eliminación de riesgos |
| `gestionriesgos-controles` | valor, eje, efectividad y testeo de controles |
| `gestionriesgos-planes` | planes de acción, mitigación, tareas, vencimiento del plan |
| `gestionriesgos-objetivos` | objetivos y PEIS |
| `gestionriesgos-acceso` | visibilidad, permisos, jerarquía de áreas, roles (auditor, doble rol) |
| `gestionriesgos-flujo` | actualizaciones, validación/aprobación, comité, rechazos, borrador interno |
| `gestionriesgos-revision-inicial` | revisión y firma de la carga inicial, detector de inconsistencias |
| `gestionriesgos-panel` | panel de riesgos (alcance, Tablero), reportes, Pendientes, Vencimientos |
| `gestionriesgos-listados` | listados de riesgos, controles, objetivos, planes y tareas: filtros y orden |
| `gestionriesgos-base` | conexión, instalador, áreas, módulo |

Un archivo nuevo de Gestión de Riesgos lleva el grupo que corresponda.

## Cuánto correr y cuándo

| Momento | Qué se corre | Comando |
|---|---|---|
| Mientras se programa | el archivo o grupo tocado | `php artisan test --filter=VisibilidadTest` · `php artisan test --group=gestionriesgos-planes` |
| Antes de commitear | la carpeta del módulo | `php artisan test tests/Feature/GestionRiesgos` |
| Antes de mergear a `main` o deployar, o si se tocó algo transversal | la suite completa (~3 min) | `php artisan test` |

Algo transversal es un modelo base, una conexión, la config, el `TestCase`, `routes/web.php` o
cualquier cosa del núcleo sagrado.

## Criterios

- Nombres en español descriptivo: `un_usuario_sin_permiso_no_puede_ver_concursos`.
- Un test que falla no se maquilla para que pase.
- Las matrices (rol × estado → visible/no visible) van en **un** test que arma el escenario una vez y
  recorre una tabla de casos, con el nombre del caso como mensaje de cada aserción. Ejemplo:
  `tests/Feature/GestionRiesgos/VisibilidadTest.php`. Un test por casilla rearma todo el escenario en cada
  casilla. Los casos que mutan estado (aprobar, rechazar) quedan como tests separados.
- `assertDatabaseHas/Missing` sobre una tabla de módulo lleva la conexión:
  `assertDatabaseHas('oferta_documentos', [...], 'concursos')`.
- Si un test falla por un campo faltante, revisar primero la factory y la migración.

**Última actualización:** Diciembre 2026
