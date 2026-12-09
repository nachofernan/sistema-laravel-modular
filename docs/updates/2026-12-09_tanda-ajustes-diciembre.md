# 2026-12-09 — Gestión de Riesgos: tanda de 11 ajustes

Una lista de ajustes tras usar el módulo, hecha en tandas con su commit cada una. Las decisiones
están en `docs/modulos/gestionriesgos/DECISIONES.md` (D-080 a D-085).

## Tanda A — UX de fichas (puntos 3, 4, 6 y 5)
- **Lateral sin scroll propio.** Se quitó el `sticky` del `<aside>` de las cinco fichas.
- **Modal de Actividad.** Ahora se superpone al menú: va con `@teleport('body')`. Antes, el `sticky`
  creaba su propio contexto de apilamiento y el modal quedaba debajo del menú.
- **Aviso al borrar tareas.** Antes de guardar el plan, avisa qué tareas quedan borradas por quedar
  sin plan (`GestionTareas::quedanBorradas()`).
- **Recálculo legible.** Muestra las preguntas que cambiaron, con su respuesta anterior y la nueva,
  en lugar de la tira de números. Lo arman `cambios()` en `EvaluacionRiesgo`, `EvaluacionControl` y
  `EvaluacionPlan`, `Actualizacion::cambiosEvaluacion()` y el partial `detalle-evaluacion`.

## Tanda B — Reglas de valor y cobertura (puntos 9 y 7)
- **D-080:** el residual no baja de 1 (`Riesgo::pisoResidual()`).
- **D-081:** la ficha del riesgo avisa cuando un riesgo crítico o moderado no está cubierto en plazo.
  Se mide sobre el residual, con un plazo de 6 o 12 meses hasta la última tarea pendiente. También
  avisa si el plan no tiene fecha y si el plan terminó pero el riesgo sigue alto.

## Tanda C — Riesgos desde el control (punto 8)
- **D-082:** se asocian y quitan riesgos desde la ficha del control. La lógica compartida está en el
  trait `CambiaControlesDelRiesgo`.

## Tanda D — Comité (puntos 2, 1 y 11)
- **D-083: rechazo y cancelación de envío.**
  - El rechazo del comité sobre algo validado pide reunión y destino: vuelve a borrador o se borra.
  - Quien envía a comité puede cancelar el envío (ruta `{tipo}/{x}/cancelar-envio`, policy
    `cancelarEnvio`).
  - Aplica igual a entidades y a propuestas.
- **D-084: reunión realizada.**
  - Nueva columna `reuniones_comite.realizada_en`. Marcar realizada o deshacerlo requiere
    `Comites/Gestionar`.
  - La reunión en curso muestra su orden del día con los botones de Pendientes y la reunión
    preseleccionada. Los botones salen del partial compartido `pendiente/partials/acciones-fila`.
  - La ficha de la reunión suma un grupo **Rechazos**.
- **D-085:** el orden del día se descarga en Word (`ordenDelDiaWord`, ruta `.../orden-del-dia.docx`).

## Deploy
- `composer install`: suma `phpoffice/phpword` y `phpoffice/math`.
- `php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos`, para
  `realizada_en`.

## Tests
- Nuevos:
  - `RechazoComiteDestinoTest`
  - `ReunionRealizadaTest`
  - `RiesgosControlTest`
  - `CoberturaRiesgoTest`
  - casos nuevos en los tests de evaluación y de tareas sin plan.
- Actualizados para las reglas nuevas: `RechazoComiteTest`, y el residual 0 → 1 en tres tests.
- Carpeta del módulo: 821 passed.

## Pendiente
- Tanda E, el panel de Resumen interactivo (punto 10), queda para una charla propia. Ver el
  roadmap del módulo.
