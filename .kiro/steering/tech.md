---
inclusion: always
---
# Stack técnico obligatorio

Este stack está fijado por el reto (Documento 2, sección 3.1) y **no se negocia**. No propongas React, Vue, Angular, Laravel, Node.js, Express, PostgreSQL, MongoDB, Docker, Firebase ni ninguna otra tecnología distinta de las de esta tabla.

| Capa | Tecnología | Notas de uso |
|---|---|---|
| Aplicación web | PHP 8 y MySQL 8 (MariaDB de XAMPP) sobre XAMPP; HTML, CSS y JavaScript **sin frameworks** | PHP nativo con PDO y sentencias preparadas. JavaScript nativo (`fetch`). CSS propio, sin Bootstrap ni Tailwind. |
| Inteligencia artificial | API de Gemini con **salida estructurada en JSON** | Se usa `responseMimeType: "application/json"` y `responseSchema`. La llamada se hace desde PHP con cURL. La clave se lee de `.env` (`GEMINI_API_KEY`). |
| Acceso del agente a los datos | Servidor MCP en **Python**, de **solo lectura** | Se conecta a MySQL con un usuario que solo tiene permiso `SELECT`. Expone herramientas de consulta, nunca de escritura. |
| Orquestación | **n8n** | Orquesta el auditor y el agente estratega. Llama a la app PHP por HTTP y al servidor MCP. |
| Versiones y diagramas | **GitHub**; diagramas en **Mermaid** dentro de los `.md` | Nunca se pegan diagramas como imagen. |

## Reglas técnicas
- Ninguna clave de API se sube al repositorio. `.env` está en `.gitignore`; se versiona solo `.env.example`.
- Toda escritura en la base pasa por la aplicación PHP, que valida los invariantes antes de insertar; la base también los refuerza con `NOT NULL`, `CHECK`, `FOREIGN KEY` y disparadores (ver ADR-001).
- Codificación `utf8mb4` en toda la base, para conservar títulos de cargos tal como aparecen en la fuente.
- Fechas en formato ISO `YYYY-MM-DD`.
- Los JSON de entrada y salida de los componentes de IA se validan contra su esquema antes de usarse; un JSON inválido se rechaza y se registra.
- Un solo modelo de Gemini en llamadas separadas para extractor, auditor y estratega (ver ADR-002).
