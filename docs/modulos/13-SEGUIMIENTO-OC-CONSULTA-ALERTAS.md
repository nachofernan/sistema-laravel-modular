# Seguimiento de Órdenes de Compra — Consulta sobre las alertas

**Para:** Gerencia de Producción
**De:** Sistemas
**Fecha:** ____ / ____ / ________  **Responde:** ______________________________

---

## Para qué es esta hoja

El sistema ya permite cargar cada orden de compra (OC) con sus fechas, los OK de las áreas, las pólizas y el PDF.
Ahora falta lo que hoy el Excel no hace: **avisar solo cuando algo requiere atención**, sin tener que revisar fila por fila.

Antes de armarlo necesitamos que ustedes decidan **qué les sirve que les avise**. Cada punto tiene opciones para tildar (☐).
Si ninguna opción les cierra, escriban su idea en las líneas. No hay respuestas incorrectas: es más fácil cambiar
algo después de verlo que armar todo de entrada, así que conviene empezar por lo mínimo que les sea útil.

---

## 1. ¿Qué situaciones querrían que el sistema marque?

Todas se calculan con datos que el sistema ya tiene. Tilden las que quieran ver.
*Los ejemplos usan números y proveedores inventados, solo para mostrar cómo se vería el aviso.*

☐ **A. Obra por empezar sin todos los OK.** Faltan pocos días para el inicio de obra y todavía hay OK pendientes.
   *Ejemplo: "OC 4500000001 – Proveedor Ejemplo S.A.: la obra empieza en 5 días y falta el OK de Medio Ambiente."*
   *Es la que más se parece a "saber si una OC tiene todo para hacer la visita a la planta".*

☐ **B. OK de un área que tardan demasiado.** Pasaron muchos días desde que se pidió la documentación al proveedor y un área todavía no dio su OK.
   *Ejemplo: "OC 4500000002: pedida la documentación hace 20 días, sin OK de RRHH."*

☐ **C. Póliza de adjudicación por vencer.** Se acerca (o ya pasó) la fecha de vencimiento de la póliza.
   *Ejemplo: "OC 4500000003: la póliza de adjudicación vence en 10 días."*

☐ **D. Devolución de la póliza de fondo de reparo.** Se acerca (o ya pasó) la fecha en que hay que devolverla y el proveedor todavía no confirmó la devolución.
   *Ejemplo: "OC 4500000004: había que devolver la póliza el 06/03 y no está confirmado."*

☐ **E. Obra que debía terminar y sigue abierta.** Ya pasó el fin de obra según la OC y no se cargó el fin real.
   *Ejemplo: "OC 4500000005: terminaba el 30/09 y no tiene fecha de fin real."*

☐ **F. Documentación que nunca se pidió.** Pasaron varios días desde que llegó la OC firmada y todavía no se cargó el pedido de documentación al proveedor.

☐ **G. OC sin PDF.** La OC está cargada pero no tiene el archivo adjunto.

☐ **H. Póliza marcada como "requerida" pero sin datos.** Se indicó que hace falta póliza, pero faltan el número o las fechas.

☐ **I. Otra:** ______________________________________________________________

________________________________________________________________________

**Para los materiales** (que casi no tienen seguimiento): ¿alguna de estas aplica?
☐ No, solo servicios   ☐ Sí, estas: ____________________________________

---

## 2. ¿Qué OK hacen falta para que una obra pueda empezar?

Hoy hay cinco: RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería y Legales.

☐ Los cinco, siempre.
☐ Solo RRHH, Seguridad e Higiene y Medio Ambiente. Tesorería y Legales solo cuando hay póliza.
☐ Depende de cada OC (se tilda a mano cuáles aplican en cada una).
☐ Otra combinación: ________________________________________________

---

## 3. ¿Con cuánta anticipación quieren que avise?

Marquen un número de días para cada situación que hayan elegido arriba (sugerencia entre paréntesis).

| Situación | Avisar cuando falten… |
|---|---|
| A. Obra por empezar sin todos los OK | ______ días antes del inicio (sugerido: 7) |
| B. OK que tardan demasiado | ______ días desde el pedido de documentación (sugerido: 15) |
| C. Póliza de adjudicación por vencer | ______ días antes del vencimiento (sugerido: 30) |
| D. Devolución de póliza de reparo | ______ días antes de la fecha (sugerido: 30) |
| E. Obra pasada de fecha | ______ días después del fin (sugerido: 1) |
| F. Documentación sin pedir | ______ días desde la OC firmada (sugerido: 5) |

¿El mismo plazo vale para todas las gerencias, o cada una lo define?
☐ Igual para todas.   ☐ Cada gerencia el suyo.

---

## 4. ¿Cómo quieren ver las alertas en pantalla?

☐ **Una pantalla aparte ("Panel de alertas")** con un resumen arriba (cuántas hay de cada tipo) y la lista debajo.
☐ **Un bloque arriba del listado de OC**, para verlas apenas entran al módulo.
☐ **Solo un color o ícono en cada fila del listado** (sin pantalla extra).
☐ **Panel + color en el listado** (las dos cosas).

**Colores sugeridos:**  🔴 vencido o urgente  ·  🟡 por vencer  ·  🟢 todo en orden
☐ Está bien.   ☐ Prefieren otro criterio: ______________________________

¿Quieren poder filtrar el panel?
☐ Por tipo de alerta   ☐ Por sede   ☐ Por proveedor   ☐ No hace falta

---

## 5. ¿Quieren recibir avisos por mail?

☐ **No**, alcanza con ver el panel.
☐ **Sí, un resumen diario** con las alertas del día.
☐ **Sí, un resumen semanal** (día: ______________  hora: ________).
☐ **Sí, un mail por cada alerta importante** (puede ser mucho si hay muchas OC).

Si quieren mails, ¿a quién le llegan?
☐ A quien cargó la OC.
☐ A un responsable por gerencia: _______________________________________
☐ A una lista fija de personas: _________________________________________

---

## 6. ¿Qué pasa con una alerta cuando ya se atendió?

☐ **Desaparece sola** cuando se carga el dato que faltaba (por ejemplo, el OK o el fin real). Es lo más simple.
☐ Además, poder **postergarla** unos días ("ya lo estoy viendo, avisame en una semana").
☐ Además, poder **descartarla** a mano indicando el motivo.

---

## 7. Otras cosas

¿Hay algo que hoy hacen en el Excel y no se menciona acá, o algo que les gustaría tener en el panel?

________________________________________________________________________

________________________________________________________________________

________________________________________________________________________

---

### Lo que va a pasar con sus respuestas

Con lo que tilden armamos una **primera versión mínima** del panel para que la prueben con datos reales. Después se ajusta lo que haga falta.
Si hay dudas sobre alguna pregunta, anótenlas al margen y las vemos en la reunión.
