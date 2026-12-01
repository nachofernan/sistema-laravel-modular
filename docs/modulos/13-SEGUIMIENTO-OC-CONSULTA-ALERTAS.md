# Seguimiento de Órdenes de Compra — Qué les avisamos y cómo

> **SUPERADA (2026-10-07).** Producción decidió: sin mails de aviso, una sola alerta (inicio de obra contra los OK de las áreas) y el
> listado como panel. Ver «Definiciones de Producción» en `13-SEGUIMIENTO-OC.md`. Se conserva como registro de lo que se consultó.

**Para:** Gerencia de Producción  **De:** Sistemas
**Fecha:** ____ / ____ / ________  **Responde:** ______________________________

---

## La idea

El sistema ya carga las OC con sus fechas, OK y pólizas. Falta que **avise solo lo que importa**.
Para que el panel sirva y no se llene de avisos que nadie mira, proponemos pocas alertas y dos formas de verlas:

- **Mail:** solo para lo urgente. Es **un único resumen por persona**, no un mail por cada OC.
- **Panel:** lo demás, para mirar cuando entran al sistema.

**Cómo evitamos el exceso** (ya está decidido así, salvo que digan otra cosa):
- Solo se avisa de las OC **en curso**. Si la obra ya terminó, no molesta más.
- **Una OC es una línea** en el panel, con sus motivos adentro. 100 OC con problemas son 100 líneas, no 500.
- **No se avisa por datos vacíos.** Que una OC no tenga cargada una fecha no es una alerta; si no, el Excel viejo generaría cientos de avisos.
- El panel muestra primero lo vencido (🔴) y lo que está por vencer (🟡). Lo que está en orden (🟢) no aparece.

---

## 1. Las 5 alertas: ¿a mail, solo al panel, o no?

Tilden **una opción por fila**. La columna de la derecha es lo que sugiere Sistemas.

| # | Situación | Ejemplo de aviso | Mail | Solo panel | No | Sugerido |
|---|---|---|:-:|:-:|:-:|---|
| 1 | **Obra por empezar sin todos los OK necesarios** | "OC 4500000001: empieza en 5 días y falta el OK de Medio Ambiente" | ☐ | ☐ | ☐ | Mail |
| 2 | **Póliza de adjudicación por vencer** | "OC 4500000003: la póliza vence en 10 días" | ☐ | ☐ | ☐ | Mail |
| 3 | **Devolución de la póliza de fondo de reparo** | "OC 4500000004: había que devolverla el 06/03 y no está confirmada" | ☐ | ☐ | ☐ | Panel |
| 4 | **OK que tardan demasiado** | "OC 4500000002: pedida la documentación hace 20 días, sin OK de RRHH" | ☐ | ☐ | ☐ | Panel |
| 5 | **Obra pasada de fecha** | "OC 4500000005: terminaba el 30/09 y no tiene fin real cargado" | ☐ | ☐ | ☐ | Panel |

*Los ejemplos usan números y proveedores inventados, solo para mostrar cómo se vería el aviso.*

**Pedimos un máximo de 2 alertas por mail.** Si todo es urgente, nada lo es.

---

## 2. ¿Qué OK hacen falta para que una obra pueda empezar? (alerta 1)

☐ Los cinco: RRHH, Seguridad e Higiene, Medio Ambiente, Tesorería y Legales.
☐ Solo RRHH, Seguridad e Higiene y Medio Ambiente. Tesorería y Legales solo si hay póliza.
☐ Otra combinación: _______________________________________________

---

## 3. Plazos

Sistemas sugiere: alerta 1 → **7 días** antes del inicio · alerta 2 → **30 días** antes del vencimiento ·
alerta 3 → **30 días** antes · alerta 4 → **15 días** sin OK · alerta 5 → **1 día** después del fin.

☐ Están bien.   ☐ Cambiar: _______________________________________________

---

## 4. Si eligieron mail

**Frecuencia del resumen:**  ☐ Diario  ☐ Semanal (día: ____________)

**¿A quién le llega?**  ☐ A quien cargó la OC  ☐ A un responsable por gerencia: ______________________

---

## 5. ¿Falta algo?

Una cosa que hoy miren en el Excel y que no esté arriba (**una sola, la más importante**):

________________________________________________________________________

---

### Qué sigue

Con esto armamos una **primera versión mínima** del panel y la prueban con datos reales. Si algo no sirve o sobra, se ajusta.
