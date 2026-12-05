# PREVERIX · Especificación del PMV (Día 2)

**Equipo:** trabajo individual  
**Integrante:** Salcedo Vega, Andrés Alejandro  
**Curso:** Inteligencia Artificial · Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo 2026-II  
**Docente:** Dra. Amanda Durán Carhuamaca

## Descripción del PMV
PREVERIX es un motor de inteligencia comercial B2B para un proveedor de rejillas, plataformas y tuberías de FRP/PRFV que nunca le ha vendido a Minera Las Bambas.
Convierte la oferta y el cliente en un expediente vivo: cargos, personas simuladas, vínculos, fuentes y afirmaciones como entidades separadas.
Cada dato muestra su estado de evidencia, su vigencia, su fuente y sus dos fechas; una afirmación sin fuente no se guarda.
Un extractor con Gemini convierte textos de fuentes en afirmaciones JSON, y un auditor declara los vacíos de la matriz de investigación.
Un agente estratega, con acceso de solo lectura vía MCP y orquestado con n8n, propone el plan R01 hacia la primera RFQ por vía oficial.

## Documentos del repositorio
| Documento | Contenido |
|---|---|
| [.kiro/steering/product.md](.kiro/steering/product.md) | Qué es PREVERIX, usuario, seis componentes y lo que queda fuera |
| [.kiro/steering/tech.md](.kiro/steering/tech.md) | Stack obligatorio |
| [.kiro/steering/structure.md](.kiro/steering/structure.md) | Carpetas y convenciones de nombres |
| [.kiro/steering/reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Seis reglas, regla de datos y ocho invariantes |
| [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) | 22 requisitos con historias de usuario y criterios EARS |
| [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) | C4, modelo de datos, contratos de IA y pantallas |
| [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Tareas de implementación (insumo del Día 3) |
| [docs/D0.pdf](docs/D0.pdf) | D0 del Día 1, versión corregida |
| [docs/validacion.md](docs/validacion.md) | Trazabilidad, correcciones a Kiro y registro de uso de IA |
| [docs/adr/ADR-001-donde-se-cumple-inv1.md](docs/adr/ADR-001-donde-se-cumple-inv1.md) | Dónde se hace cumplir INV-1 |
| [docs/adr/ADR-002-mcp-solo-lectura.md](docs/adr/ADR-002-mcp-solo-lectura.md) | Por qué el servidor MCP es de solo lectura |

## Seguridad
El repositorio no contiene claves de API. El archivo `.env` está excluido en `.gitignore`.
