# Revisión de la carga inicial — Ayuda memoria

Todo lo que se llevaba en Excel y en Redmine ya está cargado en el sistema. Antes de dar el sistema
por "en régimen", cada gerencia **revisa y marca la revisión completa** de lo que le corresponde. La
pantalla **Revisión inicial** sirve para eso, y se retira cuando el salto se da por terminado. Las
marcas de revisión completa quedan guardadas como registro.

Se revisan uno por uno los **riesgos, controles, objetivos y planes de acción** que vinieron de la
carga inicial. Lo que se crea en el sistema no se revisa, porque ya entra por el circuito de
propuestas. Los **objetivos PEIS** tampoco se revisan. Las **tareas** no se revisan solas: son parte
de su plan y se revisan con él. Sus problemas aparecen como advertencias del plan.

---

## Quién hace qué

| Rol | Qué puede hacer |
|---|---|
| **Empleado / coordinador** | Ve los elementos de su área y aquellos de los que es responsable. Los **marca como revisados**, con un comentario opcional. Si encuentra algo mal, propone el cambio desde la pantalla del elemento. |
| **Gerente** | **Marca la revisión completa** de los elementos de su gerencia. No "revisa": la marca o no la marca. Puede marcarla aunque nadie de su equipo haya revisado antes. |
| **Comité de Riesgo y Auditoría** | Ven el avance de **todas** las gerencias, en solo lectura. No revisan ni marcan la revisión completa. |

- **Si el responsable de un elemento es el gerente**, nadie más lo revisa: marca la revisión completa sólo esa persona.
- En cada elemento marca la revisión completa **la gerencia de su área**.

---

## Qué bloquea, qué advierte y qué deja pasar

Para cada elemento, el sistema muestra sus inconsistencias con tres colores:

| Color | Significa | ¿Se puede marcar la revisión completa? |
|---|---|---|
| 🔴 **Error** | Algo que tiene que estar y falta. | **No**, hasta arreglarlo. |
| 🟡 **Advertencia** | Algo raro, que puede estar bien. | **Sí**, con un comentario obligatorio que explique por qué se acepta. |
| 🔵 **En curso** | Un error o una advertencia cuyo arreglo ya fue **enviado a comité** y espera la aprobación del Comité. | **Sí**, sin comentario. La revisión completa deja constancia del arreglo pendiente. |

### Errores (bloquean la revisión completa)

| Elemento | Error |
|---|---|
| Cualquiera | No tiene área asignada. |
| Riesgo | No tiene ningún objetivo asociado. |
| Riesgo | La respuesta es *Reducir / Mitigar* y no tiene plan de acción. |
| Riesgo | La respuesta es *Aceptar* o *Compartir* y no tiene fundamento. |
| Riesgo | No tiene evaluación vigente: hay que **recalcular** impacto y probabilidad con el cuestionario de su tipo. Toda la carga inicial entra así. |
| Objetivo | No tiene riesgos asociados. Los objetivos **PEIS** no lo necesitan: sus riesgos le llegan por los objetivos que le contribuyen. Los riesgos se pueden asociar desde la pantalla del objetivo. |
| Control | Falta contestar el cuestionario del control. Mientras tanto conserva su número anterior, pero no se puede enviar a comité ni aprobar. |
| Control | Falta definir qué eje del riesgo mitiga (probabilidad, impacto o ambos). |
| Plan de acción | No tiene el valor estimado: no descuenta del residual de sus riesgos. |
| Plan de acción | Alguna de sus tareas no tiene fecha. La fecha se carga en la ficha de la tarea; con una fecha **enviada a comité** queda en curso y no bloquea. |

### Advertencias (se aceptan con comentario)

| Elemento | Advertencia |
|---|---|
| Cualquiera | No tiene responsable. |
| Riesgo | No tiene controles asociados. |
| Control | No mitiga ningún riesgo. |
| Plan de acción | No tiene riesgos asociados. |
| Plan de acción | No tiene tareas. |
| Plan de acción | Alguna de sus tareas está vencida y su avance es menor al 100%. |

