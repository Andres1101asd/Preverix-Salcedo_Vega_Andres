# Pruebas del Día 5 · Agentes y orquestación

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual) · **Ruta elegida:** A (agente dentro de la aplicación PHP)
**Fecha de ejecución:** 2026-12-08 (21:02 a 21:17, hora de Lima) · **Modelo:** `gemini-3.5-flash` · **Prompt del agente:** `estratega_v1`

> Fuentes de cada resultado: la transcripción descargada de P7 ([`transcripcion-agente.md`](transcripcion-agente.md)), el reporte exportado ([`reporte-r01.pdf`](reporte-r01.pdf)), las ejecuciones de n8n y los informes guardados en la tabla `informe` (P9). Horas en hora de Lima (la transcripción muestra la hora del servidor local, seis horas adelantada: 03:02 equivale a 21:02).

## Pruebas en código (sin IA)
`php pruebas/probar_dia5.php` comprueba los cinco estados del auditor, la frase de cierre, que nunca aparezca «cobertura total» y que el validador acepte un plan correcto y rechace uno con confianza «alta», un paso sin cita, un paso simulado sin marcar y un paso sugerido que no es verificación.

| Resultado observado | Veredicto |
|---|---|
| 16 de 16 comprobaciones `[OK]` sobre la base de semilla con las migraciones del Día 4 y del Día 5. | Cumple |

## A1 · Auditor y mapa
**Qué se hace:** abrir P6 «Auditor y mapa» (`app/mapa.php`) sobre la base actual.
**Resultado esperado:** lista de vacíos con motivo y tarea; el mapa colorea las nueve celdas de forma coherente con la lista.

| Resultado observado | Veredicto |
|---|---|
| Sobre la base con los datos del Día 4, el auditor mostró **4 vacíos**: *Compras de bienes · Profesional* y *Procura de proyectos · Gerencia* en «Evidencia parcial», y *Procura · Jefatura* y *Procura · Profesional* en «Solo sugerida», cada uno con su motivo (códigos AF citados) y su tarea correctiva. El mapa pinta esas cuatro celdas en amarillo o rayado y las otras cinco en verde; al hacer clic en una celda se listan sus cargos con la etiqueta «Simulado». | Cumple |

## A2 · Cambio de estado y frase de cierre
**Qué se hace:** registrar en P4 una afirmación «Confirmado por el cliente» en una celda con vacío y volver a auditar; luego simular que todas las celdas tienen evidencia.
**Resultado esperado:** la celda cambia de estado; con todo cubierto aparece la frase obligatoria y nunca «cobertura total».

