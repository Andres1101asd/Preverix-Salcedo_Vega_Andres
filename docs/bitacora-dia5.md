# Bitácora del Día 5 · Agentes y orquestación

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto:** auditor de vacíos en código (`app/lib/Auditor.php`), mapa familia × nivel (`app/mapa.php`), agente estratega R01 (`app/agente.php`, `app/lib/AgenteEstratega.php`), validación del plan (`app/lib/ValidadorPlan.php`), Reporte R01 (`app/reporte.php`) y flujo de n8n (`n8n/flujo_auditoria.json`).
**Principio del día:** el agente consulta y propone; la persona confirma; el código escribe.

## A. Ruta elegida: A (agente dentro de la aplicación)
- **Por qué:** la llamada a Gemini del Día 4 (`app/lib/ClienteIA.php`) ya funcionaba en XAMPP, con la clave en `.env` y la alternativa sin cURL. La ruta A deja el chat, las llamadas a herramientas, la validación del plan y el botón «Aceptar plan» en la misma pantalla, lo que facilita mostrar A3 a A5 en un solo video continuo.
- **Cómo consulta:** llamada a funciones de Gemini (`tools.functionDeclarations`). Cada función ejecuta una consulta de solo lectura en PHP (`app/lib/Herramientas.php`) con el usuario `preverix_lector` (permiso `SELECT`) y la sesión en `READ ONLY` (`db_lector()` y `con_solo_lectura()` en `app/lib/db.php`). Un intento de `INSERT` con esa conexión devuelve `ERROR 1142 INSERT command denied`.
- **No responde de memoria:** la primera vuelta de cada pregunta se envía con `functionCallingConfig.mode = ANY`, así el modelo está obligado a llamar al menos una herramienta.
- Las mismas cuatro herramientas están en el servidor MCP (`mcp/servidor.py`: se agregaron `ver_vacios` y `ver_expediente`), por si se usa la ruta B.

## B. Versiones del prompt del agente
| Versión | Archivo | Qué cambió | Por qué |
|---|---|---|---|
| v1 | [`prompts/estratega_v1.md`](../prompts/estratega_v1.md) | Primera versión: uso obligatorio de herramientas, las siete reglas del Documento 5 (4.3) y el formato JSON del plan R01 con cada acción encabezada por su hito. | Cubre A3, A4 y A5. |

**Origen del prompt:** la v1 se redactó con apoyo del agente de código (Claude) a partir de las siete reglas del Documento 5 (4.3) y del formato obligatorio del plan (4.4); el estudiante la revisó y la adoptó como versión del equipo. Si una prueba falla por el prompt, se crea `estratega_v2.md` (sin sobrescribir la v1) y se agrega aquí la fila con la prueba que lo motivó.

## C. Dónde está cada regla
| Regla | Archivo | Función |
|---|---|---|
| Cinco estados de celda | `app/lib/Auditor.php` | `Auditor::estadoCelda()`: no aplica → sin afirmaciones → alguna del cliente o corroborada y vigente con evidencia → todas sugeridas o pendientes → si no, parcial. |
| Motivo y tarea correctiva con las consultas del D0 | `app/lib/Auditor.php` | `Auditor::motivo()`, `Auditor::tarea()` |
| Frase de cierre textual, nunca cobertura total | `app/lib/Auditor.php` | `Auditor::FRASE_CIERRE`, `Auditor::evaluar()` |
| Simulación de A2 sin escribir en la base | `app/lib/Auditor.php` | `Auditor::simularTodoCubierto()` |
| Herramientas de solo lectura | `app/lib/Herramientas.php` | `Herramientas::ejecutar()` |
| Validación del plan R01 | `app/lib/ValidadorPlan.php` | `ValidadorPlan::validar()`: esquema exacto, 5 a 8 pasos, seis hitos, pertinencia alta/media/baja, confianza = estado de evidencia de una afirmación citada (`E_MEZCLA` si es alta/media/baja), citas `AF-n` existentes y no históricas (`E_SIN_CITA`), lo sugerido como verificación, canal oficial citado o cargo existente, sin redes sociales ni correos, lo simulado marcado y la advertencia textual. |
| Aceptación del plan | `app/agente.php` | acción `aceptar`: revalida el plan guardado en el servidor y, en una transacción, inserta `plan_r01` y las acciones con estado `pendiente`. |
| Informe de n8n | `app/api/informe.php` | token `X-Preverix-Token`, 1 a 1000 caracteres, se guarda como dato; `app/informes.php` lo muestra escapado. |

