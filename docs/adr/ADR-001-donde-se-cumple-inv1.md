# ADR-001 · Dónde se hace cumplir INV-1 (una afirmación sin fuente no se guarda)

- **Estado:** aceptado
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-01, R-15, R-16
- **Invariantes:** INV-1 (y por extensión INV-4, INV-6 e INV-8, que siguen el mismo patrón)

## Contexto
La regla 1 del caso («No inventar») es el núcleo de PREVERIX: el valor del producto frente a «buscar nombres en internet» es que cada dato del directorio apunta a una evidencia registrada. En el PMV hay tres caminos por los que puede llegar una afirmación a la base: el formulario de la aplicación PHP, el extractor con Gemini (que puede devolver afirmaciones mal formadas o influidas por instrucciones incrustadas en la fuente, INV-7) y los flujos de n8n que guardan resultados del auditor y del estratega. Además, durante el desarrollo con agentes de código y en las pruebas del Día 6, alguien puede insertar filas directamente con SQL. Si la regla vive en un solo lugar, basta con un camino que lo omita para que una afirmación sin fuente aparezca en el directorio como si fuera un hecho.

## Decisión
Se hace cumplir **en ambas capas**:
1. **Base de datos (barrera final):** `afirmacion.fuente_id INT NOT NULL` con `FOREIGN KEY` a `fuente(id)`. Ninguna inserción, venga de donde venga, puede dejar una afirmación sin fuente existente.
2. **Aplicación PHP (barrera con mensaje):** `ValidadorInvariantes::validarFuenteDeAfirmacion()` comprueba la fuente antes de insertar, devuelve `E_SIN_FUENTE` con un mensaje comprensible para el analista y escribe el intento en `registro_rechazo`, como exige el criterio 2 de R-01. Además, `validarLiteral()` comprueba que el texto literal de cada afirmación del extractor esté en la fuente.

n8n y el agente no escriben en la base: envían sus resultados a los endpoints PHP, de modo que pasan por la misma validación.

## Alternativas descartadas
| Alternativa | Por qué se descartó |
|---|---|
| Solo en la base de datos | La base rechaza la fila, pero el error de MySQL no es legible para el analista ni permite registrar el motivo del rechazo (R-01.2). Tampoco puede comprobar que el texto literal esté en la fuente. |
| Solo en la aplicación | Un `INSERT` directo, un script de carga o un flujo de n8n mal configurado se saltan la regla. En un reto donde el código lo genera en parte un agente, confiar en que todo pase por un solo método es frágil. |
| Confiar en la instrucción del modelo («no inventes») | El modelo puede equivocarse o ser manipulado por una fuente (INV-7). La regla 1 debe cumplirse aunque el modelo falle; el prompt ayuda, pero no controla (Documento 1, sección 2.4). |

## Consecuencias
- **Positivas:** INV-1 se cumple aunque falle una capa; el criterio 4 de R-01 (inserción directa rechazada) es comprobable con una sola sentencia SQL; el analista recibe mensajes claros y existe un registro auditable de rechazos.
- **Negativas:** la regla está duplicada y hay que mantener coherentes las dos capas; el flujo de carga exige registrar primero la fuente y después las afirmaciones, lo que añade un paso en la pantalla del extractor.
- **Seguimiento:** el mismo patrón doble (restricción en la base + validación en PHP) se aplica a INV-4 (`fecha_consulta NOT NULL`), INV-6 (disparadores) e INV-8 (`CHECK` de `DEMO-`).
