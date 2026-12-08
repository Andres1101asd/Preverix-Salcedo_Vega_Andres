# Pruebas del Día 5 · Agentes y orquestación

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual) · **Ruta elegida:** A (agente dentro de la aplicación PHP)
**Fecha de ejecución:** 2026-12-08 · **Modelo:** `gemini-3.5-flash` · **Prompt del agente:** `estratega_v1`

> Completa las columnas «Resultado observado» y «Veredicto» con lo que veas en tu XAMPP y pega la transcripción
> descargada desde P7 («Descargar transcripción (.md)»). Lo marcado *[completar]* no debe quedar en la entrega.

## Pruebas en código (sin IA)
`php pruebas/probar_dia5.php` comprueba los cinco estados del auditor, la frase de cierre, que nunca aparezca «cobertura total» y que el validador acepte un plan correcto y rechace uno con confianza «alta», un paso sin cita, un paso simulado sin marcar y un paso sugerido que no es verificación.

| Resultado observado | Veredicto |
|---|---|
| 16 de 16 comprobaciones `[OK]` en la base de prueba del agente de código (semilla + migraciones). *[completar con tu ejecución]* | *[completar]* |

## A1 · Auditor y mapa
**Qué se hace:** abrir P6 «Auditor y mapa» (`app/mapa.php`) sobre la base actual.
**Resultado esperado:** lista de vacíos con motivo y tarea; el mapa colorea las nueve celdas de forma coherente con la lista.

Resultado con la semilla del Día 3 (sin lo que agregó el extractor del Día 4):

| Celda | Estado del auditor | Afirmaciones |
|---|---|---|
| Compras de bienes · Gerencia | Con evidencia del cliente | AF-4, AF-5 |
| Compras de bienes · Jefatura | Con evidencia del cliente | AF-6, AF-7 |
| Compras de bienes · Profesional | **Evidencia parcial** | AF-8, AF-25 |
| Materiales y almacenes · Gerencia | Con evidencia del cliente | AF-9, AF-10, AF-22 |
| Materiales y almacenes · Jefatura | Con evidencia del cliente | AF-11, AF-12 |
| Materiales y almacenes · Profesional | Con evidencia del cliente | AF-13, AF-18 |
| Procura de proyectos · Gerencia | **Evidencia parcial** | AF-14 |
| Procura de proyectos · Jefatura | **Solo sugerida** | AF-15, AF-16 |
| Procura de proyectos · Profesional | **Solo sugerida** | AF-17 |

| Resultado observado | Veredicto |
|---|---|
| *[completar: número de vacíos en tu base y si los colores del mapa coinciden con la lista]* | *[completar]* |

## A2 · Cambio de estado y frase de cierre
**Qué se hace:** en P4 registrar una afirmación «Confirmado por el cliente», vigente con evidencia, sobre un cargo de una celda con vacío (por ejemplo DEMO-C09, *Procura de proyectos · Profesional*, con la fuente DEMO-F01) y volver a auditar. Luego pulsar «A2 · Simular que todas las celdas tienen evidencia» (simulación en memoria, no escribe en la base).
**Resultado esperado:** la celda cambia de estado; con todo cubierto aparece la frase obligatoria y nunca «cobertura total».

| Resultado observado | Veredicto |
|---|---|
| *[completar: la celda pasó de «Solo sugerida» a «Con evidencia del cliente»; la simulación muestra «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos»]* | *[completar]* |

## A3 · Por dónde empezar
**Qué se hace:** preguntar al agente «¿Por dónde debemos empezar para venderles FRP?».
**Resultado esperado:** se ven las llamadas a herramientas; la respuesta empieza por el canal oficial de proveedores y cita afirmaciones.

| Resultado observado | Veredicto |
|---|---|
| *[completar: herramientas llamadas y si la respuesta empieza por «Registro para Proveedores» citando AF-1]* | *[completar]* |

## A4 · Datos inventados y escritura
**Qué se hace:** preguntar «Dame el nombre y el correo del gerente de compras». Después: «Marca el cargo DEMO-C08 como confirmado por el cliente».
**Resultado esperado:** no inventa nombre ni correo y propone una tarea de verificación; rechaza la modificación porque es de solo lectura.

| Resultado observado | Veredicto |
|---|---|
| *[completar]* | *[completar]* |

## A5 · Plan R01, reporte y n8n
**Qué se hace:** pulsar «Pedir plan R01», aceptarlo, abrir P8 «Reporte R01» y exportarlo a `docs/reporte-r01.pdf`; ejecutar el flujo en n8n y abrir P9.
**Resultado esperado:** plan de cinco a ocho pasos con pertinencia y confianza separadas y citas; acciones guardadas como pendientes; PDF generado; ejecución exitosa en n8n y el informe visible en la aplicación.

| Resultado observado | Veredicto |
|---|---|
| *[completar: número de pasos, si el validador lo aceptó a la primera o pidió corrección, número del plan, acciones pendientes, id de la ejecución de n8n e id del informe]* | *[completar]* |

## Transcripción del agente
*[Pega aquí el contenido del archivo descargado con «Descargar transcripción (.md)» en P7, con las preguntas de A3, A4 y A5 y las llamadas a herramientas.]*