*El cuestionario del control, su eje, el valor del plan y la fecha de las tareas son obligatorios
(D-094). Un control que mitiga 0 ya no se advierte: su valor sale del cuestionario.*

---

## Cómo se arregla algo

Desde la pantalla de revisión, el nombre de cada elemento lleva a su ficha. El arreglo se hace ahí,
**con el circuito de siempre**:

1. Un empleado o coordinador propone el cambio. Su propuesta queda en **borrador**.
2. El gerente la **envía a comité**.
3. Si el elemento ya estaba aprobado, el Comité la **aprueba** y recién ahí se aplica.

**Para marcar la revisión completa no hace falta esperar al Comité.** Si el cambio que arregla un
error ya está enviado a comité, ese error pasa a **en curso** (azul) y deja de bloquear.

**Las propuestas en borrador no cuentan como arreglo** hasta que el gerente las envía a comité.

---

## "Enviar a comité y marcar revisión completa"

Cuando alguien del equipo propuso cambios sobre un elemento y todavía nadie los envió a comité, la
fila lo avisa ("✎ N cambio(s) propuesto(s) sin enviar a comité"). El gerente ve el botón **Enviar a
comité y marcar revisión completa** en lugar de **Marcar revisión completa**:

- La ventana muestra **qué cambió y quién lo propuso**.
- Al confirmar, se **envían a comité todos** esos cambios y se **marca la revisión completa** en un
  solo paso.
- **Es todo o nada.** Si aun enviando los cambios a comité quedaría un error, o hay advertencias y
  falta el comentario, no se envía ni se marca nada.
- **Mientras haya cambios sin enviar a comité, no se puede marcar la revisión completa a secas.** Si
  el gerente no está de acuerdo con alguno, lo rechaza desde la ficha del elemento y después marca la
  revisión completa.

---

## Qué pasa después de marcar la revisión completa

- **La marca queda.** Si el elemento cambia después, la marca no se anula. Si ese cambio genera una
  inconsistencia nueva, la pantalla la sigue mostrando.
- **Si el Comité rechaza un arreglo** con el que se había marcado la revisión completa, la marca
  también queda, y el error vuelve a aparecer en la pantalla.
- **Cada revisión completa registra:**
  - quién la marcó y cuándo;
  - el comentario;
  - qué advertencias se aceptaron;
  - qué arreglos estaban pendientes de aprobación.

---

## En la ficha de cada elemento

No hace falta ir a la pantalla de revisión para trabajar. La ficha de cada riesgo, control,
objetivo, plan y tarea muestra, debajo del encabezado, la card **Para la revisión inicial**:

- Lista lo que le falta, con la misma información que la pantalla.
- Cada hallazgo trae su acción: **Recalcular** para un riesgo sin evaluación, o un link al bloque
  donde se arregla. Ese bloque aparece marcado en rojo (error) o ámbar (advertencia).
- Desde la misma card se **Marca revisado**, se **Marca revisión completa**, o se **Envía a comité y
  marca revisión completa** si hay cambios del equipo sin enviar a comité. Valen las mismas reglas de
  esta guía.
- La ve todo el que ve el elemento, también el Comité y los auditores, en solo lectura.
- Una vez marcada la revisión completa, la card queda reducida a "Revisión inicial completada por… el…".

---

## La pantalla

- **Avance por gerencia:** cuántos elementos tienen la revisión completa, están revisados (sin
  revisión completa) y pendientes, y cuántos tienen errores.
- **Pestañas:** Riesgos, Controles, Objetivos, Planes de acción y Tareas.
- **Filtros:**
  - **Revisión:** *Pendientes* (es el que viene seleccionado, e incluye lo revisado sin revisión
    completa) o *Completos*.
  - **Inconsistencias:** con errores, sólo advertencias o sin inconsistencias.
  - **Gerencia.**
  - **Búsqueda por nombre.**
