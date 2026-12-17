# 2026-12-16 — Ajustes de tableros, modales de asociar y reuniones de comité

Feedback de uso de Gestión de Riesgos. Las decisiones son D-098 a D-101
(`docs/modulos/gestionriesgos/DECISIONES.md`).

## Tableros sin «criticidad» (D-098)
- `panel/tablero.blade.php` y `panel/resumen.blade.php`: los títulos pasan a «Valor de riesgo
  inherente/residual/gestionado», «Evolución del valor de riesgo», «Valor de riesgo por gerencia»
  y «Riesgos y valor de riesgo».
- `ReportePorGerencia` y `ReportePorTipo`: los mismos títulos, que llegan a la pantalla y al Excel.

## Modales de asociar (D-098)
- `x-gestionriesgos.modal-buscar`:
  - ancho `max-w-3xl`;
  - slot/prop `ayuda`, con la línea «¿No está en la lista? Se carga desde X» y link al listado;
  - «Asociando…» mientras trabaja;
  - la opción vacía del filtro dice «Todas las gerencias».
- `BuscaEnModal`:
  - `areasModal` = solo gerencias, sin la raíz;
  - el filtro inicial es la gerencia del usuario, o ninguno si ve todas las áreas.
- Botones y títulos «Asociar control/objetivo/plan/tarea». La etiqueta de las propuestas pasa a
  «Asociar» / «Quitar», y el mensaje de la propuesta a «Asociar X «…»».

## Rechazar vs Retirar (D-099)
`ActualizacionPolicy::rechazar()`: en borrador, el autor no rechaza su propia propuesta, la
retira. Lo validado lo sigue rechazando el comité en la reunión.

## Orden del día de una reunión realizada (D-100)
- `ReunionComite::tieneOrdenDelDiaTratado()`.
- En el controlador, `datosOrdenDelDia()` arma lo mismo para el PDF y el Word: Pendientes en la
  próxima o la en curso, y lo resuelto (altas, cambios, bajas y rechazos) en una realizada.
- La vista PDF y el Word suman la sección «Rechazos» y el subtítulo «Temas tratados en la reunión».
- El botón de descarga aparece también en las reuniones realizadas.

## Documentos de la reunión (D-101)
- `ReunionComite implements HasMedia`: colección `documentos` (PDF), `TIPOS_DOCUMENTO`, `subirDocumento()`.
- Livewire `GestionRiesgos\ReunionComite\Documentos`: lista por tipo y permite subir y quitar con
  `update` (Comites/Gestionar).
- La ruta `reuniones-comite/{reunion}/documentos/{media}` (`descargarDocumento`) es para quien ve
  la reunión.

## Manual de usuario desde el panel
- Botón «Manual de usuario» en el encabezado del Panel de Riesgos (abre en otra pestaña).
- La ruta `gestionriesgos.panel.manual` (`panel/manual`) renderiza `docs/modulos/gestionriesgos/MANUAL_USUARIO.md`
  con `Str::markdown` y `HeadingPermalinkExtension`, con ids sin prefijo para que funcionen los links del índice.
  Es una sola fuente: el `.md` que ya se mantiene. Para tenerlo en papel o PDF se usa «Imprimir / guardar PDF».

## Tests
- Nuevos:
  - `ManualUsuarioTest` (2);
  - `ReunionComiteDocumentosTest` (5);
  - `el_orden_del_dia_de_una_reunion_realizada_lista_solo_lo_tratado`;
  - `el_autor_de_una_propuesta_en_borrador_no_puede_rechazarla_pero_si_retirarla`;
  - `el_selector_de_area_lista_solo_gerencias_y_arranca_en_la_del_usuario`.
- Ajustados:
  - `el_pdf_del_orden_del_dia_no_existe_para_una_reunion_programada_mas_adelante` (antes exigía
    un 404 en la pasada);
  - `el_orden_del_dia_se_descarga_en_word`;
  - las aserciones de texto de `TableroTest` y `ReportesTest`;
  - `rechazar_marca_la_actualizacion_como_borrada_sin_tocar_la_entidad`: la propuesta pasa a ser de
    un colaborador, porque su autor ya no la rechaza (D-099).