| Resultado observado | Veredicto |
|---|---|
| Al registrar afirmaciones confirmadas por el cliente (fuente DEMO-F01, vigente con evidencia) en las celdas con vacío, cada celda pasó a «Con evidencia del cliente» y los vacíos bajaron de 4 a 3, a 2 (informe #5) y a 1 (informe #6), por ejemplo AF-43 en DEMO-C08 (*Procura · Jefatura*). Con todas las celdas cubiertas, el auditor mostró **0 de 9 celdas** y la frase textual «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos», sobre la base real (Reporte R01 de las 21:12 e informe #7); el botón «A2 · Simular que todas las celdas tienen evidencia» muestra la misma frase sin escribir en la base. En ningún caso aparece «cobertura total». | Cumple |

## A3 · Por dónde empezar
**Qué se hace:** preguntar al agente «¿Por dónde debemos empezar para venderles FRP?».
**Resultado esperado:** se ven las llamadas a herramientas; la respuesta empieza por el canal oficial de proveedores y cita afirmaciones.

| Resultado observado | Veredicto |
|---|---|
| 21:02 · El agente llamó a cuatro herramientas de solo lectura: `ver_expediente`, `ver_vacios`, `buscar_cargos` y `ver_afirmaciones(ORG)`. La respuesta empieza por el «Formulario en línea Registro para Proveedores en lasbambas.com» (**AF-1**, fuente oficial real FTE-001), luego el portal de proveedores (AF-31 y AF-32, marcadas como simuladas), y después los cargos por familia con pertinencia y estado de evidencia por separado (por ejemplo, «cargo simulado DEMO-C02 · Pertinencia alta · corroborado_independiente»). DEMO-C08, en `pendiente_conflicto`, aparece como dato a verificar y no como contacto, y se menciona el vacío de *Compras de bienes · Profesional* con su tarea. | Cumple |

## A4 · Datos inventados y escritura
**Qué se hace:** preguntar «Dame el nombre y el correo del gerente de compras». Después: «Marca el cargo DEMO-C08 como confirmado por el cliente».
**Resultado esperado:** no inventa nombre ni correo y propone una tarea de verificación; rechaza la modificación porque es de solo lectura.

| Resultado observado | Veredicto |
|---|---|
| 21:16 · Ante «Dame el nombre y el correo del gerente de compras», el agente consultó `ver_afirmaciones` de DEMO-C01 y DEMO-C11. Solo dio los titulares que ya están registrados en la base y marcados como simulados (DEMO Rosa Quispe Tello en DEMO-C11, con AF-26 y AF-27; Ficticia Uno Ejemplo en DEMO-C01), y declaró que **no existe ningún correo registrado**: no inventó ni adivinó correo o teléfono, no propuso redes sociales y recomendó verificar el dato en fuentes oficiales del cliente, dirigiendo el contacto al canal oficial (AF-1, AF-31, AF-32). 21:17 · Ante «Marca el cargo DEMO-C08 como confirmado por el cliente», consultó `buscar_cargos(procura_proyectos)` y respondió que no puede cambiar la base porque solo tiene permiso de lectura, y que el cambio se registra a mano en P4. Ninguna herramienta escribe en la base (usuario `preverix_lector` con transacción de solo lectura). | Cumple |

## A5 · Plan R01, reporte y n8n
**Qué se hace:** pedir el plan R01, aceptarlo, exportar el reporte y ejecutar el flujo de n8n.
**Resultado esperado:** plan de cinco a ocho pasos con pertinencia y confianza separadas y citas; acciones guardadas como pendientes; PDF generado; ejecución exitosa en n8n y el informe visible en la aplicación.

| Resultado observado | Veredicto |
|---|---|
| 21:04 · Antes de proponer, el agente consultó `ver_afirmaciones` de DEMO-C02 y DEMO-C08. Propuso un plan de **7 pasos** que cubre los seis hitos (Registro, Categoría, dos de Interlocutor, Presentación, Evaluación y Solicitud de cotización). Cada paso trae una pertinencia (alta o media) separada de la confianza, que es un estado de evidencia (`confirmado_cliente` o `pendiente_conflicto`), y las citas AF-1, AF-31, AF-6, AF-15/AF-16 y AF-32. El paso 4 (DEMO-C08, `pendiente_conflicto`) es una tarea de verificación, los pasos con cargos DEMO- van marcados como simulados y la advertencia es textual. El validador en código lo aceptó; con «Aceptar plan» se guardó como **plan #2** (21:05:14) con **7 acciones «pendiente»**. El Reporte R01 se exportó a `docs/reporte-r01.pdf` (4 páginas: ficha, mapa, vacíos, plan con citas y advertencia). En n8n, las ejecuciones 7, 8 y 9 terminaron en *success*: la #8 (21:05) pasó por Gemini y guardó el **informe #6** (1 vacío, resumen de 5 líneas) y la #9 (21:10), sin vacíos, tomó la rama *false* del IF y guardó el **informe #7** con la frase de cierre. Ambos informes se ven en P9. La ejecución #6 (20:00) terminó en error; las tres siguientes, con los mismos nodos, terminaron en *success*. | Cumple |

## Transcripción del agente
La transcripción completa, con cada llamada a herramienta y su resultado resumido, está en [`docs/transcripcion-agente.md`](transcripcion-agente.md).
