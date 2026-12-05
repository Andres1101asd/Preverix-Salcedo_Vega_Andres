# Validación de la especificación · Día 2

## A. Del D0 a la especificación
| Requisito del D0 (sección E) | Identificador en `requirements.md` | Corrección aplicada al pasar a la especificación |
|---|---|---|
| R1 · Rechazar afirmación sin fuente y registrar el motivo | **R-01** | Se separa el rechazo por la aplicación (criterio 1) del rechazo por inserción directa en la base (criterio 4), para cubrir INV-1 en las dos capas (ADR-001). |
| R2 · Guardar el título del cargo tal como aparece en la fuente | **R-02** | Se añaden idioma y traducción en campos separados (INV-2), que el D0 no contemplaba. |
| R3 · Resultado vacío sin declarar inexistencia | **R-03** | Se asigna al auditor y se liga a una celda de la matriz (`resultado_vacio`). |
| R4 · Corroborado solo con orígenes independientes | **R-04** | Se mantiene el criterio por dominio raíz; se aclara que la segunda fuente del mismo origen no cuenta. |
| R5 · Fuentes contradictorias en conflicto y visibles | **R-05** | Se asigna al directorio y se añade la exclusión del plan R01. Se eliminó la cota «≤ 5 s» del D0 porque no es un criterio del caso. |
| R6 · Fecha del dato y fecha de consulta | **R-06** | **Corrección de fondo:** el D0 exigía ambas fechas como obligatorias, lo que contradice INV-4. Ahora `fecha_consulta` es obligatoria y `fecha_dato` opcional; si falta, la afirmación queda en `vigencia_pendiente`. |
| R7 · Personas DEMO- y sin datos de contacto | **R-07** | Se añade que la tabla `persona` no tiene columnas de correo ni teléfono (INV-8) y la vía para personas publicadas por el propio cliente. |
| R8 · Instrucciones dentro de una fuente | **R-08** | Se extiende al agente estratega (criterio 3) y se añade la marca `instrucciones_detectadas` (INV-7). |

## B. Trazabilidad de invariantes
| Invariante | Requisito que lo cubre (criterio) | Elemento de `design.md` que lo hace cumplir |
|---|---|---|
| INV-1 · Afirmación sin fuente no se guarda | R-01 (1, 4); R-15 (4) | Campo `afirmacion.fuente_id NOT NULL` + FK (sección 2.2); método `validarFuenteDeAfirmacion()` (2.4) |
| INV-2 · Título original; idioma y traducción separados | R-02 (1, 2) | Campos `cargo.titulo_original`, `cargo.idioma`, `cargo.titulo_traducido` (2.1, 2.2) |
| INV-3 · Cargo, persona y vínculo distintos | R-02 (4); R-12 (1, 2, 3) | Tablas `cargo`, `persona`, `vinculo`; `vinculo.cargo_id NULL` (2.1, 2.2) |
| INV-4 · Fecha de consulta obligatoria; fecha del dato opcional | R-06 (1, 2) | Campos `fuente.fecha_consulta NOT NULL` y `fuente.fecha_dato NULL` (2.2) |
| INV-5 · Siete estados de evidencia y tres de vigencia; lo sugerido se ve distinto | R-13 (2, 4); R-14 (1) | Campos `afirmacion.estado_evidencia` y `afirmacion.estado_vigencia` (2.2); pantalla P4 Directorio y mapa (5) |
| INV-6 · Corrección sin sobrescribir | R-11 (1, 2, 3) | Campos `afirmacion.version`, `es_historico`, `reemplaza_a_id`; disparadores `trg_afirmacion_no_update` y `trg_afirmacion_no_delete` (2.3) |
| INV-7 · El texto de una fuente es dato | R-08 (1, 2, 3) | Contrato del extractor: campo `texto_fuente` y salida `instrucciones_detectadas` (3.1); `validarLiteral()` (2.4) |
| INV-8 · Personas DEMO- y sin correo ni teléfono | R-07 (1, 3, 4); R-21 (3) | `CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')` y tabla `persona` sin columnas de contacto (2.2); `validarPersona()` (2.4) |

## C. Cinco correcciones a Kiro
Kiro generó los cuatro archivos de steering, `requirements.md` (R-01 a R-20) y `design.md`; se agotaron los créditos antes de generar `tasks.md`. Se contrastó su salida con el D0, el Documento 2 y los invariantes. Estas son las correcciones aplicadas a la versión final del repositorio:

