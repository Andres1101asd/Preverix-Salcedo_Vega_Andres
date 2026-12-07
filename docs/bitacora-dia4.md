# Bitácora del Día 4 · Motor de IA

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto:** extractor con IA (`app/extraer.php`, `app/lib/ClienteIA.php`, `app/lib/Extractor.php`), verificador en código (`app/lib/Verificador.php`, `app/lib/Ingesta.php`) y servidor MCP de solo lectura (`mcp/servidor.py`).
**Principio del día:** la IA propone y el código decide. El verificador no llama a ningún modelo.

## A. Versiones del prompt del extractor
| Versión | Archivo | Qué cambió | Por qué |
|---|---|---|---|
| v1 | [`prompts/extractor_v1.md`](../prompts/extractor_v1.md) | Primera versión: esquema obligatorio, fragmento literal exacto, instrucciones incrustadas a `instrucciones_detectadas`, titular de perfil como `titulo` de la persona, experiencia nunca como cargo, vacante sin vínculo, sin estados. | Cubre los resultados esperados de los textos A, B y C. |

Si una prueba falla por el prompt, se crea `prompts/extractor_v2.md` (no se sobrescribe la v1), se registra aquí la fila nueva y se indica la prueba que lo motivó. La aplicación usa la versión más alta o la que indique `PROMPT_EXTRACTOR` en `.env`; cada extracción guarda su versión en `extraccion.version_prompt`.

**Consulta de crítica a una IA (régimen de uso, sección 9):** _registrar aquí la consulta hecha y qué se cambió por ella, o «no se hizo»._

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

**Prompt del extractor:** _declarar aquí quién lo redactó. El Documento 4 (sección 9) exige que lo redacte el equipo; si se partió de un borrador del agente, indicar qué se cambió y registrar la consulta._

**Correcciones hechas a lo que propuso el agente:**
- La primera versión de VR-7 consideraba duplicadas dos afirmaciones con el mismo `texto_literal`; descartaba las tres experiencias del Texto B, que comparten la misma oración. Se corrigió para comparar sujeto, atributo, valor y fuente, como dice la regla.
- La librería `mcp` 2.x renombró `FastMCP`; se fijó `mcp>=1.2,<2` en `mcp/requirements.txt`.

## E. Contingencias
| Contingencia | ¿Ocurrió? | Qué se hizo |
|---|---|---|
| Cuota gratuita de Gemini agotada | _completar_ | `ClienteIA::llamar()` cambia a Groq con el mismo esquema si Gemini responde HTTP 429 y existe `GROQ_API_KEY`; P5 lo avisa y `extraccion.proveedor` lo registra. También se puede forzar con `PROVEEDOR_IA=groq`. |
| Agente de código | Sí | Claude en lugar del agente de VS Code o Antigravity, como el Día 3. |
| Clave en el repositorio | No | `.env` excluido por `.gitignore`; solo se versiona `.env.example`. |
