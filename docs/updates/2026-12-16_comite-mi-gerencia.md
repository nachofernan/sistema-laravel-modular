# 2026-12-16 — Reuniones de comité: lo que mandó mi gerencia (D-096)

## Qué cambió

En **Gestión de Riesgos › Reuniones de comité**:

- **Bloque nuevo, «Lo que \<gerencia\> mandó al comité».** Está entre la próxima reunión y el
  historial, y muestra lo enviado a comité por la gerencia del usuario (y sus áreas) que todavía
  espera decisión. Aparece aunque no haya una reunión programada. Arranca plegado, con la cantidad
  en el encabezado, y se despliega con un clic.
- **Historial:** chip «N de \<gerencia\>» en cada reunión con resoluciones de la gerencia.
- **Ficha de la reunión:** las filas de la gerencia llevan su nombre, la cabecera cuenta cuántas son
  por naturaleza y hay un toggle «Solo \<gerencia\>». Aplica a lo resuelto, rechazos incluidos, y al
  orden del día.
- **"De la gerencia" se mide por el área del elemento.** Una propuesta de cambio cuenta para el área
  que la mandó, que en un cambio a otra gerencia es la de destino (D-068).
- **Admin, comité e Integridad** eligen la gerencia en un selector. Arranca en "Todas" y se recuerda
  con la misma sesión que los listados (D-095).

## Dónde

- `ReunionComiteController`: `gerenciaVigente()`, `esDeGerencia()` y `conBorrados()`. `index` arma
  `enviado` y `conteosGerencia`; `show` marca `de_mi_gerencia`.
- `PendientesService`: `area_envio_id` en las propuestas y `deGerencia()`.
- `Gerencia::SESION_LISTADOS` reemplaza la constante privada de `FiltraListado`.
- Vistas `reunion-comite/index`, `show` y `partials/fila`.

## Tests

`ReunionComiteTest`: cinco tests nuevos (ver D-096).

## Docs

`DECISIONES.md` (D-096), `MANUAL_USUARIO.md` («Reuniones de comité») y `modulo-gestionriesgos.md`
(`ReunionComiteController`).

---

# Contadores en el menú lateral (D-097)

## Qué cambió

- **Pendientes:** pastilla violeta con lo mismo que lista la pantalla.
- **Vencimientos:** pastilla roja con las tareas vencidas o, si no hay, amarilla con las que vencen en
  30 días.
- **Menú plegado:** «Gestión de Riesgos» lleva un punto del color más urgente.

## Dónde

- **Mecanismo transversal:** la clave `contador` en `config/sidebar.php`, con
  `SidebarService::getContador()`, `getContadorBadge()` y `getContadorModulo()`. Lo pinta
  `layouts/partials/sidebar-navigation-new`.
- **Gestión de Riesgos:**
  - `ContadoresMenu` (`pendientes()`, `vencimientos()`);
  - `PendientesService::contar()`;
  - `Tarea::scopeVencimientosDe()` y `Tarea::DIAS_POR_VENCER`, que reemplazan la consulta y la
    constante de `VencimientoController`.

## Tests

`SidebarContadorTest` (transversal) y `ContadoresMenuTest`.
