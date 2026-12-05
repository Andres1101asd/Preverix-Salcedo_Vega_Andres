---
inclusion: always
---
# Producto: PREVERIX

## Qué es
PREVERIX es un motor de inteligencia comercial B2B. Convierte dos datos de entrada, lo que el proveedor vende y el cliente al que quiere venderle, en un **expediente vivo**: un mapa de cargos y funciones respaldado por evidencia, una ruta de ingreso y acciones concretas. Lema: «Mejor prever que corregir».

Trabaja con cinco verbos: **Descubrir** (organización, sedes, áreas y cargos pertinentes), **Verificar** (cada dato por separado: origen, quién lo afirma, vigencia), **Auditar** (lo planificado frente a lo investigado, declarando vacíos), **Orientar** (a quién acudir, por qué canal, separando pertinencia de confianza) y **Actuar** (registrar acciones, respuestas e hitos hasta la primera cotización).

## Caso del reto
| Campo | Valor |
|---|---|
| Sector | Minería |
| Cliente objetivo | Minera Las Bambas (Perú), corporativo y operaciones |
| Oferta del proveedor | Productos de FRP/PRFV: rejillas, plataformas y tuberías |
| Relación actual | Nunca le ha vendido |
| Área de interés | Logística, compras, abastecimiento, contratos, materiales y almacenes |
| Ruta | R00 «Conocer la organización» → R01 «Conseguir mi primera cotización» |
| Hito R00 | Cargo o canal pertinente identificado con evidencia registrada |
| Hito R01 | Primera RFQ recibida por vía oficial |
| Idiomas de búsqueda | Español e inglés |
| Profundidad | Estándar (decisión del D0) |
| Modo | Desde cero (decisión del D0) |
| Formato del reporte | PDF exportable + JSON interno (decisión del D0) |

## Usuario
El **analista comercial del proveedor**: abre el sistema, carga la oferta y el cliente, registra evidencia y necesita salir con un cargo o canal accionable y su fuente. No es un usuario técnico.

## Qué cuenta como éxito
- **R00:** al menos un cargo del área de interés cuya función declarada incluya compra, especificación o autorización de materiales, con evidencia de fuente oficial o de tercero identificado (un «Sugerido por PREVERIX» no cuenta), o un canal oficial de proveedores.
- **R01:** una RFQ recibida por el canal de proveedores publicado por el cliente o desde una dirección del dominio corporativo oficial.
- **No cuenta:** una venta, un contacto informal ni una lista de nombres sin fuente. El producto mide pasos bajo control del proveedor (registro, categoría, respuesta, evaluación, habilitación).

## Los seis componentes del PMV (alcance comprometido en la sección C del D0)
| # | Componente | Versión mínima que se construye |
|---|---|---|
| 1 | Ficha de expediente | Formulario con cliente, oferta, ruta y objetivo, y las tres decisiones del D0; guarda y muestra el expediente. |
| 2 | Base de evidencias | Tablas separadas para organización, cargo, persona, vínculo, fuente y afirmación, con estados de evidencia, vigencia y dos fechas. |
| 3 | Directorio y mapa | Listado de cargos agrupado por familia y nivel, con estado de evidencia y vigencia visibles en cada dato. |
| 4 | Extractor con IA | Recibe el texto de una fuente y devuelve afirmaciones en JSON con fuente asociada; rechaza las que no tienen fuente. |
| 5 | Auditor | Contrasta la matriz de investigación con lo registrado y lista los vacíos con una tarea correctiva. |
| 6 | Agente estratega | Propone el plan R01 desde la base (vía MCP) y exporta el reporte en PDF y JSON. |

## Fuera de alcance (no se especifica ni se construye)
| Exclusión | Razón |
|---|---|
| Búsqueda automática masiva en internet | Regla del reto; la evidencia se ingresa de forma puntual. |
| Extracción de datos de redes sociales (LinkedIn u otras) | Regla de datos 2.8 y Ley N.° 29733. |
| Generación de correos | Fuera del reto. |
| Envío automático de mensajes | Prohibido contactar a la empresa o a sus trabajadores. |
| Cuentas de varios clientes (multi-cliente) | Regla del reto; un solo expediente activo. |
| Pagos | Fuera del reto. |
| Historial de versiones de la ficha | Tiempo (sección C del D0). |
| Carga masiva y deduplicación automática avanzada | Datos: solo evidencia puntual. |
| Visualización gráfica del organigrama | Tiempo: el mapa textual demuestra el valor. |
| OCR de PDF escaneado o imagen | Riesgo de errores no controlables. |
| Corrección automática de vacíos | El sistema declara vacíos; no los rellena inventando. |

Si una propuesta del agente toca cualquiera de estas exclusiones, debe descartarse.
