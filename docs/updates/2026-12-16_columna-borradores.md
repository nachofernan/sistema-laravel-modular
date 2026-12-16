# 2026-12-16 — Borradores visibles en su columna, con tope en la gerencia (D-090)

## Qué cambió

Un borrador (o borrado) del área X lo ven los usuarios de X, de sus sub-áreas y de sus ancestros
hasta la gerencia inclusive. Antes lo veía quien estaba en X o por encima, hasta la raíz.

| Borrador creado en | Antes lo veían | Ahora lo ven |
|---|---|---|
| Gerencia | la gerencia y todo lo de arriba | toda la gerencia |
| Coordinación A | la coordinación, la gerencia y todo lo de arriba | la gerencia, la coordinación y sus áreas |
| Área A | el área, la coordinación, la gerencia y todo lo de arriba | el área, la coordinación y la gerencia (no el Área B) |

- Lo que está por encima de una gerencia ya no ve sus borradores (salvo el Admin).
- **Ver no es gestionar:** editar, proponer, validar y rechazar no cambian.
- Validado y aprobado siguen públicos. El solo-comité sigue sin ver borradores.
- Aplica a riesgos, controles, objetivos, planes y tareas.

## Dónde

- `Area::idsColumnaBorrador()`: subárbol podado en las gerencias de abajo, más los ancestros hasta
  la gerencia.
- `User::idsColumnaBorradorPropia()` y `User::puedeVerBorradorDeArea()` (`UsuarioGestionRiesgos`).
- `HasVisibilityScope::scopeVisiblePara()` y el `view()` de las cinco Policies de entidad.

## Docs

`MANUAL_USUARIO.md` §2: la tabla de visibilidad y el ejemplo. También se corrige la fila de
«Enviado a comité», que el sistema ya trataba como público. `modulo-gestionriesgos.md`: tabla de
roles y nota de la columna.

## Tests

`VisibilidadTest` (casos de columna, tope en la gerencia y «ver no es editar») y
`VisibilidadSinAreaTest` (sub-área del responsable).
