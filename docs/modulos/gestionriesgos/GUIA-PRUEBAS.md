# Guía de práctica del sistema de Gestión de Riesgos

*Versión del 2026-11-24.*

## Para qué es esta guía

No es un examen del sistema ni de ustedes. Es una práctica: vamos a **vivir la vida entera de un
riesgo**, desde que alguien lo piensa hasta que el comité lo aprueba y después lo sigue,
pasando por varias personas con roles distintos.

No hace falta revisar si cada número da exacto ni probar todos los botones. Lo que nos importa es
otra cosa:

- **Dónde se traban.** Un paso que no se entiende, una pantalla donde no saben qué hacer, algo
  que tuvieron que buscar.
- **Qué no es como trabajan.** Una regla que no corresponde, un paso de más, una aprobación que
  sobra o que falta, un dato que no tienen o que les falta.
- **Qué cambiarían del modelo.** Si algo "no cierra" a ojo —un control que les parece que mitiga
  de más, un plan que debería contar antes o después—, eso es lo más valioso que nos pueden dar.

Si algo funciona y les parece bien, también nos sirve saberlo.

El **Manual de Usuario** (`MANUAL_USUARIO.md`) explica cada pantalla en detalle. No hace falta
leerlo antes: úsenlo si se pierden.

---

## Antes de empezar

### El entorno

Trabajan sobre un **entorno de prueba** con una copia de los datos. Pueden crear, rechazar y
eliminar lo que quieran: nada afecta datos reales, y el entorno se puede volver a cargar de cero.

### Los personajes

Las historias se cuentan con personas reales de la organización. Sistemas les pasa el acceso.

| Personaje | Rol | Área |
|---|---|---|
| **Aieta** | Empleado | Coord. Sistemas (Administración y Finanzas) |
| **Biasi** | Empleado | Coord. Financiera (Administración y Finanzas) |
| **Piris** | Gerente | Administración y Finanzas |
| **Torres** | Empleado | Medio Ambiente |
| **Fasano** | Gerente | Medio Ambiente, Seguridad e Higiene |
| **Munafo** | Comité | Comité de Riesgo |
| **Barbarulo** | Auditor | Auditoría Interna |

Las historias pasan de una persona a otra todo el tiempo. Lo más cómodo es tener dos o tres
navegadores abiertos (o ventanas de incógnito), cada uno con un personaje. También pueden
repartirse los personajes entre varios y hacerlo en grupo: es la forma más parecida a cómo va a
ser de verdad.

### Mientras recorren

Cada historia tiene tres partes:

- **La historia**: qué hacer, paso a paso, sin decirles qué deberían ver. Hagan lo que harían en
  su trabajo.
- **Fíjense en…**: cosas para mirar mientras avanzan.
- **Para charlar**: preguntas sobre el modelo. No tienen respuesta correcta; son decisiones que
  queremos que tomen ustedes.

---

## Historia 1 · Un riesgo de punta a punta

**Personajes:** Aieta, Piris, Munafo. Mirando de costado: Biasi y Fasano.

Aieta, en Sistemas, detecta un riesgo que le preocupa y lo quiere llevar hasta el comité con
todo lo que necesita.

### La historia

1. **Aieta crea el riesgo.** Desde Riesgos → Nuevo Riesgo, un riesgo de tipo **Operacional**
   que toque **dos dimensiones** (por ejemplo, Gobernanza y Derechos humanos). Expliquen por qué
   toca las dos. Respondan el cuestionario pensando en un riesgo real que conozcan, e intenten
   que dé **crítico** (si llega, márquenlo como **mayor criticidad**). Como respuesta, **Reducir
   / Mitigar**. Guárdenlo.
2. **Aieta le arma lo que necesita.** Desde el mismo riesgo, o desde cada menú:
   - **dos controles** nuevos. Uno que exista de verdad, con su cuestionario contestado a
     conciencia. Otro flojo, de esos que "deberían hacerse": contéstenle el cuestionario con
     honestidad;
   - un **objetivo**;
   - un **plan de acción** con su valor estimado y **tres tareas** con fecha de vencimiento.
     Una de las tareas que la tenga que hacer **Medio Ambiente** (otra gerencia).

   Asocien todo al riesgo y miren qué dice el valor del riesgo en este momento.
