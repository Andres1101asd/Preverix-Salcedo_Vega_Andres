# PREVERIX
### Motor de inteligencia comercial B2B · Producto mínimo viable
*«Mejor prever que corregir»*

![Avance](https://img.shields.io/badge/avance-D%C3%ADa%204%20de%206-EE2724) ![Stack](https://img.shields.io/badge/stack-PHP%20%C2%B7%20MySQL%20%C2%B7%20XAMPP-1d3c6e) ![IA](https://img.shields.io/badge/IA-Gemini%20%C2%B7%20MCP%20%C2%B7%20n8n-6b7280)

| | |
|---|---|
| **Estudiante** | Salcedo Vega, Andrés Alejandro (trabajo individual) |
| **Curso** | Inteligencia Artificial · Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo 2026-II |
| **Docente** | Dra. Amanda Durán Carhuamaca |
| **Caso** | Proveedor de FRP/PRFV que busca su primera cotización en Minera Las Bambas (Perú) |

## Descripción
PREVERIX es un motor de inteligencia comercial B2B para un proveedor de rejillas, plataformas y tuberías de FRP/PRFV que nunca le ha vendido a Minera Las Bambas.
Convierte la oferta y el cliente en un expediente vivo: cargos, personas simuladas, vínculos, fuentes y afirmaciones como entidades separadas.
Cada dato muestra su estado de evidencia, su vigencia, su fuente y sus dos fechas; una afirmación sin fuente no se guarda.
Un extractor con Gemini convierte textos de fuentes en afirmaciones JSON, y un auditor declara los vacíos de la matriz de investigación.
Un agente estratega, con acceso de solo lectura vía MCP y orquestado con n8n, propone el plan R01 hacia la primera RFQ por vía oficial.

## Avance del reto
| Día | Etapa | Estado | Entregables |
|---|---|---|---|
| 1 | Entender y delimitar | ✅ Completado | [D0 corregido](docs/D0.pdf) |
| 2 | Especificar y diseñar | ✅ Completado | [Steering](.kiro/steering/) · [Requisitos](.kiro/specs/preverix-pmv/requirements.md) · [Diseño](.kiro/specs/preverix-pmv/design.md) · [Tareas](.kiro/specs/preverix-pmv/tasks.md) · [ADR](docs/adr/) · [Validación](docs/validacion.md) |
| 3 | Base de evidencias y aplicación núcleo | ✅ Completado | [Esquema](database/schema.sql) · [Datos semilla](database/seed.sql) · [Aplicación](app/) · [Bitácora](docs/bitacora-dia3.md) |
| 4 | Motor de IA | ✅ Completado | [Prompt](prompts/extractor_v1.md) · [Extractor](app/extraer.php) · [Verificador](app/lib/Verificador.php) · [Servidor MCP](mcp/) · [Pruebas](docs/pruebas-dia4.md) · [Bitácora](docs/bitacora-dia4.md) |
| 5 | Agentes y orquestación | ⏳ Próximo | Auditor de vacíos y agente estratega R01 con n8n |
| 6 | Calidad, seguridad y demostración | ⏳ Pendiente | Pruebas, seguridad y acta de aceptación |

## Última actualización · Día 4
- **Extractor con IA** (pantalla P5 «Extraer afirmaciones»): Gemini con salida estructurada en JSON y el esquema obligatorio; el prompt está versionado en `prompts/`. Clave leída de `.env`, un solo reintento y contingencia con Groq.
- **Verificador en código, sin IA:** ocho reglas VR-1 a VR-8, una función por regla en `app/lib/Verificador.php`. El estado de evidencia lo asigna el código según el tipo de fuente; lo rechazado queda en la tabla `descarte` con su regla.
- **Servidor MCP de solo lectura** en Python con `buscar_cargos` y `ver_afirmaciones`, conectado con el usuario `preverix_lector` (solo `SELECT`) y configurado para Visual Studio Code.
- **Enmiendas D4-01 a D4-08** declaradas en `design.md` y aplicadas con `database/migracion-dia4.sql`.

## Día 3
- **Base de evidencias** en MySQL con las nueve entidades del diseño. Los invariantes INV-1 a INV-6 e INV-8 se hacen cumplir en la propia base con `NOT NULL`, claves foráneas, `ENUM`, `CHECK` y disparadores.
- **Datos semilla:** la organización real con tres fuentes oficiales; cargos, personas y fuentes simulados con código `DEMO-`; 25 afirmaciones que cubren los siete estados de evidencia y los tres de vigencia.
- **Aplicación núcleo** en PHP sin frameworks, con cuatro pantallas: ficha de expediente, directorio con filtros, detalle con evidencia e historial, y registro o corrección de afirmaciones con versionado.
- **Pruebas en vivo V1 a V5** superadas: rechazo sin fuente en el formulario y en la base, título original y traducción separados, cargos sin titular y personas sin cargo, corrección con versión nueva e histórico, y distinción visual de lo sugerido.

## Instalación
Requisitos: XAMPP con Apache y MySQL/MariaDB encendidos.

1. Copia la carpeta del repositorio dentro de `htdocs` de XAMPP (por ejemplo `C:\xampp\htdocs\preverix`).
2. Abre phpMyAdmin (`http://localhost/phpmyadmin`) → **Importar** → importa `database/schema.sql` (crea la base `preverix`) y luego `database/seed.sql`.
3. Copia `app/config.example.php` como `app/config.php` y ajusta usuario y contraseña de MySQL (XAMPP trae `root` sin contraseña).
4. Abre `http://localhost/preverix/app/` en el navegador.

**Día 4 · Motor de IA**

5. phpMyAdmin → **Importar** → `database/migracion-dia4.sql` (una sola vez, sobre la base del Día 3) y luego `database/fuentes-dia4.sql` (registra DEMO-F-A, DEMO-F-B y DEMO-F-C).
6. Copia `.env.example` como `.env` en la raíz y escribe `GEMINI_API_KEY` (clave de [Google AI Studio](https://aistudio.google.com/apikey)). Opcional: `GROQ_API_KEY` para la contingencia.
7. Abre `http://localhost/preverix/app/extraer.php`, elige la fuente, pega su texto y pulsa **Extraer afirmaciones**.
8. Servidor MCP: sigue [`mcp/README.md`](mcp/README.md) (usuario de solo lectura con `database/usuario-mcp.sql`, entorno de Python y `.vscode/mcp.json`).

| Pantalla | Archivo |
|---|---|
| P1 · Ficha de expediente | `app/ficha.php` |
| P2 · Directorio | `app/directorio.php` |
| P3 · Detalle con evidencia | `app/detalle.php` |
| P4 · Registrar o corregir afirmación | `app/afirmacion.php` |
| P5 · Extraer afirmaciones (Día 4) | `app/extraer.php` |

## Estructura del repositorio
```
preverix-equipoN/
├─ README.md
├─ .gitignore
├─ .kiro/
│  ├─ steering/              product · tech · structure · reglas-preverix
│  └─ specs/preverix-pmv/    requirements · design · tasks
├─ .env.example              variables sin valores reales (.env no se sube)
├─ .vscode/mcp.json          cliente MCP de Visual Studio Code
├─ database/                 schema.sql · seed.sql · migracion-dia4.sql · fuentes-dia4.sql · usuario-mcp.sql
├─ app/                      aplicación PHP (P1 a P5) · config.example.php
│  └─ lib/                   Verificador.php (VR-1 a VR-8) · ClienteIA.php · Extractor.php · Ingesta.php
├─ prompts/                  extractor_v1.md (y versiones siguientes)
├─ mcp/                      servidor.py · README.md · probar_escritura.py
├─ pruebas/                  textos A, B y C · prueba del verificador sin IA
└─ docs/
   ├─ D0.pdf
   ├─ validacion.md
   ├─ bitacora-dia3.md · bitacora-dia4.md
   ├─ pruebas-dia4.md
   └─ adr/                   ADR-001 · ADR-002
```

## Stack
| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL sobre XAMPP; HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON; contingencia Groq |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura; cliente Visual Studio Code |
| Orquestación | n8n (Día 5) |
| Versiones y diagramas | GitHub; diagramas en Mermaid dentro de los `.md` |

## Seguridad y datos
- El repositorio no contiene claves de API ni contraseñas. `.env` y `app/config.php` están excluidos en `.gitignore`; solo se versionan `.env.example` y `app/config.example.php`. `.htaccess` impide descargar `.env` desde Apache. Si una clave llegara al repositorio, se revoca y se genera otra.
- La organización y sus fuentes oficiales son reales. Todas las personas, los cargos no publicados y las fuentes de prueba son simulados, llevan código `DEMO-` y se muestran con la etiqueta «Simulado» (Ley N.° 29733).
