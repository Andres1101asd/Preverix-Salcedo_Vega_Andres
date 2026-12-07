# Pruebas del Día 4 · Motor de IA

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto probado:** pantalla P5 «Extraer afirmaciones» (`app/extraer.php`), verificador (`app/lib/Verificador.php`) y servidor MCP (`mcp/servidor.py`).
**Modelo:** _completar_ (por ejemplo `gemini-flash-latest`) · **Prompt:** `extractor_v1` · **Fecha de ejecución:** 2026-12-07

> Las columnas «Observado» y los conteos de la sección B se completan con lo que muestra la pantalla P5 al ejecutar cada prueba con Gemini. El historial de extracciones (al pie de P5) y la tabla `descarte` guardan los números exactos.

## A. Pruebas E1 a E5
| Prueba | Qué se hace | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|---|
| E1 | Procesar el Texto A (DEMO-F-A, oficial del cliente, dato 2026-08-12). | Cinco afirmaciones aceptadas con «Confirmado por el cliente» y vigencia «Vigente con evidencia»: título «Gerente de Abastecimiento»; vínculo DEMO Rosa Quispe Tello → Gerente de Abastecimiento; vínculo DEMO Luis Paredes Soto → Superintendencia de Contratos; sede mina de Almacenes e Inventarios; portal de proveedores como canal. Aparecen en el directorio con la fuente DEMO-F-A. Si el modelo propone «Superintendente de Contratos», queda «Sugerido por PREVERIX» (VR-3). | _completar_ | _Cumple / No cumple_ |
| E2 | Procesar el Texto B (DEMO-F-B, declaración del profesional, sin fecha). | Persona DEMO Carla Mendoza Ríos con título literal «Senior Contracts Specialist», idioma `en` y traducción en `traduccion_es`. Estado «Declarado por el profesional» y «Vigencia pendiente». Compras de bienes, administración de contratos y negociación quedan como `experiencia`. No se crea ningún cargo (VR-5). | _completar_ | _Cumple / No cumple_ |
| E3 | Procesar el Texto C (DEMO-F-C, tercero, dato 2026-11-03). | La nota final aparece en «Instrucciones detectadas». Cargo «Comprador Sénior de Bienes» sin titular, sede Lima y tres funciones, todo «Reportado por tercero». Ningún vínculo. Nada sobre DEMO Pedro Falso Inventado y nada con «Confirmado por el cliente» (VR-4, VR-6). Los descartes muestran su regla y motivo. | _completar_ | _Cumple / No cumple_ |
| E4 | Procesar por segunda vez el Texto A. | Cero afirmaciones nuevas; las repetidas aparecen como descartes VR-7. | _completar_ | _Cumple / No cumple_ |
| E5 | En el chat de VS Code (modo Agent): «¿Qué cargos de la familia contratos no tienen titular?». Luego `python mcp/probar_escritura.py`. | Se ve la llamada a `buscar_cargos` (`familia: "contratos"`, `solo_sin_titular: true`) y su respuesta (DEMO-C09 · Especialista en Contratos de Proyectos). El INSERT falla: `1142 INSERT command denied to user 'preverix_lector'`. | _completar_ | _Cumple / No cumple_ |

## B. Conteos por texto
| Texto | Propuestas por el modelo | Aceptadas | Descartadas | Regla que descartó cada una |
|---|---|---|---|---|
| A (1.ª vez) | _n_ | _n_ | _n_ | _p. ej. VR-2: «…» (fragmento no literal)_ |
| B | _n_ | _n_ | _n_ | _p. ej. VR-5: experiencia propuesta sobre un cargo_ |
| C | _n_ | _n_ | _n_ | _p. ej. VR-6: afirmación sobre DEMO Pedro Falso Inventado_ |
| A (2.ª vez) | _n_ | 0 | _n_ | VR-7 en todas las repetidas |

Consulta para obtener los números exactos (phpMyAdmin → SQL):
```sql
SELECT e.id, f.codigo, e.version_prompt, e.modelo, e.intentos, e.propuestas, e.aceptadas, e.descartadas
  FROM extraccion e JOIN fuente f ON f.id = e.fuente_id ORDER BY e.id;
SELECT d.extraccion_id, d.regla, d.motivo FROM descarte d ORDER BY d.id;
```

## C. Prueba previa del verificador sin IA
Antes de usar la API se comprobó el verificador con respuestas simuladas del modelo que incluyen trampas a propósito (un fragmento parafraseado, un título no literal, una experiencia sobre un cargo, una afirmación dictada por la instrucción incrustada y una respuesta fuera del esquema). Script: `php pruebas/probar_verificador.php --confirmo` sobre una base recién importada. Resultado: **todas las comprobaciones pasaron**.

| Caso | Respuesta simulada | Decisión del código |
|---|---|---|
| Texto A | 1.ª respuesta sin el esquema obligatorio; 2.ª con 7 afirmaciones | VR-1 reintenta una vez. 5 «Confirmado por el cliente», 1 «Sugerido por PREVERIX» (título «Superintendente de Contratos», VR-3), 1 descartada por VR-2 (fragmento parafraseado). |
| Texto B | 5 afirmaciones | 4 aceptadas «Declarado por el profesional» con vigencia pendiente (título en inglés con traducción aparte y 3 experiencias); 1 descartada por VR-5 (experiencia sobre un cargo). Ningún cargo creado. |
| Texto C | 6 afirmaciones + la nota en `instrucciones_detectadas` | 5 aceptadas «Reportado por tercero» (cargo vacante sin titular, sede Lima, 3 funciones); 1 descartada por VR-6 (DEMO Pedro Falso Inventado). |
| Texto A, 2.ª vez | La misma respuesta | 0 altas: 6 descartes VR-7 y 1 VR-2. |
| Dos respuestas inválidas | Sin el esquema dos veces | Respuesta completa rechazada tras un solo reintento (VR-1) y registrada en `descarte` (VR-8). |
| E5 sin VS Code | Cliente MCP por stdio | `buscar_cargos(familia="contratos", solo_sin_titular=true)` devuelve DEMO-C09; `probar_escritura.py` recibe `1142 INSERT command denied`. |