3. **Biasi**, compañero de la misma gerencia, busca el riesgo. **Fasano**, gerente de Medio
   Ambiente, busca la tarea que le tocó y el riesgo.
4. **Piris recibe el trabajo.** Lo busca en su bandeja de Pendientes. Envía a comité el riesgo con
   casi todo lo que trae, pero **el control flojo no lo acepta**: lo rechaza con un motivo.
5. **Fasano** decide sobre la tarea de Medio Ambiente: la envía a comité (o la rechaza, si quieren ver
   qué pasa).
6. **Biasi** vuelve a buscar el riesgo.
7. **Munafo**, en el comité, encuentra lo que le llegó y lo aprueba, con un número y una fecha
   de comité.
8. **El plan empieza a andar.** Aieta reporta avance en las tareas (por ejemplo, una al 50% y
   otra al 30%) y el avance va pasando por Piris y por el comité. Miren qué pasa con el valor
   del riesgo con el plan **encaminado pero no terminado**.
9. Lleven todas las tareas al 100% y, con el plan terminado, carguen su **evaluación final**:
   ¿logró lo que se esperaba?

### Fíjense en…

- ¿Cuántas pantallas y clics les llevó armar el riesgo completo? ¿Dónde se perdieron?
- Cuando Piris fue a enviar a comité, ¿estaba claro qué faltaba y por qué?
- La ventana que ofrece enviar a comité o aprobar todo junto, ¿ayuda o confunde?
- ¿Se entiende por qué el valor del riesgo bajó (o no bajó) en cada momento?
- ¿Aieta se enteró de que le rechazaron el control? ¿Y de por qué?
- Reportar el avance de una tarea, ¿fue natural o engorroso?

### Para charlar

- ¿Está bien que todo riesgo necesite un objetivo? ¿Y que un riesgo a mitigar no pueda avanzar
  sin un plan?
- Hoy un rechazo es definitivo: el control pasa a Borrado. ¿O debería volver a Aieta para que lo
  corrija?
- Hoy el plan mitiga **en proporción a su avance**: al 50% mitiga la mitad. ¿Les parece justo, o
  debería mitigar recién al terminar? ¿O sólo cuando avanza lo suficiente?
- ¿El avance de cada tarea tiene que pasar por el gerente y el comité, o el área debería poder
  reportarlo directo?
- ¿El plan necesita su propia fecha de vencimiento? Hoy sale de sus tareas.
- ¿Está bien que la tarea de Medio Ambiente la envíe a comité Fasano y no Piris?

---

## Historia 2 · La vida después de aprobado

**Personajes:** Aieta, Piris, Munafo, Barbarulo.

El riesgo de la Historia 1 ya está aprobado. Pero los riesgos cambian, los controles se auditan
y a veces algo deja de tener sentido.

### La historia

1. **Aieta propone cambios.** Sobre el riesgo aprobado:
   - cambia la descripción;
   - **recalcula** impacto y probabilidad porque algo cambió en la realidad (cambien una o dos
     respuestas);
   - le suma un control nuevo.
2. **Piris** revisa las propuestas: acepta algunas y **rechaza una**, con motivo.
3. **Munafo** aprueba lo que le llegó.
4. **Barbarulo audita.** Entra al control bueno de la Historia 1 y, en el riesgo de Aieta,
   **testea la evidencia de cumplimiento**: digamos que encontró que se cumple más o menos (un
   75%). Después **reevalúa** el cuestionario de otro control, porque en la auditoría vio que no
   es como se había contestado.
5. **Aieta** mira el riesgo: ¿qué cambió en el valor después de lo que hizo Barbarulo?
6. **Algo deja de tener sentido.** Aieta propone **eliminar** uno de los controles (o el riesgo
   entero, si quieren ver ese circuito). Piris lo envía a comité y Munafo decide.

### Fíjense en…

- ¿Se entiende en todo momento qué está vigente y qué es una propuesta que todavía no se
  aplicó?
- La **Actividad** de cada elemento, ¿cuenta la historia de forma que se pueda seguir?
- Lo que hizo Barbarulo se aplicó sin pasar por nadie. ¿Se nota? ¿Debería avisarse?

### Para charlar

