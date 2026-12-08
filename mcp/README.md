# Servidor MCP de solo lectura · PREVERIX

Expone la base de evidencias a los agentes del Día 5. **No tiene ninguna herramienta de escritura** y se conecta con un usuario de MySQL que solo tiene permiso `SELECT` (nunca `root`). Decisión registrada en [ADR-002](../docs/adr/ADR-002-mcp-solo-lectura.md).

| Herramienta | Recibe | Devuelve |
|---|---|---|
| `buscar_cargos` | `familia` (código o palabra del título, p. ej. `contratos`), `nivel`, `solo_sin_titular` | Cargos con título original, idioma, traducción, familia, nivel, sede, titulares y estado de evidencia y vigencia. |
| `ver_afirmaciones` | `codigo` de un cargo (`DEMO-C11`) o de una persona (`DEMO-009`), `incluir_historico` | Afirmaciones con estado, vigencia, fuente (código, título y tipo), fecha del dato, fecha de consulta y fecha de registro. |

Defensa en dos capas: el usuario `preverix_lector` solo tiene `GRANT SELECT`, y además cada conexión abre la sesión con `SET SESSION TRANSACTION READ ONLY`. El servidor se niega a arrancar si `MCP_DB_USER=root`.

## Instalación (Windows · XAMPP)
1. **Usuario de solo lectura.** En phpMyAdmin → pestaña SQL, pega `database/usuario-mcp.sql` cambiando `CAMBIA_ESTA_CLAVE` por una clave tuya y ejecútalo. Debe mostrar solo `GRANT SELECT ON preverix.*`.
2. **Credenciales.** Copia `.env.example` como `.env` en la raíz del repositorio y completa `MCP_DB_PASS` con esa clave. `.env` no se sube.
3. **Entorno de Python** (desde la raíz del repositorio):
   ```powershell
   py -m venv mcp\.venv
   mcp\.venv\Scripts\pip install -r mcp\requirements.txt
   ```
4. **Cliente.** Abre la carpeta del repositorio en Visual Studio Code. El archivo `.vscode/mcp.json` ya declara el servidor `preverix`. Abre `.vscode/mcp.json` y pulsa **Start** sobre el servidor (o *MCP: List Servers → preverix → Start Server*). En el chat de Copilot, modo **Agent**, aparecen las herramientas `buscar_cargos` y `ver_afirmaciones`.

## Prueba E5
1. En el chat de VS Code (modo Agent): *«¿Qué cargos de la familia contratos no tienen titular? Usa el servidor preverix.»* Se ve la llamada a `buscar_cargos` con `familia: "contratos"` y `solo_sin_titular: true`, y su respuesta (DEMO-C09 · Especialista en Contratos de Proyectos).
2. INSERT con el usuario del servidor:
   ```powershell
   mcp\.venv\Scripts\python mcp\probar_escritura.py
   ```
   Resultado esperado: `1142: INSERT command denied to user 'preverix_lector'@'localhost' for table preverix.persona`.
   Alternativa: `C:\xampp\mysql\bin\mysql.exe -u preverix_lector -p preverix` y escribir el `INSERT`.

## Día 5 · herramientas nuevas
- `ver_vacios()`: resultado del auditor de vacíos (mismas reglas que `app/lib/Auditor.php`, en código y sin IA).
- `ver_expediente()`: ficha del caso, canales oficiales registrados y las seis acciones R01 con su estado.
- `ver_afirmaciones()` devuelve ahora el código de cita `AF-n` de cada afirmación.

En la ruta A el agente de la aplicación PHP usa estas mismas cuatro herramientas (`app/lib/Herramientas.php`) con el mismo usuario `preverix_lector`.
