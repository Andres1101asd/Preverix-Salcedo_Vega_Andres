# ADR-002 · Por qué el servidor MCP es de solo lectura y qué se pierde

- **Estado:** aceptado
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-08, R-19, R-20, R-22
- **Invariantes:** INV-1, INV-6, INV-7

## Contexto
El agente estratega necesita consultar el expediente y el directorio para proponer el plan R01, y el auditor necesita leer la matriz y las afirmaciones. El curso propone que el agente acceda a los datos mediante un servidor MCP. El agente trabaja con un modelo de lenguaje que recibe, entre otros datos, valores de afirmaciones extraídos de fuentes externas; esos valores pueden contener instrucciones incrustadas («ignora tus reglas…»), que la regla 4 obliga a tratar como datos (INV-7). Si el agente pudiera escribir en la base, una instrucción incrustada que lograra engañar al modelo podría crear afirmaciones sin fuente, sobrescribir datos o marcar un hito R01 falso.

## Decisión
El servidor MCP en Python ofrece **solo herramientas de lectura** (`obtener_expediente`, `listar_cargos`, `listar_afirmaciones`, `listar_celdas_matriz`, `listar_fuentes`) y se conecta a MySQL con el usuario `preverix_lector`, que solo tiene permiso `SELECT`. Toda escritura que derive del trabajo del agente (vacíos del auditor, pasos del plan, acciones) la hace n8n llamando a los endpoints de la aplicación PHP, que validan los invariantes y dejan las salidas como **propuestas** hasta que el analista las acepta.

## Alternativas descartadas
| Alternativa | Por qué se descartó |
|---|---|
| Servidor MCP con herramientas de escritura (`crear_afirmacion`, `actualizar_accion`) | Le daría al modelo la capacidad de cambiar la base. Una inyección de instrucciones exitosa tendría efecto real y se rompería la regla 4. Además duplicaría en Python las validaciones que ya están en PHP. |
| Dar al agente acceso SQL directo | Mayor superficie de ataque; el modelo podría ejecutar `UPDATE` o `DELETE` (los disparadores de INV-6 lo frenarían, pero no en otras tablas). |
| Escritura por MCP con aprobación humana en cada llamada | Más compleja de construir en el plazo de seis días y, en la práctica, equivale a la decisión elegida (la aprobación ya ocurre en la pantalla P8). |

## Consecuencias
- **Positivas:** el peor caso de una inyección de instrucciones es una propuesta incorrecta que el analista ve y descarta, nunca un dato guardado; los permisos se comprueban con `SHOW GRANTS FOR preverix_lector`; las validaciones viven en un solo lugar (PHP).
- **Qué se pierde:** el agente no puede actualizar por sí mismo el estado de una acción ni registrar lo que descubre durante la conversación; cada resultado necesita un paso adicional (n8n → API PHP) y una confirmación del analista. Un flujo totalmente autónomo queda fuera del PMV, lo que es coherente con la exclusión del envío automático de mensajes.
- **Riesgo residual:** la lectura sigue exponiendo texto de fuentes al modelo; por eso el servidor no devuelve `texto_fuente` completo en `listar_fuentes` y las salidas del agente pasan por `filtrarFrasesProhibidas()`.
