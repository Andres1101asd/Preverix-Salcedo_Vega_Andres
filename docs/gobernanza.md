# Ficha de Gobernanza y Datos · PREVERIX
**Estudiante:** Salcedo Vega, Andrés Alejandro
**Versión:** 1.1 (examen final EXF-0197: dos riesgos añadidos en la sección D)

## A. Finalidad y usuarios
PREVERIX es un motor de inteligencia comercial B2B diseñado para que un proveedor de productos de fibra de vidrio (FRP) pueda identificar los cargos, áreas y canales de comunicación correctos dentro de Minera Las Bambas. El usuario principal es el analista comercial del proveedor.
La herramienta apoya la toma de decisiones estratégicas para conseguir una primera solicitud de cotización (RFQ) por vía oficial.
**Lo que NO hace PREVERIX:** No garantiza una venta, no contacta a nadie de forma automática (no envía correos ni mensajes), no agenda reuniones y no adivina datos de contacto personales.

## B. Datos personales
En esta versión (v1.0), el PMV **no almacena datos personales reales**. Debido a la regla de minimización del reto y a la Ley N.° 29733 (Ley de Protección de Datos Personales), todas las personas registradas en la base de datos son ficticias y llevan el código `DEMO-`. No existen campos para correos electrónicos ni teléfonos.
Para que en el futuro el sistema pudiera tratar datos reales de profesionales de la minería, se necesitaría:
1. Una base legal o consentimiento explícito del titular.
2. Aplicar el principio de minimización (solo guardar el cargo y el nombre si la empresa lo publica).
3. Garantizar los derechos de acceso, rectificación y cancelación (derecho al olvido) del titular.
4. Implementar medidas de seguridad de nivel alto para proteger la base de datos.

## C. Uso responsable de la IA
En PREVERIX, la IA (Gemini) interviene en dos puntos:
1. **Extractor:** Lee un texto y propone afirmaciones en formato JSON.
2. **Agente estratega y n8n:** Consulta la base y propone un plan R01 o resume los vacíos del auditor.

**El código decide:** El verificador (escrito en PHP sin IA) es el que aprueba o rechaza lo que propone el extractor. La IA nunca asigna los estados de evidencia ni la vigencia.
**La persona decide:** El agente propone el plan R01, pero un humano debe revisarlo y hacer clic en "Aceptar Plan" para que las acciones se guarden en la base de datos. Todo esto se alinea con el enfoque de uso responsable de la IA de la Ley N.° 31814, evitando la dependencia ciega de los modelos.

## D. Matriz de riesgos
| Riesgo | Probabilidad | Impacto | Control implementado en el PMV |
|---|---|---|---|
| **Alucinación** (IA inventa datos) | Media | Alto | El verificador en código (VR-2) exige que el `texto_literal` exista en la fuente original, de lo contrario, descarta la afirmación. |
| **Dato desactualizado** | Alta | Medio | La base de datos separa la `fecha_dato` y la `fecha_consulta`. El auditor excluye los datos sin vigencia. |
| **Inyección de instrucciones** | Media | Alto | Las instrucciones en fuentes externas se guardan como `instrucciones_detectadas` pero nunca se obedecen (Regla VR-6). |
| **Sesgo hacia cargos públicos** | Alta | Medio | El auditor declara "vacíos" (áreas sin evidencia) en lugar de asumir que no existen, obligando al usuario a buscar más. |
| **Dependencia de un proveedor de IA** | Baja | Medio | El sistema está diseñado para usar Gemini, con contingencia a Groq en caso de fallo de cuota (Día 4). |
| **Acceso sin autenticación** (añadido en el examen final, EXF-0197) | Alta | Alto | La dirección pública no tiene inicio de sesión: cualquiera puede registrar afirmaciones en P4 o extraer en P5. Control actual: el usuario de la base no puede borrar (`preverix_app` sin `DELETE`, INV-6) y toda escritura pasa por los invariantes. Pendiente v2: inicio de sesión y roles. |
| **Contacto personal en el texto de una fuente** (añadido en el examen final, EXF-0197) | Media | Alto | VR-9 (`Verificador::vr9ContactoEnTexto()`) descarta y registra toda afirmación con un correo o un celular en el valor o en el texto literal, incluso escrito con X («9XX XXX XXX»). Antes solo se revisaba el valor. |

## E. Límites conocidos
- El sistema **no busca automáticamente** en internet; el usuario debe registrar los textos fuente manualmente (por regla del reto).
- El auditor no prueba la inexistencia de un cargo; si no hay datos, simplemente reporta un vacío de información.
- El agente estratega es de solo lectura: no puede modificar la base de datos ni registrar acciones por sí mismo.
- El flujo de n8n (auditoría automática) requiere que la computadora donde corre XAMPP esté encendida y con el túnel de ngrok activo.