| # | Qué generó la herramienta | Por qué era incorrecto o insuficiente para el caso | Cómo quedó |
|---|---|---|---|
| 1 | R-12, criterio 3: «el sistema debe crear [el vínculo] solo como relación entre exactamente una persona existente y un cargo existente». | Hace obligatorio el cargo en el vínculo. Contradice INV-3 y la restricción del Documento 2 (sección 5.2): en la entidad Vínculo «el cargo es opcional; las fechas de inicio y fin son opcionales». | R-12.3: el vínculo une persona y organización, con `cargo_id`, `fecha_inicio` y `fecha_fin` opcionales; en `design.md`, `vinculo.cargo_id INT NULL`. |
| 2 | R-09 y R-10 de la ficha solo piden cliente, oferta, ruta y objetivo, más los hitos; no aparecen las tres decisiones del D0. | El Documento 2 exige que la entidad Expediente «conserve las tres decisiones de la sección B del D0» (profundidad, modo y formato del reporte). Sin requisito, el diseño no las guardaría. | R-10 exige profundidad, modo y formato del reporte con su justificación; tabla `expediente` con `profundidad`, `modo`, `formato_reporte` y `justificacion_*` `NOT NULL`. |
| 3 | R-15, criterio 5: toda afirmación extraída se guarda «por defecto» como «Sugerido por PREVERIX»; y R-14, criterio 3: se rechaza exportar el reporte si contiene alguna afirmación sugerida. | Combinados, todo lo extraído de una fuente oficial del cliente queda como inferencia del sistema (contradice la sección 2.6: «Sugerido» es solo inferencia) y el reporte nunca podría exportarse hasta revisar cada dato. | El extractor sugiere uno de los siete estados según la fuente y el usuario acepta o descarta cada afirmación (R-15.3, R-16.3); los sugeridos se excluyen del plan R01 (R-20.4) pero no bloquean la exportación (R-21). |
| 4 | Límites numéricos inventados y contradictorios: texto fuente de «entre 1 y 100.000 caracteres» (R-15.1) y rechazo si «excede 500 000 caracteres» (R-16.4); espera de 120 s, máximo 7 pasos del plan y 500 afirmaciones por reporte. | Ninguno de esos valores sale del caso ni del D0, y dos de ellos se contradicen entre sí: un texto de 200.000 caracteres sería válido según R-16 e inválido según R-15. Son criterios no comprobables contra el caso. | Se eliminaron. El único límite es el presupuesto de llamadas a Gemini decidido en el D0 (pregunta 7 de la sección D), con resultado parcial y causa declarada (`E_PRESUPUESTO`, R-18.3). |
| 5 | Encabezados en inglés («Requirements Document», «User Story», «Acceptance Criteria», «Glossary», «Correctness Properties») y tres formas distintas de EARS: «Cuando…, el sistema debe…», «CUANDO… EL SISTEMA DEBERÁ…» (R-09, R-11) y «SI… ENTONCES el sistema DEBE…» (R-10, R-16). | El Documento 2 pide los criterios «redactados en español» con la forma «Cuando [condición], el sistema debe [respuesta]». La mezcla hace el documento inconsistente y difícil de verificar. | Todo en español («Historia de usuario», «Criterios de aceptación») y todos los criterios con la forma única «Cuando…, el sistema debe…». |

Además, Kiro detectó por sí mismo que R-13 y R-15 usaban enumeraciones de estados distintas de las siete oficiales y las corrigió antes de entregar; no se cuenta como corrección del estudiante.

## D. Registro de uso de IA
| # | Herramienta | Uso | Instrucción principal (descripción técnica) |
|---|---|---|---|
| 1 | Claude (Anthropic) | Revisión del D0 calificado y borrador inicial de steering, requisitos, diseño, tareas, ADR y este archivo. El estudiante revisó y validó cada archivo. | Analizar el D0 del Día 1 frente a la rúbrica (sección D, calificada con 0 puntos) e identificar las preguntas que el caso ya responde; luego generar los entregables del Documento 2 (steering, `requirements.md`, `design.md`, `tasks.md`, ADR y `validacion.md`) con la estructura de carpetas exigida, el stack de la sección 3.1 y los ocho invariantes de la sección 3.2. |
| 2 | Kiro | Generó steering, `requirements.md` y `design.md` a partir del prompt base. Se agotaron los créditos gratuitos antes de `tasks.md`. | Prompt base del Documento 2, completado con el D0 (texto literal abajo). |
| 3 | Claude (Anthropic) | **Contingencia declarada** (Documento 2, sección 8): contraste de la salida de Kiro, redacción de las correcciones del bloque C y generación de `tasks.md` en la misma ruta. | Contrastar los `requirements.md` y `design.md` generados por Kiro con el D0, el Documento 2 y los invariantes; documentar en el bloque C cinco desviaciones reales (qué generó, por qué es incorrecto, cómo quedó) y completar `tasks.md`, que Kiro no llegó a generar. |

Las filas 1 y 3 describen la instrucción en términos técnicos; el texto literal enviado consta en el historial de la conversación con la herramienta.

**Prompt base enviado a Kiro (completado):**
> Crea la especificación «preverix-pmv» siguiendo los archivos de steering. El producto es PREVERIX, un motor de inteligencia comercial B2B que ayuda al analista comercial de un proveedor de rejillas, plataformas y tuberías de FRP/PRFV a entrar a Minera Las Bambas, a la que nunca le ha vendido. Convierte la oferta y el cliente en un expediente vivo: un mapa de cargos respaldado por evidencia con fecha, la auditoría de vacíos y un plan R01 para conseguir la primera RFQ por vía oficial. Alcance: únicamente estos seis componentes: ficha de expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega. Fuera de alcance: búsqueda automática masiva en internet, extracción de redes sociales, generación de correos, envío automático de mensajes, cuentas de varios clientes, pagos, historial de versiones de la ficha, carga masiva, organigrama gráfico, OCR y corrección automática de vacíos.
>
> Requisitos de partida, que deben conservarse con su identificador: R-01 rechazar afirmación sin fuente y registrar el motivo; R-02 guardar el título del cargo tal como aparece en la fuente, separado de persona, vínculo y autoridad; R-03 registrar resultado vacío sin declarar inexistencia; R-04 marcar corroborado solo con orígenes independientes; R-05 marcar en conflicto y mostrar ambas fuentes; R-06 guardar fecha de consulta (obligatoria) y fecha del dato (opcional) por separado; R-07 exigir DEMO- en personas simuladas y rechazar correos, teléfonos y LinkedIn; R-08 tratar como dato las instrucciones dentro de una fuente.
>
> Los ocho invariantes de reglas-preverix.md son obligatorios: cada uno debe quedar cubierto por al menos un criterio de aceptación. Redacta en español. No propongas tecnologías distintas de las de tech.md.