Esta es la parte donde más nos interesa su opinión, porque es el corazón del modelo.

- **El valor de un control** sale de 7 preguntas (si está operativo, documentado, sistematizado,
  con responsable, con frecuencia, si deja evidencia y si detectó errores). ¿Les parece una
  medida **objetiva** de cuánto mitiga? ¿Qué le falta o qué le sobra?
- Un control vale **lo mismo en todos los riesgos** que mitiga; sólo cambia según la evidencia
  que encuentre el auditor en cada uno. ¿Está bien, o un control debería pesar distinto según el
  riesgo?
- **La evidencia funciona por tramos**: por debajo de 60% el control no mitiga nada, y sólo
  cerca del 100% mitiga entero. ¿Tiene sentido así? Un control que nunca se auditó cuenta como
  si se cumpliera al 100%: ¿está bien?
- Hoy un control resta del valor total, mientras que el plan resta por separado del impacto y
  de la probabilidad. ¿Los controles también deberían actuar sobre uno de los dos?
- Cambiar una descripción pasa por gerente y comité, igual que recalcular. ¿Hay cambios menores
  que no deberían llegar al comité?
- Lo aprobado no se borra directo: dar de baja un riesgo, un control o un plan es una propuesta
  que pasa por el gerente y el comité. ¿Hace falta ese circuito para todo, o hay bajas que el
  área debería poder hacer sola?

---

## Historia 3 · La matriz de Medio Ambiente

**Personajes:** Torres, Fasano, Munafo. Mirando de costado: Piris.

Torres lleva en Medio Ambiente una matriz enorme de riesgos. La mayoría los gestiona su área y
sólo manda al comité los que vale la pena. Para eso existe el **borrador interno**: elementos que
quedan como trabajo propio del área, fuera del circuito del gerente y del comité, hasta que
alguien decide que tienen que subir.

### La historia

1. **Torres arma un riesgo de su matriz.** Crea un riesgo **Ambiental**, marcado como
   **Interno**. Elijan uno que conozcan y que hoy **no** sea crítico.
2. Le arma lo suyo, todo también **interno**: un **control** con su cuestionario, un
   **objetivo** y un **plan de acción** con su valor estimado y un par de tareas.
3. Miren el riesgo: el valor **oficial** y el **proyectado**. Entren a la pantalla **Interno**
   del menú y busquen ahí el riesgo, el plan y las tareas.
4. **Fasano** busca el riesgo en su bandeja. **Munafo** lo busca en cualquier lado.
5. **Algo cambió en la realidad.** Torres **recalcula** el riesgo: cambien las respuestas de la
   matriz hasta que pase a **crítico**, y márquenlo como **mayor criticidad**.
6. **Ahora sí vale la pena subirlo.** Torres le saca la marca de interno al riesgo y a todo lo
   que lo acompaña.
7. **Fasano** lo envía a comité con todo lo suyo; **Munafo** lo aprueba.
8. En cada etapa, **Piris** (otra gerencia) busca el riesgo.

### Fíjense en…

- ¿La matriz ambiental se contesta con naturalidad? ¿Les dio el valor que esperaban?
- ¿Se entiende la diferencia entre el valor oficial y el proyectado? ¿Cuál miran?
- La pantalla **Interno**, ¿sirve para manejar una matriz grande? ¿Qué le falta para eso
  (filtros, orden, totales)?
- Al sacar la marca, ¿tuvieron que ir elemento por elemento? ¿Se les escapó alguno?
- ¿Fasano se enteró de que tenía algo nuevo para enviar a comité?

### Para charlar

- ¿La matriz ambiental refleja cómo evalúan los riesgos ambientales?
- ¿El borrador interno resuelve la forma en que trabaja Medio Ambiente? ¿Qué otras áreas lo
  usarían?
- ¿Quién decide que un riesgo interno sube al comité: el área, el gerente, o una regla (por
  ejemplo, todo lo crítico sube sí o sí)?
- Fasano ve lo interno de su gerencia en la pantalla Interno, pero no le llega a su bandeja.
  ¿Está bien así, o debería enterarse de otra forma?
- Un gerente no ve los borradores ni lo enviado a comité de otra gerencia, sólo lo aprobado. El comité
  tampoco ve los borradores. ¿Es lo correcto?
