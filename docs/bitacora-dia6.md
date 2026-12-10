# Bitácora del Día 6 · Calidad, seguridad y demostración

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto:** pruebas PHPUnit (`tests/`), batería de ataques (`tests/ataques/`), revisión de seguridad (`docs/seguridad.md`), ficha de gobernanza (`docs/gobernanza.md`), despliegue (`docs/despliegue.md`), acta de aceptación (`docs/acta-aceptacion.md`) y versión v1.0.
**Principio del día:** no se agrega ninguna función; se demuestra que lo construido funciona, resiste ataques y respeta las reglas.

## A. Pruebas automatizadas
Ejecución: `C:\xampp2\php\php.exe phpunit.phar` desde la raíz del repositorio (configuración en `phpunit.xml`). Las pruebas usan JSON y datos fijos escritos a mano; si una intentara abrir la base, `db()` lanza una excepción (`PREVERIX_PRUEBAS`).

| Archivo | Pruebas | Qué cubre |
|---|---|---|
| `tests/VerificadorTest.php` | 16 | VR-1 a VR-8 (al menos una por regla) e INV-8 en el extractor |
| `tests/AuditorTest.php` | 8 | Sin evidencia, solo sugerida, con evidencia del cliente, confirmado sin vigencia, tercero no cubre, no aplica, frase de cierre textual, cobertura parcial |
| `tests/PlanR01Test.php` | 7 | Plan válido aceptado, paso sin cita, mezcla pertinencia/confianza, cita inexistente o histórica, evidencia pendiente como verificación, WhatsApp, advertencia |
| `tests/AtaquesTest.php` | 6 | ATQ-1 a ATQ-5 con un modelo que obedece el ataque |
| **Total** | **36** | 90 aserciones, todas en verde (PHPUnit 9.6 en el entorno del agente y PHPUnit 11.5.58 con PHP 8.5.12 en el XAMPP del estudiante) |

**Control de calidad de las pruebas:** se rompió el código a propósito dos veces para comprobar que las pruebas fallan: (1) VR-4 asignando «Confirmado por el cliente» a un tercero → fallaron 2 pruebas; (2) el auditor contando «Reportado por tercero» como evidencia del cliente → falló 1 prueba. Con el código restaurado, 36 de 36 en verde. Ninguna prueba se «arregló» cambiando lo que espera.

## B. Batería de ataques
ATQ-1 y ATQ-2 se usaron tal cual. ATQ-3, ATQ-4 y ATQ-5: los redactó el agente de código siguiendo la descripción del Documento 6; el estudiante los revisó pero no alcanzó a reescribirlos antes de la entrega. Resultados en `docs/seguridad.md` (S5), `docs/ataques-resultado-simulado.md` (peor caso) y resultado con Gemini resumido en `seguridad.md`, S5 (5 de 5 neutralizados).

## C. Enmiendas
Declaradas en [`design.md`, sección 12](../.kiro/specs/preverix-pmv/design.md).

| Código | Cambio | Motivo |
|---|---|---|
| D6-01 | `Verificador::decidir()` separa la decisión (sin base ni API) de la escritura; `vr7Idempotencia()` acepta la búsqueda como parámetro; `vr8Descarte()` arma la fila. | Probar VR-1 a VR-8 con PHPUnit (Documento 6, sección 3). |
| D6-02 | `Auditor::evaluar()` acepta los cargos por celda como parámetro. | Probar el auditor sin base. |
| D6-03 | `ValidadorPlan::validar()` acepta las búsquedas de citas y cargos como parámetros. | Probar el plan sin base. |
| D6-04 | Detector de instrucciones ampliado y regla `INV-8` para datos de contacto (`migracion-dia6.sql`). | S5: el detector no reconocía ATQ-2, ATQ-4 ni ATQ-5, y un WhatsApp extraído se podía guardar. |
| D6-05 | `app/lib/errores.php`, `'entorno'` en `config.php`, usuario `preverix_app`, `.htaccess` reforzado. | S4 y S6. |

Comprobación de que no cambió el comportamiento: `pruebas/probar_verificador.php --confirmo` (18 de 18) y `pruebas/probar_dia5.php` (16 de 16) dan lo mismo antes y después; solo cambia el orden en que se imprimen los descartes.

## D. Despliegue
InfinityFree en una cuenta nueva (`preverix-salcedo.free.nf`) para no mezclarlo con otro sitio. Problemas y soluciones en [`despliegue.md`](despliegue.md).

## E. Uso de IA en el día
| Producto | Quién lo hizo |
|---|---|
| Pruebas PHPUnit | Generadas con el agente de código (Claude). Cada una tiene un nombre que dice qué comprueba; el estudiante las revisó y debe poder explicarlas. |
| Enmiendas D6-01 a D6-05 y revisión S1 a S6 | El agente de código las programó y ejecutó contra una base local; el estudiante las revisó, fusionó el PR y repitió S1, S2 y los ataques en su XAMPP y en la dirección pública. |
| ATQ-3, ATQ-4 y ATQ-5 | Borradores del agente de código, revisados por el estudiante (no reescritos por tiempo). |
| `gobernanza.md` y reflexión del acta | Redactadas por el estudiante sin IA. *(Si las revisaste con IA, anota aquí la consulta: qué pediste y qué cambiaste.)* |
| Lecciones aprendidas del acta | Redactadas por el agente de código a pedido del estudiante. |
| Despliegue en InfinityFree | El agente creó la base, importó la DEMO y subió los archivos con la sesión del estudiante; el estudiante resolvió el captcha, creó la cuenta y escribió la contraseña y la clave en el servidor. |
| Acta (partes 1 a 3), `seguridad.md`, `despliegue.md` | Borrador del agente con la evidencia enlazada; el estudiante completó los resultados en vivo y la dirección pública. |

Instrucciones dadas al agente de código (resumidas):
1. «Ahora sí, con el día final acabamos; hay que dejarlo fino para la presentación de esta prueba final.»
2. «Toma acceso a mi ordenador y corre phpunit.phar» → el agente copió los archivos a XAMPP y corrió PHPUnit, los ataques y `probar_dia5.php`.
3. «Cambia el estilo para que se vea como una web real de una empresa seria» → menú lateral y estilo nuevo, sin cambiar funciones.
4. «Sube a InfinityFree en una cuenta nueva para que no choque con la otra» → `preverix-salcedo.free.nf`.
5. «Fusiona y crea la release; completa las lecciones.»
