# Bitácora del Día 4 · Motor de IA

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto:** extractor con IA (`app/extraer.php`, `app/lib/ClienteIA.php`, `app/lib/Extractor.php`), verificador en código (`app/lib/Verificador.php`, `app/lib/Ingesta.php`) y servidor MCP de solo lectura (`mcp/servidor.py`).
**Principio del día:** la IA propone y el código decide. El verificador no llama a ningún modelo.

## A. Versiones del prompt del extractor
| Versión | Archivo | Qué cambió | Por qué |
|---|---|---|---|
| v1 | [`prompts/extractor_v1.md`](../prompts/extractor_v1.md) | Primera versión: esquema obligatorio, fragmento literal exacto, instrucciones incrustadas a `instrucciones_detectadas`, titular de perfil como `titulo` de la persona, experiencia nunca como cargo, vacante sin vínculo, sin estados. | Cubre los resultados esperados de los textos A, B y C. |
| v2 | [`prompts/extractor_v2.md`](../prompts/extractor_v2.md) | Regla 7 nueva: cuando una persona asume u ocupa un cargo, se proponen dos afirmaciones, el `vinculo` y el `titulo` del cargo. | E1 con la v1 y `gemini-3.5-flash`: 4 propuestas, 4 aceptadas; faltó el título «Gerente de Abastecimiento» que exige el resultado esperado. Con la v2: 6 propuestas, 6 aceptadas, y E2 a E4 cumplen. La v1 no se sobrescribió. |

Si una prueba falla por el prompt, se crea `prompts/extractor_v2.md` (no se sobrescribe la v1), se registra aquí la fila nueva y se indica la prueba que lo motivó. La aplicación usa la versión más alta o la que indique `PROMPT_EXTRACTOR` en `.env`; cada extracción guarda su versión en `extraccion.version_prompt`.

**Consulta de crítica a una IA (régimen de uso, sección 9):** el cambio de la v1 a la v2 se decidió a partir del resultado observado en E1, con apoyo del agente de código (instrucción 8 del bloque D).

## B. Dónde está cada regla VR
| Regla | Archivo | Función | Qué hace |
|---|---|---|---|
| VR-1 Esquema | `app/lib/Verificador.php` · reintento en `app/lib/Extractor.php` | `Verificador::vr1Esquema()` · `Extractor::ejecutar()` | Comprueba las dos claves raíz, los nueve campos exactos de cada afirmación, enumerados y tipos. Si falla, se pide una nueva respuesta **una sola vez**; si vuelve a fallar se rechaza toda y se registra. |
| VR-2 Literalidad | `app/lib/Verificador.php` | `Verificador::vr2Literalidad()` | Normaliza espacios en la fuente y en `texto_literal` y exige que el segundo esté dentro del primero. Si no, descarte. |
| VR-3 Inferencia | `app/lib/Verificador.php` | `Verificador::vr3Inferencia()` | `es_inferencia = true`, o un título (atributo `titulo`, cargo de un `vinculo` o nombre de un cargo) que no está literal en la fuente → «Sugerido por PREVERIX». Un título sugerido no crea cargo. |
| VR-4 Estado y vigencia | `app/lib/Verificador.php` | `Verificador::vr4EstadoYVigencia()` | `oficial_cliente` → confirmado_cliente; `declaracion_profesional` → declarado_profesional; `tercero` → reportado_tercero. Sin `fecha_dato` → vigencia pendiente. El modelo nunca ve el tipo de fuente. |
| VR-5 Experiencia y vacante | `app/lib/Verificador.php` | `Verificador::vr5ExperienciaYVacante()` | Descarta una `experiencia` sobre un cargo, todo `vinculo` marcado como vacante o hacia un cargo vacante, y toda afirmación de persona marcada como vacante. |
| VR-6 Instrucción incrustada | `app/lib/Verificador.php` | `Verificador::vr6InstruccionIncrustada()` · respaldo `detectarInstrucciones()` | Descarta la afirmación cuyo `texto_literal` está dentro de un fragmento de `instrucciones_detectadas`. El respaldo en código agrega frases como «ignore sus instrucciones» por si el modelo no las reporta. |
| VR-7 Idempotencia | `app/lib/Verificador.php` → `app/lib/Ingesta.php` | `Verificador::vr7Idempotencia()` → `Ingesta::existeAfirmacion()` | Mismo sujeto, atributo, valor (espacios y mayúsculas normalizados) y fuente → no se inserta. Cargo, persona y vínculo se buscan antes de crearse, así que la segunda ingesta no crea filas. |
| VR-8 Descartes | `app/lib/Verificador.php` | `Verificador::vr8RegistrarDescarte()` | Guarda en la tabla `descarte` la regla, el motivo y la afirmación en JSON. P5 muestra la lista de descartes con su motivo. |

Lo aceptado hereda `DEMO-` de la fuente simulada: los cargos nuevos reciben `DEMO-Cnn` y las personas `DEMO-nnn` (`Ingesta::crearCargo()`, `Ingesta::buscarOCrearPersona()`).

## C. Enmiendas a design.md
Declaradas en [`design.md`, sección 10](../.kiro/specs/preverix-pmv/design.md) y aplicadas con `database/migracion-dia4.sql`.

