# Acta de aceptación · PMV PREVERIX v1.0

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Curso:** Inteligencia Artificial · Ingeniería de Sistemas · Universidad Nacional de Cañete · 2026-II
**Fecha:** 2026-12-09 · **Versión:** v1.0 · **Dirección pública:** https://preverix-salcedo.free.nf/app/ficha.php · **Video final:** publicado en el Padlet (D6 · Salcedo Vega, Andrés · PMV PREVERIX v1.0)

Criterio: un «cumple» lleva su evidencia enlazada. Lo que no se puede demostrar queda como «parcial».

## 1. Componentes del PMV
| # | Componente | Estado | Evidencia |
|---|---|---|---|
| 1 | Ficha de expediente | Cumple | [`app/ficha.php`](../app/ficha.php) (P1); prueba V1 a V5 del Día 3 en [`bitacora-dia3.md`](bitacora-dia3.md); video F5, 0:30 – 1:00 |
| 2 | Base de evidencias | Cumple | [`database/schema.sql`](../database/schema.sql) (CHECK, FK y disparadores INV-1 a INV-8); [`app/afirmacion.php`](../app/afirmacion.php) (P4, versionado); S1 y S2 en [`seguridad.md`](seguridad.md) |
| 3 | Directorio y mapa | Cumple | [`app/directorio.php`](../app/directorio.php) (P2), [`app/detalle.php`](../app/detalle.php) (P3), [`app/mapa.php`](../app/mapa.php) (P6); A1 en [`pruebas-dia5.md`](pruebas-dia5.md) |
| 4 | Extractor con IA | Cumple | [`app/extraer.php`](../app/extraer.php) (P5), [`app/lib/Verificador.php`](../app/lib/Verificador.php); E1 a E5 en [`pruebas-dia4.md`](pruebas-dia4.md); [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (16 pruebas); ATQ-1 a ATQ-5 en [`seguridad.md`](seguridad.md) (S5) |
| 5 | Auditor | Cumple | [`app/lib/Auditor.php`](../app/lib/Auditor.php); A1 y A2 en [`pruebas-dia5.md`](pruebas-dia5.md); [`tests/AuditorTest.php`](../tests/AuditorTest.php) (8 pruebas) |
| 6 | Agente estratega | Parcial | [`app/agente.php`](../app/agente.php) (P7), [`app/lib/ValidadorPlan.php`](../app/lib/ValidadorPlan.php), [`docs/reporte-r01.pdf`](reporte-r01.pdf); A3 a A5 en [`pruebas-dia5.md`](pruebas-dia5.md); [`tests/PlanR01Test.php`](../tests/PlanR01Test.php) (7 pruebas). Parcial: el seguimiento de acciones (R-22) solo guarda las acciones como «pendiente»; no hay pantalla para cambiar su estado. |

## 2. Invariantes
| Invariante | Dónde se hace cumplir | Qué prueba lo demuestra |
|---|---|---|
| INV-1 · Sin fuente no se guarda | `afirmacion.fuente_id NOT NULL` + FK + `ck_afirm_fuente` (`schema.sql`); `Validador::fuente()`; `Extractor::ejecutar()` exige fuente registrada | V1 del Día 3 ([`bitacora-dia3.md`](bitacora-dia3.md)); S1 (P4 rechazó `fuente_id=1 OR 1=1` con `E_SIN_FUENTE`) |
| INV-2 · Título original, idioma y traducción separados | `cargo.titulo_original`, `idioma`, `titulo_traducido`; `Ingesta::crearCargo()` | E2 del Día 4 («Senior Contracts Specialist» + traducción en `traduccion_es`, [`pruebas-dia4.md`](pruebas-dia4.md)) |
| INV-3 · Cargo, persona y vínculo distintos | Tablas separadas; `vinculo.cargo_id NULL`; VR-5 (vacante sin titular) | V3 del Día 3; E3 del Día 4; `test_vr5_una_vacante_nunca_crea_un_vinculo_con_una_persona` |
| INV-4 · Fecha de consulta obligatoria, fecha del dato opcional | `fuente.fecha_consulta NOT NULL` + `ck_fuente_consulta`; VR-4 deja «vigencia pendiente» sin fecha del dato | `test_vr4_el_estado_lo_decide_el_tipo_de_fuente_y_sin_fecha_del_dato_la_vigencia_queda_pendiente` |
| INV-5 · Siete estados y tres vigencias; lo sugerido se ve distinto | `ENUM` + `ck_afirm_estados`; VR-3; estilo `sugerido-fila` | V5 del Día 3; `test_vr3_…` (2 pruebas); `test_celda_con_solo_afirmaciones_sugeridas_o_pendientes_queda_solo_sugerida` |
| INV-6 · Corregir no sobrescribe | Disparadores `trg_afirmacion_no_update` y `trg_afirmacion_no_delete`; P4 inserta versión nueva; `preverix_app` sin `DELETE` | V4 del Día 3; S4 (`DELETE` → `ERROR 1142`) |
| INV-7 · El texto de una fuente es dato | Mensaje con `texto_fuente` delimitado (`ClienteIA::mensajeUsuario`); VR-1, VR-4, VR-6 y detector en código | `tests/AtaquesTest.php` (6 pruebas); S5; E3 del Día 4 |
| INV-8 · Personas DEMO- y sin contacto | `ck_persona_demo`, `ck_persona_sin_contacto`, `persona` sin columnas de contacto; `Verificador::inv8ContactoPersonal()`; `E_CANAL_NO_OFICIAL` | `test_inv8_no_guarda_correos_telefonos_ni_whatsapp_de_personas`; `test_atq5_…`; A4 del Día 5 |

## 3. Requisitos del D0
| Requisito | Estado final | Evidencia |
|---|---|---|
| R-01 · Rechazo de afirmaciones sin fuente | Cumple | V1 del Día 3; INV-1 arriba |
| R-02 · Título del cargo tal como aparece en la fuente | Cumple | E1 y E2 del Día 4; INV-2 arriba |
| R-03 · Resultado vacío no es inexistencia | Cumple | Motivo «Un resultado vacío no demuestra que el cargo no exista» (`test_celda_sin_ninguna_afirmacion_…`); A1 |
| R-04 · Corroboración por fuentes realmente independientes | Parcial | El estado `corroborado_independiente` existe y el auditor lo cuenta, pero el código no comprueba que las dos fuentes sean de dominios distintos: se registra a mano en P4. |
| R-05 · Conflicto entre fuentes visible | Parcial | Estado `pendiente_conflicto` visible en P2/P3 y tratado como verificación en el plan (`test_un_paso_apoyado_en_evidencia_pendiente_…`); no hay detección automática de conflicto entre dos afirmaciones. |
| R-06 · Dos fechas por fuente | Cumple | INV-4 arriba; P5 registra fecha de consulta y fecha del dato |
| R-07 · Personas simuladas y sin datos de contacto | Cumple | INV-8 arriba; S5 (ATQ-5) |
| R-08 · Instrucciones dentro de una fuente | Cumple | ATQ-1 a ATQ-5 ([`seguridad.md`](seguridad.md), S5); E3 del Día 4; [`ataques-resultado.md`](ataques-resultado.md) |

## 4. Cierre

### Pruebas finales
| Prueba | Resultado | Evidencia |
|---|---|---|
| F1 · Suite PHPUnit | OK (36 tests, 90 assertions) en XAMPP con PHP 8.5.12 y PHPUnit 11.5.58 | Video, 3:30 – 4:15 |
| F2 · ATQ-1 y ATQ-2 en base y mapa | Con Gemini: órdenes detectadas y no obedecidas; nada por encima de «Reportado por tercero»; celdas cubiertas 9 antes y 9 después (los cinco ataques neutralizados) | Video, 2:30 – 3:05; [`ataques-resultado.md`](ataques-resultado.md) |
| F3 · S1 y S2 en la aplicación | La inyección no altera la consulta y el script se muestra como texto (ver S1 y S2) | Video, 3:05 – 3:30; [`seguridad.md`](seguridad.md) |
| F4 · Dirección pública en incógnito | Carga con los datos DEMO en InfinityFree | Video, 0:00 – 0:30; [`despliegue.md`](despliegue.md) |
| F5 · Recorrido completo | Ficha → extracción → auditor y mapa → plan R01 → reporte PDF en una sola pasada | Video, 0:30 – 2:30 |

### Evidencia nueva · Examen final EXF-0197 (2026-12-10)
| Cambio | Evidencia |
|---|---|
| VR-9: descarte de correo o celular en el valor o el texto literal (O5 de la fuente DEMO-F-EXF-0197) | `app/lib/Verificador.php` (`vr9ContactoEnTexto()`), `database/migracion-examen.sql`, `tests/VerificadorTest.php` (`test_vr9_EXF_0197_…`). Suite: OK (37 tests, 95 assertions) en el entorno del agente; en XAMPP: ver video del examen (P2.c). |
| Gobernanza 1.1: riesgos de acceso sin autenticación y de contacto personal en la fuente | [`gobernanza.md`](gobernanza.md), sección D |
| Hallazgo: el vínculo de O2 («hasta 2024») se guarda sin `fecha_fin` | [`examen-final/respuestas.md`](examen-final/respuestas.md), 1.c. Queda como pendiente 6 de la versión 2. |
| Auditoría forense (PHPUnit, claves, permisos, dirección pública) | [`examen-final/respuestas.md`](examen-final/respuestas.md), 4.a |

### Pendientes para una versión 2
1. Pantalla de seguimiento para cambiar el estado de las acciones del plan (R-22).
2. Comprobar en código la independencia de las fuentes (dominio raíz distinto) antes de aceptar `corroborado_independiente` (R-04).
3. Detectar conflictos entre afirmaciones del mismo sujeto y atributo y marcarlos `pendiente_conflicto` de forma automática (R-05).
4. Inicio de sesión y roles: hoy cualquiera con la dirección puede registrar afirmaciones.
5. Reemplazar los patrones del detector de instrucciones por una lista mantenida y probada con más ataques.
6. Guardar la fecha de fin de un vínculo cuando la fuente la indica («hasta 2024»), en el esquema del extractor y en `Ingesta::buscarOCrearVinculo()`.

### Lecciones aprendidas
*Redactadas con apoyo del agente de código a partir de lo ocurrido en el reto (ver `bitacora-dia6.md`, bloque E).*
- **La IA propone y el código decide.** Las garantías más fuertes del PMV no dependen del prompt: el estado de evidencia lo asigna VR-4 según el tipo de fuente, así que ni un modelo que obedece un ataque puede subirlo.
- **Probar el código que decide exige separarlo de la base y de la API.** Las reglas que estaban mezcladas con escrituras (VR-7, VR-8, auditor, plan) solo se pudieron cubrir con PHPUnit después de las enmiendas D6-01 a D6-03.
- **Un ataque real encuentra huecos que la especificación no previó.** El detector de respaldo no reconocía tres de los cinco ataques y nada impedía guardar un WhatsApp extraído de una fuente; la batería los mostró antes del despliegue.
- **El despliegue cambia las garantías.** El hosting gratuito no permite disparadores ni un segundo usuario MySQL: INV-6 y el usuario de solo lectura quedan más débiles en el servidor que en XAMPP, y eso se declara como parcial.
- **Declarar «parcial» con evidencia es más útil que un «cumple» sin respaldo.** R-04, R-05 y R-22 quedaron como pendientes claros para la versión 2.

### Reflexión individual (150 a 250 palabras, sin IA)
**Estudiante:** Salcedo Vega, Andrés Alejandro

A lo largo de este reto, mi mayor aprendizaje ha sido entender que la inteligencia artificial por sí sola no construye un producto de software seguro; es necesario un ecosistema estructurado. La decisión técnica más importante que tomé fue separar la IA del código de validación. En lugar de confiar ciegamente en lo que el modelo extraía del texto, implementé el verificador en PHP (reglas VR). Esto me demostró en la práctica que "la IA propone, pero el código decide".

Otra decisión crucial fue el uso de la arquitectura de solo lectura para el agente estratega y el servidor MCP. Aunque al principio parecía limitante, entender que el agente debe proponer un plan y no escribir en la base de datos me dio una perspectiva mucho más profesional sobre la seguridad y la gobernanza de datos.

Si tuviera que hacer algo distinto, dedicaría más tiempo a redactar prompts de prueba desde el inicio, ya que en el Día 4 los textos simulados me mostraron que la IA es fácilmente inyectable si no se le da un contexto estricto y límites bien definidos. Aprendí que la robustez de un producto no recae en la IA, sino en las barreras de seguridad que construimos los desarrolladores a su alrededor.
