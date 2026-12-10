# Despliegue · Día 6

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)

| Dato | Valor |
|---|---|
| Dirección pública | *(completar: https://…/app/ficha.php)* |
| Opción elegida | *(Opción 1: hosting gratuito ___ · u Opción 2: XAMPP local + ngrok)* |
| Base de datos | DEMO del Día 3 con las migraciones de los Días 4, 5 y 6 (`database/despliegue.sql`) |
| Usuario de la base | *(completar: el que creó el panel, por ejemplo `if0_…`; nunca root)* |
| Fecha y hora de la prueba en incógnito (F4) | *(completar)* |

## Qué queda en la nube y qué queda local
| Pieza | Dónde | Por qué |
|---|---|---|
| Aplicación PHP (P1 a P9) y base DEMO | Dirección pública | Es lo que se demuestra (F4 y F5). |
| Extractor y agente (llamadas a Gemini) | Dirección pública, con la clave en `.env` del servidor | La clave nunca está en el repositorio. |
| Servidor MCP (`mcp/servidor.py`) | Local (Visual Studio Code) | Es un proceso por stdio del editor; el agente de la app (ruta A) no lo necesita. |
| Flujo n8n | Local / n8n en la nube apuntando a la app | Se declara según el Documento 6, sección 7. Si se usa, cambiar la URL de los nodos 2 y 5 a la dirección pública. |

## Pasos · Opción 1 (hosting gratuito con PHP y MySQL)
1. Crear la cuenta y el sitio en el panel del hosting. Anotar el subdominio.
2. Panel → **MySQL Databases** → crear la base. El panel muestra nombre de base, usuario, contraseña y servidor (*host*): copiarlos.
3. phpMyAdmin del hosting → seleccionar esa base → **Importar** → `database/despliegue.sql` (un solo archivo; no trae `CREATE DATABASE` ni `USE`, así funciona con el nombre que puso el hosting). Se genera con `php database/armar-despliegue.php`. Si el hosting rechaza `CREATE TRIGGER`, importar en su lugar `database/despliegue-sin-disparadores.sql` y declararlo aquí: INV-6 queda solo en la aplicación y en los permisos del usuario.
4. Subir por el administrador de archivos o FTP a `htdocs/` las carpetas `app/`, `prompts/` y el archivo `.htaccess`. No subir `.git/`, `tests/`, `mcp/` ni `n8n/`.
5. En el servidor, crear `app/config.php` (copia de `config.example.php`) con los datos del paso 2 y `'entorno' => 'produccion'`. Con `produccion`, la app se niega a conectarse como root.
6. En el servidor, crear `.env` en la raíz con `GEMINI_API_KEY`, `MCP_DB_HOST`, `MCP_DB_NAME`, `MCP_DB_USER` y `MCP_DB_PASS`.
   - Si el hosting deja crear un segundo usuario solo con `SELECT`, usarlo para `MCP_DB_*` (igual que `preverix_lector`).
   - Si el hosting da **un solo usuario**, las herramientas del agente usan ese usuario, pero la sesión se abre en modo `READ ONLY` (`db_lector()`), así que tampoco pueden escribir. Esto se declara como **parcial** en S4.
7. Abrir la dirección en una ventana de incógnito (F4) y recorrer P1 → P5 → P6 → P7 → P8 (F5).

## Pasos · Opción 2 (contingencia: XAMPP local + ngrok)
1. XAMPP encendido, base importada como en los días anteriores. En `app/config.php` usar el usuario de `database/usuario-app.sql` (no root) y `'entorno' => 'produccion'`.
2. `ngrok http 80` (la misma cuenta del Día 5). La dirección es `https://<subdominio>.ngrok-free.dev/preverix/app/ficha.php`.
3. Abrirla desde el celular o en incógnito. La primera vez ngrok muestra una página de aviso: pulsar «Visit Site».
4. La dirección cambia cada vez que se reinicia ngrok: anotar la que se usó en el video. Según la rúbrica, esta opción vale 2 de 3 puntos.

## Problemas encontrados
| Problema | Qué se hizo |
|---|---|
| *(completar)* | *(completar)* |

## Comprobaciones de seguridad del despliegue
- [ ] La app no usa root (S4): `config.php` con `'entorno' => 'produccion'`.
- [ ] `https://…/.env` y `https://…/prompts/estratega_v1.md` responden 403.
- [ ] La clave de API está solo en el `.env` del servidor, fuera del repositorio.
- [ ] Con la base apagada o una clave errónea, la pantalla no muestra rutas ni usuarios (S6).
