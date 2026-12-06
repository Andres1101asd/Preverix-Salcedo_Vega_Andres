---
inclusion: always
---
# Estructura y convenciones

## Carpetas del proyecto
```
preverix-equipoN/
├─ README.md
├─ .gitignore
├─ .env.example              # variables sin valores reales
├─ .kiro/
│  ├─ steering/              # product, tech, structure, reglas-preverix
│  └─ specs/preverix-pmv/    # requirements, design, tasks
├─ docs/
│  ├─ D0.pdf
│  ├─ validacion.md
│  └─ adr/                   # ADR-00N-tema.md
├─ database/
│  ├─ schema.sql             # tablas, restricciones y disparadores
│  └─ seed.sql               # datos semilla (organización real + registros DEMO-)
├─ app/                      # aplicación PHP (raíz servida por XAMPP)
│  ├─ index.php
│  ├─ config.example.php     # plantilla de credenciales (config.php no se sube)
│  ├─ lib/                   # conexión PDO, catálogos, validador
│  ├─ modelos/               # una clase por entidad
│  ├─ servicios/             # validaciones de invariantes, cliente Gemini
│  ├─ paginas/               # una vista por pantalla
│  ├─ api/                   # endpoints JSON que usa n8n
│  └─ assets/                # css/, js/
├─ ia/
│  ├─ prompts/               # instrucciones de extractor, auditor y estratega
│  └─ esquemas/              # JSON Schema de entrada y salida
├─ mcp/                      # servidor MCP en Python (solo lectura)
│  └─ server.py
├─ n8n/                      # flujos exportados en .json
└─ pruebas/                  # casos de prueba de criterios de aceptación
```

## Convenciones de nombres
| Elemento | Convención | Ejemplo |
|---|---|---|
| Archivos PHP de clase | PascalCase | `Afirmacion.php`, `ClienteGemini.php` |
| Archivos de página y script | snake_case | `ficha_expediente.php`, `directorio.js` |
| Archivos de documentación | minúsculas con guiones | `reglas-preverix.md` |
| ADR | `ADR-00N-tema-con-guiones.md` | `ADR-001-donde-se-cumple-inv1.md` |
| Tablas | snake_case, en singular y en español, sin tildes | `afirmacion`, `celda_matriz` |
| Clave primaria | `id` (entero autoincremental) | `afirmacion.id` |
| Clave foránea | `<tabla>_id` | `fuente_id`, `cargo_id` |
| Campos | snake_case en español, sin tildes ni ñ | `fecha_consulta`, `titulo_original` |
| Campos booleanos | prefijo `es_` | `es_historico`, `es_simulada` |
| Campos de fecha | prefijo `fecha_` | `fecha_dato`, `fecha_inicio` |
| Enumerados | valores en snake_case | `corroborado_independiente`, `vigencia_pendiente` |
| Identificador de persona simulada | `DEMO-` + 3 dígitos | `DEMO-001` |
| Códigos de error | `E_` + mayúsculas | `E_SIN_FUENTE`, `E_DATO_PERSONAL` |
| Requisitos | `R-NN` | `R-01` |
| Invariantes | `INV-N` | `INV-7` |
| Endpoints | `/api/<recurso>.php` | `/api/afirmaciones.php` |
| Herramientas MCP | verbo_sustantivo en snake_case | `listar_cargos`, `obtener_expediente` |