## D. Enmiendas a design.md
Declaradas en [`design.md`, sección 11](../.kiro/specs/preverix-pmv/design.md) y aplicadas con `database/migracion-dia5.sql`.

| Código | Cambio |
|---|---|
| D5-01 | El auditor pasa a ser código sin IA, con cinco estados de celda y la frase de cierre. |
| D5-02 | Contrato del plan R01 del Documento 5 (pertinencia y confianza separadas, citas `AF-n`); tabla `plan_r01` y columnas nuevas en `accion`. |
| D5-03 | Flujo n8n de 5 nodos con `api/auditoria.php` e `api/informe.php`; tabla `informe`. |
| D5-04 | `ver_vacios` y `ver_expediente` en el servidor MCP y en la app (ruta A), con el usuario de solo lectura. |
| D5-05 | Pantallas P6 a P9. |
| D5-06 | Código de cita `AF-n` para las afirmaciones. |

## E. Decisiones sobre n8n
- **Instalación:** n8n en la nube (`app.n8n.cloud`). Desde la nube no se alcanza el `localhost` de XAMPP, así que se expuso Apache con **ngrok** (`ngrok http 80`, plan gratuito) solo durante la prueba. Los nodos 2 y 5 llaman a `https://<subdominio>.ngrok-free.dev/preverix/app/api/...` y envían la cabecera `ngrok-skip-browser-warning` para evitar la página de aviso de ngrok. Si el túnel se reinicia, cambia el subdominio y hay que actualizar la URL de esos dos nodos.
- **Ejecución:** ejecución exitosa en n8n el 2026-12-08 (3:20 p. m., hora de Lima); el nodo 5 recibió `{"ok": true, "informe_id": 2, "caracteres": 736}` y el informe se ve en P9.
- **Cinco nodos:** 1 disparador manual → 2 HTTP GET `api/auditoria.php` → 3 IF `total_vacios > 0` → 4 HTTP a la API de Gemini (resumen de cinco líneas que recibe solo el JSON del auditor, temperatura 0) → 5 HTTP POST `api/informe.php`. La rama «false» del IF va directo al nodo 5 con la frase de cierre, de modo que el caso «sin vacíos detectados» también queda registrado sin agregar un sexto nodo.
- **Gemini por HTTP y no con el nodo nativo:** el nodo HTTP no depende de la versión de n8n y permite enviar la instrucción de sistema y el JSON del auditor como dato.
- **Credenciales:** ambas son *Header Auth* de n8n (`x-goog-api-key` para Gemini y `X-Preverix-Token` para la app). El archivo exportado no contiene el bloque `credentials` ni ninguna clave; se revisó con `grep` antes del commit.
- **Seguridad del endpoint:** `informe.php` exige el token porque con ngrok quedaría público; no recorta en silencio: si el texto supera 1000 caracteres responde 422 (el nodo 5 ya recorta a 1000 antes de enviar).
- **Fuera de alcance:** el flujo no envía correos ni mensajes; solo audita y guarda.

## F. Prompts usados con el agente de código
1. «Construye el Día 5 del reto PREVERIX según el Documento 5, ruta A, sobre el repositorio del Día 4: auditor de vacíos en código, mapa 3×3, herramientas `ver_vacios` y `ver_expediente` (también en `mcp/servidor.py`), panel del agente, plan R01 validado en código con botón Aceptar, Reporte R01 imprimible, endpoints `api/auditoria.php` e `api/informe.php`, flujo n8n exportado sin credenciales, plantillas de pruebas y bitácora.»
2. *[Completar con las instrucciones que diste después, por ejemplo para ajustar el prompt o corregir una prueba.]*
