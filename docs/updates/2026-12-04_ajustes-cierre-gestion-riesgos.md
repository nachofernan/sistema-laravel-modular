# 2026-12-04 — Gestión de Riesgos: tanda de ajustes de cierre (D-074 a D-079)

Siete ajustes pedidos de una vez al cerrar la etapa de construcción del módulo. Cada uno tiene su
decisión en `docs/modulos/gestionriesgos/DECISIONES.md` y su commit.

## Cambios
- **"Enviar a comité" en lugar de "Validar"** (D-074). Sólo cambia lo que se ve:
  - El estado `validado` se lee "Enviado a comité" (`Estado::etiquetaDe()` / `$estado->etiqueta`).
  - Los botones, Pendientes y los mensajes dicen "Enviar a comité".
  - Identificadores, rutas, permisos y la base no cambian.
- **Revisión inicial sin "firma"** (D-074). "Marcar revisión completa" / "Enviar a comité y marcar
  revisión completa". Las columnas `firmado_*` y el permiso `RevisionInicial/Firmar` quedan.
- **Rol "Unidad de Integridad"** (D-075). El rol `GestionRiesgos/OficialDeCumplimiento` pasa a
  `GestionRiesgos/UnidadDeIntegridad`, en el código y en la base. `gestionriesgos:instalar` renombra el
  rol existente sin perder a quienes lo tienen (`ROLES_RENOMBRADOS`).
- **Mínimo 1-1** (D-076). Cada eje del método clásico es `max(1, suma)`. El residual sí puede llegar a
  0. Una migración lleva a 1 los ejes que estaban en 0 y cambia el default a 1. Sale la advertencia
  `valor_en_cero` del detector.
- **Responsable del riesgo = gerente de su gerencia** (D-077):
  - Se deriva: `Riesgo::responsable()`, con `Area::gerente()`, que antes era `CambioArea::gerenteDe()`.
  - `user_id` sigue siendo quien lo registró.
  - Se ve en la ficha, el listado (con filtro por gerente), Pendientes y la revisión inicial.
  - `RevisionInicialPolicy` lo usa: en un riesgo, sólo su gerente marca la revisión completa.
- **Tareas dentro del plan** (D-078):
  - Sin menú ni listado ni alta suelta de Tareas.
  - Una tarea sin plan vigente queda borrada: `Tarea::borrarHuerfanas()`, que llaman el borrado del
    plan, quitar la tarea y aplicar una propuesta.
  - Una migración borra las huérfanas existentes.
- **Planes con tareas vencidas** (D-079): marca roja "Tareas vencidas" y filtro "Con tareas vencidas" en
  el listado de planes.

## Tests
- Nuevos:
  - `RiesgoResponsableTest`
  - `TareaSinPlanTest`
  - `un_riesgo_con_todas_las_respuestas_en_cero_nace_con_uno_y_uno`
  - `el_recalculo_tampoco_baja_de_uno_por_eje`
  - `el_listado_de_riesgos_filtra_por_el_gerente_responsable`
  - `en_un_riesgo_solo_su_gerente_completa_la_revision_y_nadie_la_marca_revisada`
  - `el_listado_de_planes_filtra_y_marca_los_que_tienen_tareas_vencidas`
  - el renombre del rol en `InstalarTest`
- Se ajustaron los tests que comparaban textos ("Validar", "Firmar") y los del listado y alta suelta
  de tareas.
- Suite completa en las etapas que tocan permisos (rol y responsable): 1219 passed.

## Deploy
1. `php artisan migrate --database=gestionriesgos --path=database/migrations/GestionRiesgos`:
   - `2026_12_04_100000_riesgos_impacto_probabilidad_minimo_uno`
   - `2026_12_04_110000_tareas_sin_plan_quedan_borradas`
2. `php artisan gestionriesgos:instalar`. Renombra el rol; en los pasos que no hacen falta (migraciones,
   organigrama, carga inicial) contestar que no.
3. `npm run build`: hay clases Tailwind nuevas en las vistas.

## Pendiente
- Si se rechaza la propuesta que sumaba a un plan una tarea recién creada, la tarea queda sin plan y
  no se borra sola (D-078).
- La ficha de una tarea lista todos sus planes, aun los que el usuario no puede ver. Es anterior a este
  cambio.
