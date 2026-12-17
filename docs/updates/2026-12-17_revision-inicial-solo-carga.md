# 2026-12-17 — La revisión inicial es sólo para la carga inicial (D-102)

## Qué cambió

- Un riesgo, control, objetivo o plan creado en el sistema ya no muestra el aviso de revisión
  inicial, no aparece en la pantalla **Revisión inicial** y no cuenta en el avance de su gerencia.
- Entran sólo los elementos que vinieron de la carga inicial (Excel/Redmine). Los objetivos PEIS
  quedan afuera.
- Con la revisión apagada (`GESTIONRIESGOS_REVISION_INICIAL=false`), un rechazo del comité ya no
  anula la firma de la revisión.

## Dónde

- **Columna nueva** `carga_inicial` (boolean, default false) en `riesgos`, `controles`, `objetivos`
  y `planes_accion`.
  - Tiene `$casts` en los modelos y **no** está en `$fillable`.
  - La pone en true `CargaInicialSeeder`, en los seeders de riesgo, control, objetivo y plan. PEIS
    y tareas no la llevan.
- **Filtro:**
  - `RevisionInicial\Index::consultaPara()`
  - `RevisionInicial\PendientesFicha::cargar()`
  - `RevisionInicialPolicy::habilitada()`
- `RevisionInicial::reabrirTrasRechazo()` no hace nada con la revisión apagada.
- **Factories:** estado `cargaInicial()` en riesgo, control y plan.

## Tests

En `RevisionInicialTest`, `RevisionInicialFichaTest`, `RevisionInicialPantallaTest` y
`RevisionInicialEliminacionTest`, los elementos pasan a crearse como de la carga. Así siguen
probando lo mismo que antes.

Casos nuevos:
- lo creado en el sistema no muestra la card y no se puede firmar;
- la pantalla no lo lista ni lo cuenta;
- la policy lo niega;
- `carga_inicial` no se asigna en masa;
- con la revisión apagada, un rechazo no anula la firma.

## Deploy

1. Correr la migración nueva:

   ```
   php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos
   ```

2. En dev, reinstalar la carga para que quede marcada:

   ```
   php artisan gestionriesgos:instalar --force
   ```

   Sin esto, lo ya cargado queda en false y no aparece en la revisión.

No hay producción todavía, así que no hace falta backfill.
