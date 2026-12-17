# Manual de Usuario — Módulo de Gestión de Riesgos

Este manual explica, paso a paso, cómo usar el módulo de Gestión de Riesgos. Está pensado
para cualquier persona que use el sistema en su trabajo diario, sin necesidad de conocimientos
técnicos. No incluye capturas de pantalla: describe en palabras cada pantalla, cada botón y
cada opción, en el orden en que normalmente los vas a encontrar.

*Última revisión: 2026-12-16.*

## Índice

1. [Ingresar al sistema y navegar](#1-ingresar-al-sistema-y-navegar)
2. [Roles y quién ve qué](#2-roles-y-quién-ve-qué)
3. [El ciclo de vida de todo elemento](#3-el-ciclo-de-vida-de-todo-elemento)
4. [Cómo se calcula el valor de un riesgo](#4-cómo-se-calcula-el-valor-de-un-riesgo)
5. [Panel de Riesgos y reportes](#5-panel-de-riesgos-y-reportes)
6. [Riesgos](#6-riesgos)
7. [Controles](#7-controles)
8. [Objetivos y PEIS](#8-objetivos-y-peis)
9. [Planes de Acción](#9-planes-de-acción)
10. [Tareas](#10-tareas)
11. [Notas, documentos, actividad y propuestas de cambio](#11-notas-documentos-actividad-y-propuestas-de-cambio)
12. [Borrador interno y pantalla Interno](#12-borrador-interno-y-pantalla-interno)
13. [Pendientes](#13-pendientes)
14. [Reuniones de comité](#14-reuniones-de-comité)
15. [Vencimientos](#15-vencimientos)
16. [Revisión inicial](#16-revisión-inicial)
17. [Glosario rápido](#17-glosario-rápido)

---

## 1. Ingresar al sistema y navegar

Entrás a la plataforma con tu usuario de siempre. El módulo está en el menú lateral, bajo
**Gestión de Riesgos**. Al desplegarlo aparecen estos accesos (cada uno solo si tenés permiso):

- **Panel** — el resumen, el tablero y los reportes (ver sección 5).
- **Objetivos**, **Riesgos**, **Controles**, **Planes de Acción** — el listado de cada una de esas
  entidades. Las tareas no tienen listado propio: viven dentro de su plan (ver sección 10).
- **Vencimientos** — las tareas con fecha comprometida (ver sección 15).
- **Interno** — la gestión interna de tu área (ver sección 12). No aparece para el comité.
- **Pendientes** — visible solo si sos gerente o formás parte del comité (ver sección 13).
- **Reuniones de comité** — lo que se va a tratar y lo que se resolvió (ver sección 14).
- **Revisión inicial** — mientras dure la revisión de los datos migrados (ver sección 16).

### Contadores del menú

Algunos accesos muestran una pastilla con un número:

- **Pendientes** (violeta): lo mismo que lista la pantalla. Si sos gerente, lo que tenés para
  enviar a comité; si sos del comité, lo que tenés para aprobar; con los dos roles, la suma.
- **Vencimientos**: en **rojo**, la cantidad de tareas vencidas. Si no hay vencidas, en
  **amarillo**, las que vencen en los próximos 30 días.

Con el menú plegado, el título **Gestión de Riesgos** lleva un punto rojo, amarillo o violeta según
lo más urgente.

### Los listados recuerdan tu gerencia

Los listados de Objetivos, Riesgos, Controles y Planes arrancan filtrados por **tu gerencia** (el
comité, los administradores y la Unidad de integridad arrancan en "Todas"). Si elegís otra gerencia
o "Todas", se mantiene al pasar de un listado a otro mientras dure la sesión. Si alguien te comparte
un link con un filtro, manda el del link. En Objetivos, los PEIS se ven siempre, con cualquier
gerencia elegida.

No hay una pantalla de "mi perfil" editable dentro del módulo: tus datos (nombre, área, rol)
los administra otra parte del sistema.

---

## 2. Roles y quién ve qué

Antes de entrar en el detalle de cada pantalla conviene entender esto, porque determina qué vas
a ver en cada listado y qué botones te van a aparecer.

### La organización es un árbol de áreas

Cada área depende de un área padre, hasta llegar a la raíz. Por ejemplo:

```
Dirección (raíz)
├── Gerencia Administración
│   ├── Sector Contabilidad
│   └── Sector Recursos Humanos
└── Gerencia Producción
    ├── Planta A
    └── Planta B
```

Cada elemento (riesgo, control, objetivo, plan o tarea) pertenece a **una sola área**. No hay
elementos compartidos entre gerencias.

### Los roles

- **Comité**: no pertenece a ningún área puntual. Opera sobre lo público de toda la
  organización. Es quien da la aprobación final y quien dictamina sobre lo que le llega.
- **Gerente de área**: gestiona su área y todas las sub-áreas que cuelgan de ella. No ve ni
  gestiona la cascada de otro gerente. Envía a comité los borradores de su cascada.
- **Usuario de un área** (sin rol de gerente): gestiona lo que crea en su propio sector; su
  gerente ve y envía a comité lo suyo.
- **Auditor**: tiene su propia área (por ejemplo, Auditoría Interna) pero su función es
  transversal. Ve lo enviado a comité y lo aprobado de **cualquier** área de la organización, pero no
  ve los borradores de áreas que no son la suya. Sobre lo que ve puede:
  - **proponer cambios** en la ficha y en las relaciones, y recalcular impacto y probabilidad.
    Su propuesta siempre nace en borrador y la envía a comité el gerente responsable del elemento;
  - **testear la evidencia de cumplimiento** de un control en cada riesgo que mitiga (ver 7.5);
  - **reevaluar el cuestionario** de un control aprobado (ver 7.4).

  Los testeos y las reevaluaciones se aplican en el acto, sin pasar por el gerente ni por el
  comité. El auditor no puede enviar a comité, aprobar, rechazar ni eliminar nada, ni crear elementos
  nuevos. Puede dejar notas y documentos en cualquier elemento que ve y cancelar sus propias
  propuestas mientras siguen en borrador.
- **Unidad de integridad**: el asesor de integridad. Asesora, no aprueba. Ve como un usuario de su
  área y, además, el panel, los reportes y los vencimientos de toda la organización. Ver más abajo.

### Qué ve cada uno, según el estado

La visibilidad de un elemento depende de su **estado** (ver sección 3) combinado con tu
posición en el árbol de áreas:

| Estado | Quién lo ve |
|---|---|
| **Borrador** | Su **columna**: el área del elemento, todas las áreas que cuelgan de ella y las que están por encima hasta la gerencia. Las áreas hermanas no lo ven, lo que está por encima de la gerencia tampoco, y el comité tampoco. |
| **Enviado a comité** | Toda la organización: lo enviado a comité se trata en las reuniones de comité, que son públicas. |
| **Aprobado** | Toda la organización. |
| **Borrado** | Igual que un borrador: su columna. |

Ejemplo concreto, con una gerencia que tiene coordinaciones y áreas debajo:

- un borrador creado en la **gerencia** lo ve toda la gerencia;
- uno creado en la **Coordinación A** lo ven la gerencia, la Coordinación A y todas sus áreas;
- uno creado en el **Área A** lo ven el Área A, su coordinación y la gerencia, pero no el Área B.

Ni otra gerencia ni el comité ven esos borradores. Cuando el gerente lo **envía a comité**, y
después cuando el comité lo **aprueba**, lo ve toda la organización.

Ver un borrador no es poder cambiarlo: lo edita y lo envía a comité quien gestiona su área, de
arriba hacia abajo. Por ejemplo, alguien del Área A ve el borrador de su coordinación, pero no lo
puede editar.

Hay una excepción: quien gestiona un plan de acción ve **todas las tareas de ese plan**, en
cualquier estado y de cualquier área, y puede comentarlas (ver 9.7).

### Qué pasa si no tenés permiso

Si en un listado o en una ventana emergente ves un botón de **"Ver completo"** apagado o
directamente ausente, es porque no tenés acceso a ese elemento, normalmente porque está en
borrador y pertenece a otra área. Si intentás entrar por la fuerza (por ejemplo pegando un link
directo), el sistema te bloquea con un error de "No autorizado".

### Resumen de permisos por rol

| Acción | Usuario | Gerente | Comité | Auditor | Unidad de integridad |
|---|---|---|---|---|---|
| Crear elementos | En su sector | En su área y sub-áreas | En cualquier área | No | Planes y tareas, en su área |
| Ver borradores | Los de su columna | Los de su columna | Ninguno | Los de su columna | Los de su columna |
| Editar directo en borrador | Lo propio | Lo de su cascada | — | — | Lo propio |
| Proponer cambios sobre lo enviado a comité/aprobado | Sobre lo de su área, nace en borrador | Sobre lo de su cascada, nace en borrador | Se aplica directo | Sobre cualquier elemento, nace en borrador | Planes de los riesgos de corrupción (asociarlos, sus tareas y su ficha), nace en borrador |
| Enviar borradores y propuestas a comité | No | Sí, los de su cascada | No | No | No |
| Cancelar un envío a comité | No | Sí, lo que envió, mientras espera al comité | No | No | No |
| Aprobar lo enviado a comité | No | No | Sí | No | No |
| Rechazar | No | Borradores de su cascada | Lo enviado a comité, en una reunión | No | No |
| Proponer la eliminación de un riesgo aprobado | Sí | Sí | Se aplica directo | No | No |
| Testear evidencia / reevaluar un control aprobado | No | No | No | Sí | No |
| Acceso a "Pendientes" | No | Sí | Sí | No | No |
| Acceso a "Interno" | Sí | Sí | No | Sí | Sí |
| Acceso a "Vencimientos" | Sí (su área) | Sí (su cascada) | Sí (todo) | Sí (su área) | Sí (todo) |

La **Unidad de integridad** arma planes de acción en su área y los ofrece a los riesgos de
corrupción. Desde el riesgo propone asociar el plan y, desde el plan, propone mandarlo a la gerencia
del riesgo. Las dos propuestas las envía a comité el dueño del riesgo. Un cambio a otra gerencia, de
quien sea, siempre lo envía a comité la gerencia que lo recibe (ver 11.6).

---

## 3. El ciclo de vida de todo elemento

Riesgos, Controles, Objetivos, Planes de Acción y Tareas comparten el mismo ciclo de cuatro
estados:

1. **Borrador** (gris): recién creado. Se edita libremente mientras esté acá.
2. **Enviado a comité** (azul): el gerente lo dio por bueno y lo mandó al comité para que lo
   apruebe. En el sistema es el botón **Enviar a comité**.
3. **Aprobado** (verde): el comité dio la aprobación final. Es la versión definitiva y vigente.
4. **Borrado** (rojo): se rechazó o se eliminó. Queda registrado pero deja de estar activo.

**Todo nace en borrador**: lo que crea cualquier usuario, también el gerente, y lo que se propone
cambiar. Hasta que algo no está aprobado no cuenta para la matriz de riesgos. El único que no pasa
por borrador es el comité, que carga lo resuelto en reunión.

Un elemento aprobado no vuelve a borrador cuando alguien propone un cambio: lo que pasa por el
ciclo borrador → enviado a comité → aprobado es **cada propuesta de cambio**, no el elemento en sí
(ver sección 11). Lo que sí puede volver a borrador es algo enviado a comité, si se cancela el envío
o si el comité lo devuelve para corregir.

### Botones del ciclo

Cada pantalla de detalle muestra, según tu rol y el estado actual:

- **Enviar a comité** (borrador → enviado a comité, lo hace el gerente). Antes se llamaba
  "Validar": es el mismo paso, con un nombre que dice qué hace.
- **Cancelar envío** (enviado a comité → borrador). Lo usa quien lo envió, mientras todavía espera
  al comité, por ejemplo si lo mandó por error. El motivo es opcional y no hace falta reunión. El
  comité no cancela: dictamina.
- **Aprobar** (enviado a comité → aprobado, lo hace el comité). Al aprobar se elige la **reunión de
  comité** que lo dictaminó. Solo aparecen reuniones ya realizadas (ver sección 14). Es opcional.
- **Rechazar**: pide siempre un motivo. El rechazo del comité pide además la reunión y qué pasa con
  lo rechazado (ver 11.5). Es la decisión de otro: sobre tu propia propuesta en borrador no ves
  Rechazar sino **Retirar**.
- **Retirar**: el autor desiste de su propuesta mientras está en borrador. No pide motivo ni queda
  como rechazo. Una propuesta no se edita: para corregirla se retira y se propone de nuevo.
- **Eliminar** o **Proponer eliminación**, según la entidad (ver 6.8).

### El envío a comité en cascada

Al tocar **Enviar a comité** o **Aprobar** se abre una ventana que muestra también los elementos
relacionados que se pueden enviar a comité o aprobar junto con él. Por ejemplo, al enviar a comité
un riesgo se ofrecen su objetivo, sus planes y sus controles en borrador. Si algo impide el envío,
la ventana lo explica.

Cada elemento enviado tiene su propio dictamen: si un riesgo vuelve a borrador (porque se canceló
el envío o el comité lo devolvió), sus planes y controles enviados con él **siguen en comité**.

### La card «Para enviar a comité»

Las fichas muestran, en el lateral y arriba de la Actividad, una card con todo lo que vos podés
enviar a comité desde ahí. Si no tenés nada para enviar, la card no aparece.

- **Con el elemento en borrador**, lista lo que va con él (objetivos, controles, planes y tareas en
  borrador) y lo que lo impide. El botón abre el envío en cascada de siempre.
- **Con el elemento enviado a comité o aprobado**, lista las propuestas en borrador sobre él y los
  elementos nuevos que esas propuestas agregan y siguen en borrador (por ejemplo, un control recién
  creado). Cada ítem se envía por separado, o todo junto con **Enviar todo a comité**. Si un
  elemento no se puede enviar todavía (un control sin cuestionario, un plan sin valor), queda en la
  card junto con la propuesta que lo vincula, para que al comité no le llegue un vínculo a un
  borrador.

Lo interno no aparece, y los usuarios sin rol de gerente no ven la card.

### Qué hace falta para enviar a comité

| Elemento | Requisito |
|---|---|
| Riesgo | Al menos un objetivo enviado a comité o aprobado. Si la respuesta es "Reducir / Mitigar", además un plan de acción enviado a comité o aprobado. |
| Control | El cuestionario contestado (card **Valor del control**, ver 7.3) y el eje que mitiga cargado. |
| Plan de acción | El valor estimado cargado (card **Valor del plan**, ver 9.3). |
| Cualquiera | No estar marcado como **Interno** (ver sección 12). |

Los mismos requisitos valen al aprobar, también desde Pendientes y desde la ventana de cascada.
En la cascada, el elemento que no cumple queda en su estado y el resto sigue.

### La reunión de una aprobación

La reunión de comité queda guardada en la aprobación, y la ficha la muestra junto al estado. Si se
aprobó sin elegirla, o se eligió mal, el comité puede **cargarla o corregirla después** desde la
ficha del elemento o desde el detalle de esa aprobación en la Actividad. La corrección queda como una
entrada nueva: la original no se modifica.

---

## 4. Cómo se calcula el valor de un riesgo

Conviene entender esto antes de ver las pantallas, porque los números aparecen en casi todas.

Un riesgo tiene **tres valores**, uno detrás del otro:

1. **Inherente**: el riesgo tal como es, sin mitigar.
2. **Residual**: lo que queda después de los **controles** aprobados.
3. **Gestionado**: lo que queda después de los controles y de los **planes de acción** aprobados.

### Inherente

**Inherente** = impacto + probabilidad. Cada uno va de 1 a 10, así que el inherente va de 2 a 20:
un riesgo nace como mínimo con 1-1, aunque todas las respuestas sumen 0. Impacto y probabilidad no
se cargan a mano: salen del cuestionario del riesgo (ver 6.2).

| Valor | Clasificación |
|---|---|
| 0 a 9 | **Bajo** (verde) |
| 10 a 13 | **Moderado** (amarillo) |
| 14 a 20 | **Crítico** (rojo) |

La misma tabla clasifica el residual y el gestionado.

### Residual: lo que bajan los controles

Solo cuentan los controles **aprobados**.

- Cada control tiene un valor, de 1 a 10, que sale de su cuestionario y es el mismo en todos los
  riesgos (ver 7.3).
- En cada riesgo, ese valor se regula según la **evidencia de cumplimiento** que el auditor midió en
  esa relación (ver 7.5).
- Cada control dice **qué eje mitiga**: impacto, probabilidad o ambos (ver 7.2).
  - Uno de **impacto** resta su valor del impacto; uno de **probabilidad**, de la probabilidad.
  - Uno de **ambos** resta **la mitad, redondeada hacia abajo, en cada eje**. Un control de 5 baja 2
    de impacto y 2 de probabilidad. Los controles anteriores al eje, que no lo tienen cargado,
    cuentan como de ambos.
- Los controles se suman eje por eje, y **cada eje tiene un tope**: no se puede bajar más impacto
  que el impacto del riesgo, ni más probabilidad que su probabilidad.

### Gestionado: lo que bajan los planes

Solo cuentan los planes **aprobados**.

- Cada plan tiene un valor que dice cuánto reduce el impacto y cuánto reduce la probabilidad
  (ver 9.3).
- Mientras se ejecuta, reduce en proporción al avance de sus tareas aprobadas. Un plan que reduce
  4 de impacto y está al 50% reduce 2. Cuenta aunque no esté terminado.
- Los planes restan sobre **lo que dejaron los controles**, eje por eje y con el mismo tope.

Sin planes, el gestionado es igual al residual.

### Ningún valor baja de 1

Por más que se mitigue, el residual y el gestionado **nunca bajan de 1**: un riesgo mitigado no deja
de existir. La ficha sigue mostrando todo lo que mitigan controles y planes, y si el piso se come una
parte, lo aclara con una línea.

### Ejemplo

Un riesgo con impacto 6 y probabilidad 5: inherente **11** (moderado).

- Un control de impacto de valor 4 y uno de ambos de valor 3 (baja 1 y 1). Quedan impacto 1 y
  probabilidad 4: residual **5** (bajo).
- Un plan que reduce 2 de impacto y 4 de probabilidad, al 50%: reduce 1 y 2. Quedan impacto 0 y
  probabilidad 2: gestionado **2**.

### Redondeo hacia abajo

Todas las proporciones se redondean hacia abajo, así que solo al 100% se mitiga el valor entero. Un
plan al 99% o una evidencia de 98 no mitigan todo.

### Lo que no cuenta

- un control o un plan en borrador o enviado a comité;
- un control que es una expresión de deseo (ver 7.3);
- un plan sin valor cargado;
- las tareas que no están aprobadas.

### Dónde se ve cada valor

- **Ficha del riesgo**: los tres, con la cuenta completa por eje.
- **Listado de riesgos**, ventanas de detalle, riesgos dentro de un control, objetivo o plan, y
  Pendientes: **inherente → gestionado**, el número de partida y el final.
- **Panel y reportes**: los tres, con cuánto baja cada paso.

---

## 5. Panel de Riesgos y reportes

Te da un panorama general de los riesgos. **Nunca muestra borradores ni borrados.**

### Qué abarca: el selector «Ver»

Arriba elegís qué parte de la organización mirar:

- **Mi área**: tu área y lo que cuelga de ella.
- **Mi gerencia**: tu gerencia entera, aunque estés en una sub-área.
- **Toda la empresa**: toda la organización. Podés acotarla a una gerencia con el selector
  **Gerencia**, o con un clic en una gerencia de cualquier gráfico del Tablero.

Arrancás en **Mi gerencia**. El comité, los administradores y la Unidad de integridad arrancan en
**Toda la empresa**. Los accesos a Pendientes y Vencimientos del Resumen no siguen este selector:
son lo que te toca hacer a vos.

### Filtros comunes

Además hay filtros que aplican a todas las pestañas: **Solo aprobados** (encendido por defecto;
apagándolo sumás los enviados a comité), **tipo de riesgo**, **respuesta** y **Limpiar filtros**.

### Pestañas

- **Resumen**:
  - cuántos riesgos hay en tu vista;
  - cuántos son críticos, moderados y bajos en los tres pasos: **inherente → residual →
    gestionado**;
  - cuánto baja el valor por los controles y cuánto por los planes;
  - cuántos tienen plan vencido y cuántos no tienen plan;
  - accesos a Pendientes y a Vencimientos;
  - tres **matrices de calor** (impacto × probabilidad), una por valor. Cada riesgo aparece en la
    posición que le queda en cada paso.
- **Tablero**: gráficos interactivos del alcance elegido, en cuatro bloques:
  - **Riesgos y valor de riesgo**: valor de riesgo inherente, residual y gestionado; la evolución
    del valor de riesgo entre los tres pasos; respuesta al riesgo; valor de riesgo por gerencia;
    riesgos por tipo y por dimensión; la matriz de calor.
  - **Controles**: clasificación de los controles, efectividad promedio por gerencia y los críticos
    en residual sin control aprobado.
  - **Planes y tareas**: riesgos según su plan, avance promedio de los planes y tareas pendientes por
    mes de vencimiento.
  - **Evolución y comité**: riesgos mes a mes en el rango **Desde / hasta** y lo resuelto por el
    comité en cada reunión. Este último es siempre de toda la empresa.
- **Por gerencia** y **Por tipo**: tablas que cruzan cantidad de riesgos, tipo, dimensión y
  gerencia, con valor de riesgo inherente, residual y gestionado, y la situación de plan (sin plan,
  vigente o vencido). Un riesgo con varias dimensiones cuenta en cada una, así que esas columnas no
  suman el total.
- **Evolución**: elegís un rango **Desde / hasta** y ves los aprobados al inicio, los aprobados y
  rechazados en el período, y los aprobados al final, por tipo y por gerencia. También el avance de
  cada plan al inicio y al final del rango. Los elementos de la carga inicial no tienen fecha de
  aprobación: cuentan como previos al período y la pantalla avisa cuántos son.
- **Planes y tareas**: los planes por gerencia, con los riesgos que mitiga cada uno, si están en
  fecha o vencidos y si tienen avance.

Las pestañas de reporte tienen el botón **Descargar Excel**, que baja lo mismo que ves en pantalla
con el alcance y los filtros activos. El Excel de Planes y tareas suma además el detalle de las
tareas. El Tablero no tiene Excel propio: cada corte ya lo tiene en su pestaña.

---

## 6. Riesgos

### 6.1. Listado de Riesgos

Columnas: **Riesgo / Tipo** (clic para ir al detalle), **Estado**, **Inherente / Gestionado**,
**Plan de acción** (un badge por plan con su % de avance: verde al 100%, ámbar en curso; si no tiene
ninguno dice **"Sin plan"**) y **Responsable / Área** (el responsable es el gerente de la gerencia
del área; debajo figura quién lo registró). Los riesgos internos llevan su badge junto al nombre.

Filtros: **Buscar** (por nombre, en vivo), **Gerencia**, **Área** (con sub-áreas), **Responsable**
(el gerente), **Estado**, **Tipo**, **Solo mayor criticidad** y **Limpiar filtros**. Se ordena con
clic en los encabezados (Nombre, Estado, Inherente, Gestionado).

El botón **Nuevo Riesgo**, arriba a la derecha, abre el asistente de creación.

### 6.2. Crear un riesgo: el asistente de 4 pasos

Impacto y probabilidad no se cargan a mano: se calculan respondiendo un cuestionario guiado. El
**tipo de riesgo** define qué cuestionario se usa: el **clásico** o la **matriz ambiental**
(para los riesgos de tipo Ambiental). A la derecha, un panel de referencia explica los tipos de
riesgo y las dimensiones. Desde el paso 2 ese panel pasa a mostrar un **resumen en vivo** de lo
que vas cargando, con el detalle de cada pregunta desplegable.

**Paso 1: Datos básicos.**
- **Nombre** (obligatorio).
- **Descripción** (opcional).
- **Tipo de Riesgo** (obligatorio).
- **Dimensión** (al menos una): Derechos humanos y estándares laborales, Medioambiente,
  Anticorrupción y Gobernanza. Si elegís dos o más, tenés que escribir el **fundamento** de por
  qué. El panel de referencia muestra ejemplos y principios de cada dimensión.
- Si el tipo es Ambiental, la **caracterización**:
  - **Temporalidad**: Pasado, Actual o Futuro.
  - **Condición**: Normal o Contingencia.
  - **Responsabilidad**: Directa o Indirecta.

  Es obligatoria e informativa: no cambia el valor.

**Paso 2: Probabilidad.**
- **Clásico**: 5 preguntas, cada una con tres opciones que valen 0, 1 o 2. Por ejemplo, si ya
  ocurrió, si hay condiciones que lo favorecen o cuán expuestos estamos. La suma da la
  probabilidad (1 a 10: si suma 0, vale 1).
- **Ambiental**: **Control** y **Frecuencia**, cada uno de 1, 3 o 5 puntos. La suma da la
  probabilidad (2 a 10, siempre par).

**Paso 3: Impacto.**
- **Clásico**: 10 preguntas de sí/no, de 1 punto cada una, en dos grupos:
  - **Materialidad de impacto**: salud y seguridad, derechos humanos y laborales, ambiente,
    terceros y comunidad, impactos extendidos;
  - **Materialidad financiera**: operación, pérdidas y costos, imagen y reputación,
    incumplimiento, ingresos y mercados.

  La suma da el impacto (1 a 10: si suma 0, vale 1).
- **Ambiental**: **Medio** sobre el que ocurre (1 a 3), **Naturaleza** del contaminante (1 a 3) y
  **Magnitud** del impacto (Bajo, Moderado, Severo o Crítico: 1 a 4). Las seis variables de
  magnitud se muestran como guía, sin puntaje. Después hay 20 casillas de materialidad (10 de
  impacto y 10 financieras): ninguna marcada suma 0, de 1 a 10 marcadas suman 1, y más de 10
  suman 2. El impacto nunca pasa de 10.

**Paso 4: Respuesta y área.**
- Resumen de **Probabilidad**, **Impacto** y **Valor inherente**, con su clasificación.
- **Marcar como mayor criticidad**: solo se habilita si el inherente llega a 14 o más.
- **Respuesta** (obligatoria): "Reducir / Mitigar", "Evitar", "Compartir" o "Aceptar". El tipo
  de riesgo puede restringir cuáles están disponibles.
- **Fundamento**: obligatorio si elegiste "Compartir" o "Aceptar".
- **Área** (obligatoria): tu área o una de sus sub-áreas. El comité puede elegir cualquiera.
- **Sedes** (al menos una): Administración Central - La Plata, 9 de Julio - Mar del Plata,
  Oscar Smith - Villa Gesell, Mar de Ajó y Necochea. El botón **Todas** las marca de una.
- **Interno** (sin marcar): ver sección 12.

El botón **Crear Riesgo** guarda todo y te lleva al detalle. El riesgo nace en **Borrador**. El
objetivo, los controles y los planes se asocian después, desde el detalle (ver 6.7).

### 6.3. Detalle de un riesgo

Es la pantalla central para gestionar un riesgo.

**Encabezado**: nombre, estado, badge de **Interno** o **Mayor criticidad** si corresponde,
tipo, área y gerencia, y los botones del ciclo (ver sección 3).

**Responsable**: el responsable de un riesgo es siempre el gerente de la gerencia de su área (por
ejemplo, un riesgo de la Coordinación de Sistemas lo tiene a cargo la gerencia de Administración y
Finanzas). No se elige: si el riesgo cambia de área o la gerencia cambia de gerente, cambia solo. La
ficha muestra aparte quién lo registró. Si la gerencia no tiene un gerente definido, lo dice.

Debajo, si la revisión inicial está activa, el aviso **Revisión inicial** (ver sección 16).

Bloques de la pantalla:

- **Valor del riesgo**: los tres valores (inherente, residual y gestionado) con su clasificación, y
  la cuenta por eje: Inherente − Controles aprobados = Residual − Planes aprobados = Gestionado.
  Mientras editás controles o planes, muestra cómo quedaría con lo que estás editando. Si el riesgo
  todavía tiene el número de la carga inicial, avisa **"Valor de la carga inicial"** con un acceso a
  **Recalcular**. En un borrador interno muestra además los **valores proyectados** (ver sección
  12).
- **Aviso de cobertura**: un aviso ámbar dentro de Valor del riesgo cuando un riesgo alto no está
  cubierto a tiempo por un plan. Se mide sobre el **residual**:
  - un riesgo **crítico** sin plan, o con un plan que termina en **más de 6 meses**;
  - un riesgo **moderado** sin plan, o con un plan que termina en **más de un año**.

  Cuentan los planes enviados a comité o aprobados. Un plan "termina" en la fecha de su última tarea
  pendiente. El aviso dice cuál es el caso: el plan que termina pasado el plazo (con su fecha), un
  plan sin fecha (sin tareas, o con las pendientes sin fecha), todos los planes terminados y el
  riesgo todavía alto, o ningún plan.
- **Ficha del riesgo**: descripción, estado, reunión de la aprobación, respuesta, fundamento,
  dimensiones, sedes, caracterización (si es ambiental), usuario y fecha de creación. Incluye
  la **Evaluación vigente**: las respuestas del cuestionario con las que se llegó al impacto y la
  probabilidad actuales. Si no hay respuestas registradas, lo dice y sugiere recalcular.
- **Área y gerencia**: dónde está el riesgo, su gerencia y quién lo registró. Fuera de borrador
  tiene el botón **Proponer cambio de área** (ver 11.6).
- **Objetivos**, **Controles de mitigación** y **Planes de acción**: lo asociado al riesgo (ver
  6.7).
- **Para enviar a comité** (ver sección 3), **Notas y documentos** y **Actividad** (ver sección 11).

Ningún elemento del sistema lleva código: se identifica por su nombre en pantalla.

### 6.4. Editar un riesgo en borrador

**Editar** (solo en borrador): cambiás Nombre, Descripción, Tipo de Riesgo, Dimensiones y su
fundamento, Respuesta, Fundamento, mayor criticidad, Área, Sedes, caracterización e **Interno**.
**Impacto y Probabilidad se muestran de solo lectura.**

El tipo de riesgo solo se puede cambiar por otro del **mismo método**. Un riesgo clásico no pasa
a Ambiental ni al revés, porque sus números quedarían calculados con el cuestionario equivocado.
Si el tipo estaba mal, se rechaza y se crea de nuevo.

### 6.5. Recalcular impacto y probabilidad

La única forma de cambiar impacto o probabilidad es **Recalcular**. Está en la pantalla de
edición y en el bloque Valor del riesgo. Abre una versión corta del asistente: solo las preguntas
de probabilidad e impacto del método que corresponde al tipo, **con las respuestas vigentes
precargadas**. Corregir un número es cambiar una respuesta. El botón final **Recalcular** guarda.

- En **borrador** se aplica en el acto.
- En **enviado a comité o aprobado** es una propuesta, con el circuito de siempre (ver 11.4): nace
  en borrador y la envía a comité el gerente. Sobre un riesgo aprobado, el número y las respuestas
  cambian recién cuando el comité aprueba la propuesta. Aunque el número quede igual, cambiar
  respuestas también es una propuesta.
- El **comité no recalcula**: aprueba o rechaza lo que le proponen.

### 6.6. Cambios en la ficha fuera de borrador

Un riesgo se puede seguir editando toda su vida, desde el bloque **Ficha del riesgo**: Nombre,
Descripción, Tipo de Riesgo (del mismo método), Respuesta, Fundamento y caracterización. El
cambio queda como propuesta (ver sección 11).

Hay cambios que van **cada uno en su propia propuesta**, que se envía a comité o rechaza por
separado:
- las **sedes**;
- las **dimensiones**, junto con su fundamento;
- el **área**, desde el bloque Área y gerencia (ver 11.6).

### 6.7. Asociar objetivos, controles y planes

Los bloques Objetivos, Controles de mitigación y Planes de acción funcionan igual. Cada uno
muestra primero lo que **hoy** forma parte del riesgo y, debajo, las propuestas todavía no
resueltas sobre ese bloque.

1. Con el riesgo en **borrador**, el botón dice **Editar**. En otro estado dice **Proponer
   cambio**. Los dos abren una **ventana** con la edición.
2. En la ventana, **Asociar control** / **Asociar objetivo** / **Asociar plan de acción** abre un
   buscador en vivo: escribís el nombre y hacés clic en el resultado. Se asocia algo que ya existe:
   si no está en la lista, se carga primero desde su sección (el buscador tiene el link). El filtro
   de área muestra las gerencias y arranca en la tuya; elegir una gerencia incluye sus sectores.
3. Cada ítem se puede sacar con una **X**.
4. **Guardar** aplica los cambios directo en borrador. Fuera de borrador, quedan como propuesta
   (ver 11.4).

La ventana se cierra con **Cancelar**, con la X o al guardar. Un clic afuera o la tecla Escape no la
cierran, para no perder lo que armaste. Mientras está abierta, el bloque dice que todavía no se
guardó nada. Si falta algo obligatorio, se marca en la misma ventana antes de seguir.

Lo que mitiga cada control o plan **no se carga en la relación**: sale del valor del control y
del valor del plan (ver 7.3 y 9.3). En cada ítem se ve cuánto descuenta hoy de este riesgo.

**Fuera de borrador, cada alta o baja es su propia propuesta.** Se envía a comité, aprueba o
rechaza una por una, desde su tarjeta debajo de la lista vigente. Mientras un ítem tiene una
propuesta pendiente, no se puede proponer otro cambio sobre él.

**Objetivos tiene un mínimo de 1**: si intentás sacar el último, el sistema muestra "El riesgo
debe tener al menos un objetivo asociado." Controles y Planes no tienen mínimo, salvo que un riesgo
enviado a comité o aprobado con respuesta "Reducir / Mitigar" no puede quedarse sin plan.

Los controles, los objetivos y los planes también se pueden asociar desde su propia ficha (ver 7.6,
8.4 y 9.6). Es el mismo cambio sobre el riesgo, con las mismas reglas.

### 6.8. Eliminar un riesgo

- **En borrador o enviado a comité**, un riesgo se saca **rechazándolo** con motivo (ver 11.5).
- **Aprobado**, se elimina con una **propuesta**, desde el menú de **Más acciones** del encabezado →
  **Proponer eliminación**. La ventana pide:
  - **Observaciones** (obligatorias): por qué se elimina.
  - **Adjunto** (opcional).
  - **Eliminar también** los controles y planes del riesgo que estén aprobados y no se asocien a
    ningún otro riesgo. Los demás aparecen deshabilitados con el motivo. Cada uno que marques
    queda como **una propuesta aparte**: el comité puede rechazar la del riesgo y aprobar la del
    control, o al revés. Un plan que se elimina arrastra sus tareas que no están en otro plan.

La propuesta sigue el circuito de siempre: nace en borrador, la envía a comité el gerente, y cuando
la aprueba el comité el riesgo pasa a **Borrado**. **Mientras tanto el riesgo sigue aprobado y
mitigando.** Si la carga el comité, se aplica en el acto. Solo puede haber una propuesta de
eliminación a la vez, y el auditor no puede proponerla.

Antes de aplicarla, el sistema vuelve a revisar. Si en el medio un control o un plan quedó
asociado a otro riesgo, esa eliminación no se aplica.

---

## 7. Controles

### 7.1. Listado de Controles

Columnas: **Nombre** (con la descripción debajo), **Estado**, **Mitigación** (el valor del
control), **Riesgos** asociados y **Responsable / Área**. Filtros: **Buscar**, **Gerencia**,
**Área** (con sub-áreas), **Responsable**, **Estado**, **Eje que mitiga** y **Limpiar filtros**. Se
ordena por Nombre o Mitigación. Botón **Ver** por fila y **Nuevo Control** arriba a la derecha.

### 7.2. Crear y editar un control

Campos:
- **Nombre** (obligatorio).
- **Descripción** (opcional).
- **Eje que mitiga** (obligatorio): **Impacto**, **Probabilidad** o **Impacto y probabilidad**. Es
  del control y vale igual en todos sus riesgos. Define de dónde resta su valor (ver sección 4).
- **Área** (obligatoria): tu área o una sub-área. El comité puede elegir cualquiera.
- **Responsable** (opcional): un usuario del área elegida o de sus sub-áreas, o de las áreas de
  arriba hasta la primera gerencia de esa línea.
- **Interno** (ver sección 12).

El valor del control **no se carga en el formulario**: sale del cuestionario, que se contesta
desde la ficha una vez creado.

**Editar** solo está disponible en borrador. Después, Nombre, Descripción y Eje se cambian desde la
**Ficha del control** con el circuito de propuestas (ver sección 11), y el área desde el bloque
Área y gerencia (ver 11.6). Los controles anteriores al eje figuran como "Sin eje definido (cuenta
como ambos)": hay que cargarlo.

### 7.3. El valor del control: card «Valor del control»

El valor del control sale de un cuestionario de 7 preguntas de sí/no:

| Pregunta | Sí | No |
|---|---|---|
| ¿Está operativo hoy o es una expresión de deseo? | 1 | 0 |
| ¿Está documentado en un procedimiento, instructivo o anexo? (pide cuál) | 2 | 0 |
| ¿Ocurre dentro de un sistema propio o de terceros? (pide cuál o cuáles, o «otro») | 3 | 1 (es manual) |
| ¿Tiene identificado un responsable? | 1 | 0 |
| ¿Ocurre con una frecuencia determinada? (pide cuál) | 1 | 0 |
| Una vez que operó, ¿deja evidencia de su realización? | 1 | 0 |
| ¿Le permitió prevenir o detectar errores en el proceso? | 1 | 0 |

El **puntaje** va de 1 a 10 y es lo que el control mitiga en cada riesgo, en su eje. Se clasifica
así:

| Puntaje | Clasificación |
|---|---|
| Menos de 4 | **Deficiente** (rojo) |
| 4 a 6 | **Moderado** (amarillo) |
| 7 o más | **Suficiente** (verde) |

**Expresión de deseo.** Si la primera respuesta es «No, es una expresión de deseo», el
cuestionario se contesta igual y el puntaje se muestra, pero el control **mitiga 0** y queda
deficiente.

La card muestra el puntaje, la clasificación y cada respuesta con sus puntos. El botón cambia
según el caso:
- **Contestar cuestionario**, si todavía no tiene;
- **Editar respuestas**, en borrador. Se guarda en el acto;
- **Proponer cambio de respuestas**, fuera de borrador. Queda como propuesta y el valor no cambia
  hasta que se aplica. El comité no valora: aprueba lo que le proponen.

Mientras hay una propuesta sobre el cuestionario esperando, no se puede proponer otra.

**Sin cuestionario el control no se envía a comité ni se aprueba.** Los controles anteriores al
cuestionario conservan su número viejo («Número anterior al cuestionario») y mitigan con él hasta
que alguien lo conteste.

### 7.4. Reevaluación del auditor

Con el control **aprobado**, un auditor ve el botón **Reevaluar (auditoría)**. Contesta el mismo
cuestionario, con un **comentario** obligatorio y archivos opcionales, y la reevaluación **se
aplica en el acto**, sin pasar por el gerente ni el comité. Queda en la Actividad del control. No
se puede reevaluar mientras haya una propuesta pendiente sobre el cuestionario. El auditor no
cambia el eje.

### 7.5. Riesgos que mitiga y evidencia de cumplimiento

El bloque **Riesgos que mitiga** lista cada riesgo asociado con:
- cuánto le descuenta el control (por ejemplo "−4 de 7" cuando la evidencia no aplica el valor
  entero);
- el inherente y el gestionado del riesgo;
- la **Evidencia** de cumplimiento en esa relación y qué porcentaje aplica;
- el **último testeo**: fecha, autor, cambio y comentario;
- el acceso a **Ver los N testeos**.

Si el control se asocia a riesgos de otras áreas que no podés ver, se avisa cuántos son.

**La evidencia se mide en cada riesgo**, no en el control, porque el mismo control puede
cumplirse bien en un proceso y mal en otro. Va de 0 a 100 y aplica el valor del control por
tramos:

| Evidencia | Aplica del valor del control |
|---|---|
| Menos de 60 | 0% |
| 60 a 69 | 20% |
| 70 a 79 | 40% |
| 80 a 90 | 60% |
| 91 a 98 | 80% |
| 99 a 100 | 100% |

Ejemplo: un control de valor 7 con evidencia 75 aplica el 40%: descuenta 2 (2,8 redondeado hacia
abajo).

Una relación que nunca se testeó muestra "—" en la evidencia, pero para el cálculo vale 100.

**Testear.** Solo el **auditor** cambia la evidencia, con el botón **Testear** de cada riesgo. El
control tiene que estar aprobado y el riesgo enviado a comité o aprobado, de cualquier área. El
testeo pide:
- **Fecha del testeo** (no futura);
- **Evidencia** (0–100 %);
- **Comentario** (obligatorio);
- archivos (opcionales).

**Se aplica en el acto**, sin gerente ni comité. Si el porcentaje no cambia, queda como
**confirmación**. Un testeo vale para una sola relación: si el mismo informe sirve para varios
riesgos, se carga en cada uno.

### 7.6. Asociar y quitar riesgos desde el control

Un control se asocia a un riesgo desde el riesgo (bloque "Controles de mitigación", ver 6.7) **o
desde el control**, en su bloque "Riesgos que mitiga":
- **Asociar riesgo** abre un buscador con los riesgos sobre los que podés proponer;
- la **X** de cada fila quita el riesgo.

Cada alta o baja es un **cambio del riesgo**, no del control: queda en el historial del riesgo y lo
decide quien gestiona el riesgo. En borrador se aplica en el momento; fuera de borrador queda como
propuesta. Un riesgo con una propuesta pendiente con este control no se puede volver a tocar hasta
resolverla. Desde un control rechazado no se asocia nada. La evidencia de cada relación se conserva.

### 7.7. Eliminar un control

Botón **Eliminar control** en el detalle, con confirmación. Pasa a Borrado y se eliminan también
sus asociaciones a riesgos. Esos riesgos pierden esa mitigación y conservan las demás.

---

## 8. Objetivos y PEIS

### 8.1. Listado de Objetivos

Columnas: **Nombre** (con badges **Estratégico** y/o **PEIS** si aplican, y la descripción
debajo), **Estado**, **Fecha Objetivo**, **Riesgos** asociados y **Responsable / Área**. Cada
objetivo muestra a qué PEIS contribuye, y cada PEIS cuántos le contribuyen. Filtros: **Buscar**,
**Gerencia**, **Área** (con sub-áreas), **Responsable**, **Estado**, **Clasificación** (PEIS /
contribuyen a un PEIS / estratégicos / otros) y **Limpiar filtros**. Se ordena por Nombre o Fecha
Objetivo. Botón **Ver** por fila y **Nuevo Objetivo** arriba a la derecha.

### 8.2. Crear y editar un objetivo

Campos:
- **Nombre** (obligatorio).
- **Descripción** (opcional).
- **Fecha Objetivo**, con un checkbox **No aplica** si el objetivo no tiene plazo.
- **Estratégico** (checkbox).
- **Es un objetivo PEIS** (sólo al crear, ver más abajo).
- **Contribuye al PEIS** (no aparece si el objetivo es PEIS).
- **Área** (obligatoria): tu área o una sub-área. El comité puede elegir cualquiera.
- **Responsable** (opcional, se autocompleta con tu usuario).
- **Interno** (ver sección 12).

**Objetivos PEIS.** Son los objetivos del Plan Estratégico de Integridad Sostenible y los gestiona
Fortalecimiento Institucional. Son objetivos como cualquier otro, con su ciclo de borrador, enviado
a comité y aprobado, pero tienen dos diferencias:
- otros objetivos le **contribuyen**;
- **sólo se pueden asociar a riesgos de Corrupción**.

Que un objetivo sea PEIS se decide al crearlo y no se cambia después.

**Si marcás "Contribuye al PEIS"**, aparece la lista de objetivos PEIS. **Tenés que elegir al menos
uno**: si no, el sistema no te deja guardar. Si después desmarcás la opción, se quitan los vínculos.

**Editar** solo en borrador. Después, los cambios se proponen desde la **Ficha del objetivo**, y el
área desde el bloque Área y gerencia (ver 11.6).

### 8.3. Detalle de un objetivo

Muestra la ficha (estado, fecha objetivo o "No aplica", área y quién lo creó). Si es un objetivo
común, también muestra los PEIS a los que contribuye; si es un PEIS, quiénes le contribuyen. Además
muestra los **Riesgos asociados** con su inherente y gestionado, los **Planes de acción vinculados**
(los planes de los riesgos de este objetivo) con sus tareas, y las Notas y documentos y la
Actividad.

### 8.4. Cómo se asocia un objetivo a un riesgo

Desde el **Riesgo**, en su bloque "Objetivos" (ver 6.7), o desde el **Objetivo**, en su bloque
"Riesgos asociados":
- **Asociar riesgo** abre un buscador con los riesgos que gestionás.
- La **×** de cada fila quita el riesgo.

Desde el objetivo, cada alta o baja es un cambio **del riesgo**:
- si el riesgo está en borrador, se aplica en el momento;
- si no, queda como propuesta en el historial del riesgo, igual que si lo hicieras desde el riesgo;
- mientras haya una propuesta pendiente, ese riesgo no se puede volver a tocar desde acá.

Recordá el mínimo de 1 objetivo por riesgo: no se puede quitar el único objetivo de un riesgo. Los
objetivos PEIS sólo aparecen en el buscador de un riesgo de **Corrupción**, y cuentan para ese
mínimo como cualquier otro. Un riesgo con un PEIS asociado no puede pasar a otro tipo: primero hay
que quitar el PEIS.

### 8.5. Eliminar un objetivo

Botón **Eliminar objetivo** en el detalle, con confirmación. Pasa a Borrado.

---

## 9. Planes de Acción

### 9.1. Listado de Planes de Acción

Columnas: **Nombre** (con la descripción debajo), **Estado**, **Riesgos** asociados, **Avance**
(verde al 100%, ámbar en curso, guion si no tiene tareas aprobadas), **Vencimiento** (la fecha
pendiente más próxima entre sus tareas sin completar, en rojo con **"Vencido"** si ya pasó) y
**Responsable / Área**. Un plan con alguna tarea vencida (sin terminar y con la fecha pasada) lleva
además la marca roja **"Tareas vencidas"** junto a su estado. Filtros: **Buscar**, **Gerencia**,
**Área** (con sub-áreas), **Responsable**, **Estado**, **Sólo planes sin tareas**, **Con tareas
vencidas** y **Limpiar filtros**. Botón **Ver** por fila y **Nuevo Plan** arriba a la derecha.

### 9.2. Crear y editar un plan de acción

Campos:
- **Nombre** (obligatorio).
- **Descripción** (opcional).
- **Área** (obligatoria): tu área o una sub-área. El comité puede elegir cualquiera.
- **Responsable** (opcional).
- **Interno** (ver sección 12).

Los riesgos que mitiga se asocian desde el detalle de cada riesgo (ver 6.7) o desde el plan (ver
9.6). El valor del plan se carga desde la ficha, una vez creado (ver 9.3).

**Editar** solo en borrador. Después, los cambios se proponen desde la **Ficha del plan**, y el área
desde el bloque Área y gerencia (ver 11.6).

### 9.3. El valor del plan: card «Valor del plan»

El valor de un plan sale de un cuestionario de 10 preguntas de sí/no:
- **5 de reducción de la probabilidad**: si elimina o reduce las causas, reduce la exposición,
  incorpora controles preventivos, reduce la discrecionalidad o separa funciones, o establece
  seguimiento y alertas tempranas;
- **5 de reducción del impacto**: si reduce la cantidad de afectados, la gravedad sobre las
  personas, las pérdidas económicas, las consecuencias sobre la continuidad operativa, o las
  consecuencias legales y reputacionales.

**Cada «sí» reduce 2 puntos su eje**, hasta 10. El resultado es un par: cuánto reduce el impacto
y cuánto la probabilidad.

Se contesta en dos momentos:

1. **Valor estimado** ("¿Se espera que el plan, una vez implementado en su totalidad, logre…?").
   Se carga desde la card una vez creado el plan. **Es obligatorio para enviar a comité y aprobar el
   plan.**
2. **Evaluación final** ("¿El plan implementado en su totalidad logró…?"). Se habilita con el plan
   **aprobado y al 100%**. Da el valor real y **reemplaza al estimado**. Con la evaluación final
   aplicada y todas las tareas al 100%, el plan queda **finalizado**.

La card muestra el **Estimado**, el **Final** y lo que **Descuenta hoy**: el valor en proporción
al avance de sus tareas aprobadas. En cada riesgo, eso resta del gestionado, sobre lo que dejaron
los controles y con tope en cada eje (ver sección 4).

- En **borrador** el valor se guarda en el acto.
- **Fuera de borrador** es una propuesta: la envía a comité el gerente y, sobre un plan aprobado, la
  aprueba el comité. No mueve el gestionado hasta entonces. Mientras hay una propuesta pendiente
  sobre el valor, no se puede proponer otra.
- El **comité no valora**: aprueba lo que le proponen.

Los planes anteriores al cuestionario **no tienen valor y mitigan 0** hasta que alguien cargue
la estimación.

### 9.4. Cómo se calcula el % de avance de un plan

El **avance** es el promedio del % de avance de sus tareas **aprobadas**. Las tareas en borrador
o enviadas a comité no cuentan, y las borradas quedan afuera. Sin tareas aprobadas, el avance se
muestra como un guion.

- 3 tareas aprobadas al 50%, 60% y 70% → 60%.
- 2 tareas en borrador + 1 aprobada al 80% → 80%.

Para la mitigación se usa el promedio exacto, no el redondeado que se muestra. Tareas al 100,
100 y 99 se ven como 100%, pero el plan todavía no mitiga su valor entero.

### 9.5. Detalle de un plan de acción

Muestra el encabezado con estado, el aviso de **Revisión inicial** si corresponde, la **Ficha del
plan** (vencimiento, área, responsable, fecha de creación), el **Avance del plan**, el **Valor del
plan**, los **Riesgos que mitiga** (con su inherente y gestionado, y lo que el plan descuenta en
cada uno), las **Tareas**, **Área y gerencia**, **Para enviar a comité**, y Notas y documentos y
Actividad.

### 9.6. Asociar y quitar riesgos desde el plan

En el bloque **Riesgos que mitiga**:
- **Asociar riesgo** abre un buscador con los riesgos sobre los que podés proponer planes;
- la **X** de cada fila quita el riesgo.

Igual que desde el control, cada alta o baja es un **cambio del riesgo**: en borrador se aplica en
el momento; fuera de borrador queda como propuesta en el historial del riesgo, y se lista en el
bloque mientras está pendiente. No se puede quitar un riesgo enviado a comité o aprobado con
respuesta "Reducir / Mitigar" si se quedaría sin plan.

### 9.7. Las tareas del plan

El bloque **Tareas** muestra cada tarea como una **tarjeta** con:
- estado, responsable, fecha y avance, y la marca **"Sin fecha"** si no la tiene;
- las propuestas de cambio pendientes, en texto (por ejemplo "Propuesto: Avance 40% → 80% ·
  enviado a comité" o "sin enviar a comité");
- la última novedad (una nota, un cambio o una propuesta), con su autor y cuándo;
- la acción **Cargar fecha** / **Actualizar avance**, si podés proponer cambios en la tarea.

**El modal de la tarea.** Al hacer clic en una tarjeta se abre una ventana para trabajarla sin salir
del plan: nombre, una línea con estado, área, responsable, fecha y avance, y la ficha de la tarea.
Ahí ves el aviso de fecha o vencimiento y cada propuesta pendiente, con sus acciones (enviar a
comité, rechazar, retirar). La acción de la tarjeta abre la ventana ya en edición. Notas,
documentos, área, el envío a comité de la tarea y su historial siguen en la página de la tarea:
botón **Ver tarea completa**.

**Agregar o quitar tareas existentes.** Con el plan en **borrador**, botón **Editar**; si ya está
enviado a comité o aprobado, **Proponer cambio**. En la ventana:
- **Agregar tarea**: un buscador para incorporar una tarea ya creada.
- Cada tarea se puede quitar con una **X**. Una tarea que se queda sin ningún plan pasa a Borrado,
  y el sistema avisa antes.
- **Guardar** aplica los cambios.

**Fuera de borrador**, cada alta o baja de tarea es su propia propuesta, y el avance del plan no se
mueve hasta que se aplica.

**Nueva tarea** (si gestionás el plan) abre una ventana con el formulario completo de una tarea.
La tarea se crea y **queda agregada al plan en el acto**:
- **El área puede ser cualquiera**, aunque no sea la tuya. Ejemplo: un plan de Medio Ambiente
  necesita una capacitación de RRHH. La creás desde el plan con área RRHH.
- **Nace siempre en borrador**, y la envía a comité el gerente del área de la tarea.
- **Seguís viéndola** desde el plan y podés comentarla. Editarla, enviarla a comité o rechazarla le
  corresponde al área de la tarea.
- Si la rechazan, desaparece del plan. Mientras no esté aprobada, no cuenta para el avance.

La Actividad del plan registra cuando una de sus tareas se envía a comité, se aprueba o se rechaza
(con quién y el motivo). La entrada de una tarea creada desde el plan muestra su estado actual.

### 9.8. Eliminar un plan de acción

Botón **Eliminar plan** en el detalle, con confirmación. Pasa a Borrado, y sus tareas que no están
en otro plan también. Un plan que es el único plan vigente de un riesgo que se mitiga no se puede
rechazar: el sistema avisa cuál es el riesgo.

---

## 10. Tareas

### 10.1. Las tareas viven dentro de un plan

Una tarea es parte de un plan de acción: no hay menú ni listado propio de Tareas, y **no se crea
una tarea suelta**. Se crea desde el plan, con **Nueva tarea**, y se trabaja desde el plan (ver
9.7). También se llega a ella desde **Vencimientos** o desde **Pendientes**.

Una tarea que se queda sin ningún plan vigente pasa a **Borrado**. Pasa cuando se la quita de su
único plan o cuando se elimina el plan que la contenía. Si la tarea está también en otro plan, sigue
viva.

### 10.2. Crear y editar una tarea

Se crea desde el plan (ver 9.7). Campos:
- **Nombre** (obligatorio).
- **Descripción** (opcional).
- **Fecha límite** (obligatoria): sin fecha no hay seguimiento de vencimientos.
- **Porcentaje de Avance**: de 0 a 100%, de a 5%.
- **Área** (obligatoria).
- **Responsable** (opcional, se autocompleta con tu usuario).
- **Interno** (ver sección 12).

**Editar** solo en borrador. Después, el avance, la fecha y los demás campos se cambian desde la
**Ficha de la tarea** (o desde su modal en el plan) con el circuito de propuestas. Para las tareas,
ese es el mecanismo normal de reportar avance. No se puede proponer dejar una tarea sin fecha.

Algunas tareas de la carga inicial no tienen fecha: la revisión inicial obliga a cargarla (ver
sección 16).

### 10.3. Detalle de una tarea

Muestra el **Avance** con la leyenda "Completada", "En Progreso" o "Vencida", la ficha (estado,
área, fecha límite, responsable, creación), los **Planes de acción** que la contienen y Notas y
documentos y Actividad. El botón **Volver al plan** te lleva a su plan.

Si la tarea no tiene fecha o está vencida, la ficha lo avisa. Si ya hay una propuesta de fecha o de
avance pendiente, el aviso no se muestra: se ve la propuesta.

### 10.4. Eliminar una tarea

Botón **Eliminar tarea** en el detalle, con confirmación. Pasa a Borrado y volvés al plan.

---

## 11. Notas, documentos, actividad y propuestas de cambio

Este mecanismo es común a los cinco elementos. La pantalla de detalle separa dos cosas.

### 11.1. Notas y documentos

Un espacio con dos pestañas:
- **Notas**: observaciones, avances, constancias o pedidos de información.
- **Documentos**: los archivos adjuntos (PDF, Word, Excel, JPG o PNG, hasta 10 MB cada uno,
  varios a la vez).

Una nota o un documento no cambian nada del elemento, no pasan por el circuito de envío a comité y
no aparecen en Pendientes. Se pueden dejar en cualquier estado.

### 11.2. Actividad

El historial de solo lectura de todo lo que pasó con el elemento: creación, cambios propuestos,
envíos a comité, envíos cancelados, aprobaciones (con su reunión), rechazos (con su motivo, su
reunión y qué pasó con lo rechazado), recálculos, valoraciones, testeos y reevaluaciones. Cada
entrada abre un detalle con el antes y el después. El historial no se reescribe: una corrección es
siempre una entrada nueva.

### 11.3. Cuándo un cambio es una propuesta

Mientras un elemento está en **Borrador**, se edita directo y el cambio se aplica al toque. Una
vez **Enviado a comité** o **Aprobado**, cada cambio de campos o de relaciones pasa por una
propuesta:

- **Cambiar un campo de la Ficha**: con **Proponer cambio** en el bloque de la Ficha, que abre una
  ventana. Mandás solo lo que cambiaste.
- **Agregar o quitar un objetivo, control, plan o tarea**: desde el bloque correspondiente. Cada
  alta o baja es su propia propuesta.
- **Recalcular el riesgo** o **cambiar el cuestionario** de un control o de un plan: cada uno es
  su propia propuesta.
- **Cambiar el área**: desde el bloque Área y gerencia (ver 11.6).

### 11.4. Qué pasa después de proponer

**Toda propuesta nace en borrador**, la haga un usuario, un gerente, un auditor o la Unidad de
integridad. Así el gerente puede seguir armando sin que nada salga hacia el comité antes de tiempo.
El único que no pasa por borrador es el **comité**: su cambio se aplica directo y queda registrado
como aprobación suya.

Después:
1. El gerente que gestiona el elemento la **envía a comité**, desde el bloque o desde la card
   **Para enviar a comité** (ver sección 3), sola o junto con otras.
2. Si el elemento está **enviado a comité**, la propuesta se aplica al enviarla: el comité ve el
   elemento ya corregido cuando lo aprueba.
3. Si el elemento está **aprobado**, la propuesta queda esperando al comité, que la aprueba o la
   rechaza.

Quien es gerente y también del comité actúa como gerente en su propia cascada (su propuesta nace en
borrador, salvo que elija cargarla como comité sobre algo aprobado) y como comité fuera de ella.

Mientras una propuesta está pendiente:
- quien la creó puede **Cancelarla** si sigue en borrador;
- quien la envió a comité puede **Cancelar envío** mientras espera al comité;
- quien tiene permiso ve **Enviar a comité**, **Aprobar** o **Rechazar**.

### 11.5. Rechazar y cancelar un envío

- **Todo rechazo pide un motivo.** Sin motivo no se puede confirmar. El motivo queda en la
  Actividad.
- **El gerente rechaza un borrador**: pasa a **Borrado**.
- **El comité rechaza lo enviado a comité**, siempre en una **reunión** (obligatoria, ya realizada).
  Además del motivo, elige **qué pasa con lo rechazado**:
  - **Vuelve a borrador**: se puede corregir y volver a enviar. Una propuesta devuelta sigue viva.
  - **Se borra**: queda descartado.
- **Cancelar envío** no es un rechazo: lo hace quien envió algo a comité, antes de que el comité lo
  trate, y lo devuelve a borrador. El motivo es opcional.
- **Lo que no se puede rechazar**: un plan o un objetivo que es el único vigente de un riesgo
  enviado a comité o aprobado. El sistema avisa cuál es el riesgo: primero hay que resolver ese
  riesgo.

### 11.6. Cambiar el área o pasar a otra gerencia

En borrador, el área se cambia en el formulario de edición. Fuera de borrador, cada elemento tiene
el bloque **Área y gerencia** con el botón **Proponer cambio de área**. La gerencia sale del árbol
de áreas: cambiar el área es cambiar la gerencia.

- **Dentro de la misma gerencia**, elegís el área de destino y el responsable.
- **A otra gerencia**, se manda a la gerencia misma, no a sus sectores: una vez allí, ella define a
  qué área va, con otro cambio. El responsable pasa a ser **el gerente de la gerencia destino** (si
  no tiene uno definido, queda sin asignar). Una vez aprobado, la gerencia destino puede asignar
  otro.
- En el riesgo solo se cambia el área: su responsable es siempre el gerente (ver 6.3).

Es una propuesta como cualquier otra: nace en borrador. **Quién la envía a comité** depende del
destino: dentro de la misma gerencia, el gerente del elemento; a otra gerencia, **quien gestiona el
área de destino**, porque es quien lo recibe. Sobre algo aprobado, después la aprueba el comité. El
auditor no puede proponer cambios de área, y una propuesta de área pendiente bloquea otra.

---

## 12. Borrador interno y pantalla Interno

Algunas áreas gestionan muchos riesgos y solo llevan algunos al comité. Para eso, cualquier
elemento en borrador puede marcarse como **Interno**: queda como gestión propia del área, fuera
del circuito del comité.

- La opción **Interno** está en el alta y en la edición del borrador, y viene sin marcar. Poner o
  sacar la marca queda en la Actividad.
- Un elemento interno lleva un badge en fichas, listados y bloques de relaciones.
- **No se envía a comité con la marca puesta.** Para llevarlo al circuito normal se desmarca desde
  la edición. Desmarcarlo no lo envía a comité: solo lo deja en la bandeja del gerente.
- **No aparece en Pendientes**, ni en la card Para enviar a comité, ni en los contadores. El comité
  no lo ve en ningún lado.
- Se puede relacionar con elementos no internos sin restricción.

### Valores proyectados

Un riesgo interno muestra, además de sus valores oficiales, un **residual y un gestionado
proyectados**. En los proyectados mitigan:
- los controles y planes aprobados, como en los oficiales;
- los controles y planes en borrador **internos**.

No mitigan los borradores sin la marca ni los enviados a comité. Lo mismo vale para el **avance
proyectado** de un plan, que suma sus tareas aprobadas y las internas. **Lo proyectado nunca
reemplaza al valor oficial**: es una herramienta de trabajo del área.

### La pantalla Interno

Desde el menú **Interno** ves la gestión interna de las áreas que gestionás:
- los **Riesgos internos**, ordenados por residual proyectado, el más alto primero;
- los **Planes de acción internos**, con su avance proyectado;
- los **Vencimientos de tareas internas**.

---

## 13. Pendientes

Visible solo para **gerentes** y **comité**. Es tu bandeja de trabajo, y el menú muestra cuántos
ítems tiene.

- **Si sos gerente**: ves, para enviar a comité, los Riesgos, Controles, Objetivos, Planes y Tareas
  en **Borrador** de tu área y sub-áreas, más las propuestas en borrador sobre elementos de tu
  cascada (y los cambios que mandan elementos de otra gerencia a la tuya). Lo interno no aparece.
- **Si sos del comité**: ves, para aprobar, todo lo **Enviado a comité** de cualquier área, más las
  propuestas en ese estado.

La lista se separa en **Altas**, **Cambios** y **Bajas**. Podés **enviar a comité**, **aprobar** o
**rechazar** cada ítem desde ahí, sin entrar al detalle. Al aprobar elegís la reunión de comité. Todo
rechazo pide motivo, y el del comité también la reunión y qué pasa con lo rechazado (ver 11.5). El
botón de PDF exporta el listado.

Lo que espera al comité también se ve, para todos, como orden del día de la próxima reunión de
comité (ver sección 14).

---

## 14. Reuniones de comité

Menú **Gestión de Riesgos › Reuniones de comité**. La ve cualquier usuario del módulo; cargarlas,
editarlas, borrarlas y marcarlas realizadas es de la coordinación del comité.

### Programar y realizar

- Una reunión tiene número y fecha, y **se puede cargar a futuro** para programarla.
- **La próxima reunión** es la primera de hoy en adelante que todavía no está marcada realizada.
  Aparece destacada arriba, con cuántos temas tiene para tratar.
- **Marcar realizada**: la coordinación del comité puede marcar una reunión como realizada aunque
  su fecha todavía no haya llegado (por ejemplo, si se adelantó). La marca manda sobre la fecha. Se
  puede **deshacer** mientras la reunión no tenga dictámenes registrados.
- Una reunión cuenta como **realizada** si está marcada o si su fecha ya llegó. Solo las realizadas
  se pueden elegir al aprobar o rechazar.

### La ficha de una reunión

- **Orden del día** (la próxima y la en curso): lo que hoy espera al comité en Pendientes (lo
  enviado a comité y las propuestas enviadas), separado en **Altas**, **Cambios** y **Bajas**. Se
  arma solo y cambia a medida que se envía a comité o se aprueba. Se descarga en **PDF** o en
  **Word** (este último, para editarlo antes de circularlo).
- **Reunión en curso**: la de hoy, o una de fecha futura ya marcada realizada. Su orden del día trae
  los **mismos botones que Pendientes** (aprobar, enviar, rechazar, según tus permisos), con la
  reunión ya elegida. Es la forma de dictaminar durante la reunión. Pasada su fecha deja de estar en
  curso.
- **Resuelto en la reunión**: lo que se aprobó o estableció con esa reunión, en **Altas**,
  **Cambios** y **Bajas**, más **Rechazos**: lo que el comité devolvió a borrador o borró en ella,
  con el motivo y el destino. Las reuniones pasadas muestran solo lo resuelto.
- **Orden del día de una reunión realizada**: pasada su fecha, se sigue descargando en PDF o Word,
  pero con **lo tratado** en ella (lo aprobado y lo rechazado), no con Pendientes. Es la base para
  completar el orden del día definitivo.
- **Documentos de la reunión**: PDF de tipo **Orden del día**, **Acta** o **Informe**, varios de
  cada tipo. Los sube y quita la coordinación del comité; los descarga cualquiera que vea la
  reunión.

### Lo de mi gerencia

- **Lo que tu gerencia mandó al comité** aparece en un bloque propio, debajo de la próxima reunión,
  aunque no haya ninguna programada. Muestra lo enviado a comité por tu gerencia y sus áreas que
  todavía espera la decisión, lo haya enviado quien lo haya enviado. El bloque arranca plegado con
  la cantidad; se despliega con un clic.
- **En el historial**, cada reunión indica cuántas resoluciones fueron de tu gerencia. En su ficha,
  esas filas llevan el nombre de la gerencia y el botón «Solo \<gerencia\>» deja solo esas.
- Admin, comité y la Unidad de integridad eligen la gerencia en un selector, que arranca en "Todas"
  y se recuerda igual que en los listados.

---

## 15. Vencimientos

Visible para cualquier usuario logueado. Muestra las **tareas con fecha comprometida** (enviadas a
comité o aprobadas; los borradores no cuentan), agrupadas en:

- **Vencidas**: ya pasaron su fecha.
- **Por vencer**: vencen dentro de los próximos 30 días.
- **En plazo**: vencen después de esos 30 días.
- **Sin fecha**: comprometidas pero sin fecha límite.

Tiene el mismo sesgo por rol que el resto: gerentes ven su cascada, el comité y la Unidad de
integridad ven todo y un usuario común ve las de su área. Cada fila muestra la tarea, su plan, el %
de avance y la fecha. El contador del menú resume esta pantalla (ver sección 1).

---

## 16. Revisión inicial

Los datos que se llevaban en Excel y Redmine se cargaron en el sistema como aprobados. Antes de dar
el sistema por "en régimen", cada gerencia **revisa y marca la revisión completa** de lo que le
corresponde. Esta parte es transitoria.

- Solo entran los riesgos, controles, objetivos y planes que vinieron de la carga inicial. Lo que
  se crea en el sistema no muestra el aviso ni aparece en la pantalla, y los objetivos PEIS
  tampoco.
- La pantalla **Revisión inicial** (menú) muestra el avance por gerencia y la lista de elementos
  con sus inconsistencias, en pestañas por tipo de elemento. Las tareas no tienen pestaña: se
  revisan con su plan, que avisa si alguna no tiene fecha o está vencida.
- Cada ficha muestra un aviso **Revisión inicial** de una línea con el estado ("2 cosas impiden
  completarla") y el botón **Ver qué falta**. Ese botón abre un checklist a la derecha, con la
  ficha a la vista.
  - Cada ítem dice qué falta, por qué importa y trae el botón para arreglarlo. El botón abre el
    bloque de la ficha donde se carga (por ejemplo «Asociar objetivos») o lleva a
    **Recalcular**. En el plan, los ítems de tareas listan cada tarea y abren su ventana en
    edición. Si no podés proponer el arreglo, el botón es **Ver en la ficha**.
  - Al guardar, el ítem cambia solo:
    - ✎ si quedó propuesto en borrador: se envía a comité al completar;
    - ⧗ si ya está enviado a comité;
    - ✓ si quedó listo.
  - Al pie están **Marcar revisión completa**, **Enviar a comité y marcar revisión completa**,
    **Marcar revisado** y **Proponer eliminación**.
  - Si se propone eliminar el elemento, el checklist lo dice ("Se propone eliminarlo"), los ítems
    quedan en gris y no cuentan como resueltos: si el comité rechaza la eliminación, siguen
    pendientes.

  Los bloques con algo pendiente siguen marcados en rojo o ámbar en la ficha.
- Las inconsistencias son de tres tipos: **error** (bloquea la revisión completa), **advertencia**
  (se acepta con comentario) y **en curso** (el arreglo ya está enviado a comité y espera al comité:
  no bloquea).
- Son **errores**, entre otros: un control sin cuestionario o sin eje, un plan sin valor estimado y
  un plan con tareas sin fecha. En este último, si la tarea tiene una fecha propuesta y enviada a
  comité, el plan queda en curso; si el comité rechaza esa fecha, se anula la revisión del plan.
  Siguen siendo advertencias el control o el plan sin riesgos, el plan sin tareas y las tareas
  vencidas.
- El usuario del área o el coordinador **Marca revisado**. El gerente **Marca revisión completa**,
  o **Envía a comité y marca revisión completa** de una vez si su equipo propuso cambios. En un
  riesgo, solo su gerente completa la revisión.
- Una vez marcada la revisión completa, el aviso queda reducido a "Revisión inicial completada
  por… el…".

El detalle completo (quién hace qué, catálogo de errores y advertencias, "Enviar a comité y marcar
revisión completa") está en la **Guía de la revisión inicial** (`GUIA-REVISION-INICIAL.md`).

---

## 17. Glosario rápido

- **Riesgo**: la entidad central. Tiene tres valores: inherente, residual y gestionado.
- **Inherente**: impacto + probabilidad, el riesgo sin mitigar (2 a 20).
- **Residual**: el inherente menos lo que bajan los controles aprobados, eje por eje. Nunca baja
  de 1.
- **Gestionado**: el residual menos lo que bajan los planes aprobados, en proporción a su avance.
  Nunca baja de 1. Es el número final que muestran los listados.
- **Método de evaluación**: el cuestionario que define impacto y probabilidad: clásico o matriz
  ambiental. Lo decide el tipo de riesgo.
- **Evaluación vigente**: las respuestas del cuestionario con las que se llegó al impacto y la
  probabilidad actuales de un riesgo.
- **Dimensión**: la clasificación del riesgo según su naturaleza (derechos humanos, medioambiente,
  anticorrupción, gobernanza). Un riesgo tiene una o más. Es informativa.
- **Sede**: la administración central o una de las generadoras. Un riesgo corresponde a una,
  varias o todas. Es informativa.
- **Aviso de cobertura**: el aviso de la ficha cuando un riesgo crítico o moderado no tiene un plan
  que termine a tiempo.
- **Control**: una medida de mitigación. Su valor (1 a 10) sale de su cuestionario y es el mismo
  en todos sus riesgos. Solo descuenta una vez aprobado.
- **Eje del control**: si el control baja el impacto, la probabilidad o ambos (la mitad en cada
  uno).
- **Expresión de deseo**: un control que todavía no opera. Mitiga 0.
- **Evidencia de cumplimiento**: cuánto se cumple un control en un riesgo puntual, de 0 a 100.
  Define qué parte del valor del control aplica, por tramos. La mide el auditor.
- **Testeo**: la medición de la evidencia que carga el auditor, con fecha, comentario y archivos.
- **Reevaluación**: el cuestionario de un control aprobado que contesta el auditor y se aplica en
  el acto.
- **Objetivo**: un objetivo estratégico al que se vincula un riesgo (mínimo uno por riesgo).
  Puede contribuir a uno o más objetivos PEIS.
- **Objetivo PEIS**: un objetivo del Plan Estratégico de Integridad Sostenible, de Fortalecimiento
  Institucional. Otros objetivos le contribuyen y sólo se asocia a riesgos de Corrupción.
- **Plan de Acción**: agrupa tareas y mitiga riesgos. Su valor estimado o final dice cuánto
  reduce el impacto y la probabilidad, y mitiga en proporción a su avance.
- **Plan finalizado**: un plan con la evaluación final aplicada y todas sus tareas al 100%.
- **Tarea**: la unidad de trabajo dentro de un plan, con fecha límite obligatoria y % de avance
  propio.
- **Propuesta**: un cambio sobre algo enviado a comité o aprobado. Nace en borrador, la envía a
  comité el gerente y, sobre lo aprobado, la aprueba el comité.
- **Borrador / Enviado a comité / Aprobado / Borrado**: los cuatro estados de todo elemento, que
  determinan quién puede verlo y editarlo (ver secciones 2 y 3).
- **Cancelar envío**: devolver a borrador algo que uno mismo envió a comité, antes de que el comité
  lo trate.
- **Interno**: un borrador que el área gestiona sin llevarlo al comité. Tiene valores
  proyectados.
- **Reunión de comité**: la sesión en la que el comité aprueba o rechaza. Puede estar programada,
  en curso o realizada.
- **Auditor**: rol transversal que ve lo enviado a comité y aprobado de toda la organización,
  propone cambios, testea la evidencia y reevalúa controles, sin poder crear, enviar a comité,
  aprobar ni eliminar.
- **Unidad de integridad**: asesor de integridad que arma planes y los ofrece a los riesgos de
  corrupción, sin enviar a comité ni aprobar.