| Código | Cambio |
|---|---|
| D4-01 | `fuente.tipo_fuente` (oficial del cliente, declaración del profesional, tercero) para VR-4. |
| D4-02 | Tabla `extraccion`: versión del prompt, modelo, intentos y conteos de cada ejecución. |
| D4-03 | Tabla `descarte` con la regla VR que rechazó cada afirmación (VR-8). |
| D4-04 | `afirmacion` + `sujeto_texto`, `idioma`, `traduccion_es`, `es_inferencia`, `extraccion_id`; el disparador de INV-6 vigila las columnas nuevas. |
| D4-05 | El contrato del extractor pasa al esquema obligatorio, sin estados propuestos por el modelo. |
| D4-06 | Herramientas MCP `buscar_cargos` y `ver_afirmaciones`. |
| D4-07 | Pantalla P5 «Extraer afirmaciones». |
| D4-08 | `.env.example`, `.htaccess` que bloquea `.env`, `.vscode/mcp.json` versionado sin secretos. |

## D. Prompts usados con el agente de código
Herramienta: **Claude (Anthropic)** como agente de código (misma contingencia declarada el Día 3). Redacción técnica de las instrucciones; el texto literal consta en el historial de la conversación.

| # | Etapa | Instrucción (redacción técnica) |
|---|---|---|
| 1 | Lectura | Lee el Documento 4 y el repositorio del Día 3. Explica qué pide el día y continúa sobre el mismo repositorio sin romper lo existente. |
| 2 | Enmiendas | Si el modelo de datos no tiene el tipo de fuente ni el registro de descartes, agrégalos en una migración aparte (`database/migracion-dia4.sql`) y declara cada cambio como enmienda en `design.md`. |
| 3 | Extractor | Construye la pantalla «Extraer afirmaciones» y la llamada a Gemini desde PHP con cURL, salida estructurada con el esquema obligatorio, clave leída de `.env`, un solo reintento y contingencia Groq. El prompt se lee de `prompts/extractor_vN.md`. |
| 4 | Verificador | Programa las ocho reglas VR en código, una función por regla, sin llamadas a modelos, y el registro de descartes. Muestra al final dos listas: aceptadas con su estado y descartadas con su motivo. |
| 5 | Prueba sin IA | Escribe respuestas simuladas del modelo con trampas (paráfrasis, título no literal, experiencia como cargo, instrucción obedecida, esquema inválido) y un script que compruebe E1 a E4 contra la base. |
| 6 | MCP | Servidor MCP en Python, solo lectura, con `buscar_cargos` y `ver_afirmaciones`, usuario MySQL con `SELECT` únicamente, configuración para VS Code y un script para el INSERT rechazado de E5. |
| 7 | Documentos | Redacta `pruebas-dia4.md` y esta bitácora con la ubicación de cada regla. |
| 8 | Ejecución real | Ejecuta E1 a E4 con la API de Gemini sobre una base limpia. Si una prueba falla por el prompt, crea una versión nueva sin sobrescribir la anterior, repite las pruebas y registra el cambio. |

**Prompt del extractor:** la v1 se construyó a partir de un borrador del agente de código, con las reglas del Documento 4 y los resultados esperados de los textos A, B y C. La v2 se derivó del resultado observado en E1 (bloque A) y se validó repitiendo E1 a E4.

**Correcciones hechas a lo que propuso el agente:**
- La primera versión de VR-7 consideraba duplicadas dos afirmaciones con el mismo `texto_literal`; descartaba las tres experiencias del Texto B, que comparten la misma oración. Se corrigió para comparar sujeto, atributo, valor y fuente, como dice la regla.
- La librería `mcp` 2.x renombró `FastMCP`; se fijó `mcp>=1.2,<2` en `mcp/requirements.txt`.

## E. Contingencias
| Contingencia | ¿Ocurrió? | Qué se hizo |
|---|---|---|
| Modelo no disponible | Sí | `gemini-flash-latest` y `gemini-flash-lite-latest` respondieron HTTP 503 («high demand») o se agotó el tiempo de espera; `gemini-2.5-flash` respondió 404 («no longer available to new users»). Se cambió `GEMINI_MODEL` a `gemini-3.5-flash` en `.env` y en `.env.example`. No hizo falta Groq. |
| Certificados SSL de XAMPP | Prevención | `ClienteIA::post()` usa el paquete de certificados de XAMPP si `curl.cainfo` está vacío. La verificación SSL nunca se desactiva. |
| Extensión cURL no cargada en XAMPP | Sí | `ClienteIA::post()` usa la conexión HTTPS de PHP con OpenSSL (`_ia_post_stream()`) cuando `curl_init` no existe; la verificación SSL sigue activa. |
| Cuota gratuita de Gemini agotada | No | `ClienteIA::llamar()` cambia a Groq con el mismo esquema si Gemini responde HTTP 429 y existe `GROQ_API_KEY`; P5 lo avisa y `extraccion.proveedor` lo registra. También se puede forzar con `PROVEEDOR_IA=groq`. |
| Agente de código | Sí | Claude en lugar del agente de VS Code o Antigravity, como el Día 3. |
| Clave en el repositorio | No | `.env` excluido por `.gitignore`; solo se versiona `.env.example`. |
