# 2026-12-04 — Gestión de Riesgos: todo lo que crea o propone el responsable primario nace en borrador

Decisión en `docs/modulos/gestionriesgos/DECISIONES.md` (D-072).

## Cambios
- `Actualizacion::estadoInicialParaCambio()`:
  - Se saca la rama del responsable primario. Sólo el comité se saltea el borrador: aprobado sobre lo
    aprobado, validado en cualquier otro caso.
  - Quien tiene doble rol actúa como responsable primario en su subárbol, salvo que elija "Establecer
    como comité".
  - Se quita `$areaDestino` (D-068), que quedó sin uso. Se van con él el override en
    `CambioArea::estadoParaActualizacion()` y el cálculo en `registrarCambioCampos()`.
- `GestionTareas::guardarNuevaTarea()`: la tarea creada desde un plan nace siempre en borrador (D-030).
- Textos de los modales de rol y de eliminación: "Enviar como propuesta" queda en borrador.

## Tests
- Nuevos:
  - `un_responsable_primario_propone_sobre_lo_validado_y_queda_en_borrador_hasta_que_lo_valida`
  - `el_comite_puro_sobre_lo_validado_sigue_aplicando_en_el_acto`
- Se ajustaron 26 tests que asumían que el responsable primario aplicaba en el acto o dejaba la
  propuesta validada. Ahora validan su propuesta antes de seguir, o cambian de actor al comité cuando lo
  que prueban es la aplicación en el acto.
- Corrida: `tests/Feature/GestionRiesgos`, 781 passed.

## Deploy
- Sin migraciones ni permisos nuevos.

---

# Segunda etapa — Card «Por validar» (D-073)

## Cambios
- Componente nuevo `app/Livewire/GestionRiesgos/PorValidar.php`, con su vista
  `livewire/gestionriesgos/por-validar.blade.php`. Se montó en las cinco fichas (`*/show.blade.php`),
  arriba de Actividad.
- `ValidacionMasivaService` suma dos métodos públicos:
  - `motivoParaNoValidar()`: devuelve el motivo por el que un elemento no se puede validar.
  - `validarUno()`: valida un elemento suelto, con la misma regla que los opcionales de la cascada.

## Tests
- `PorValidarTest`: 9 casos. Cubre la card oculta, el ejemplo del riesgo aprobado, validar todo,
  validar de a una, el elemento trabado, el colaborador, lo interno, el riesgo en borrador y el plan.

## Deploy
- Sin migraciones ni permisos nuevos. Requiere `npm run build` por las clases de Tailwind nuevas.
