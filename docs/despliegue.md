# Despliegue · Día 6

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)

| Dato | Valor |
|---|---|
| Dirección pública | https://preverix-salcedo.free.nf/app/ficha.php (la raíz https://preverix-salcedo.free.nf/ redirige ahí) |
| Opción elegida | Opción 1: hosting gratuito InfinityFree (cuenta nueva solo para PREVERIX) |
| Base de datos | `if0_43659045_preverix` en `sql208.infinityfree.com`: DEMO del Día 3 con las migraciones de los Días 4, 5 y 6 (`database/despliegue-sin-disparadores.sql`) |
| Usuario de la base | `if0_43659045` (creado por el panel; no es root). `config.php` con `'entorno' => 'produccion'` |
| Fecha y hora de la prueba | 2026-12-09, ≈ 9:25 p. m. (hora de Lima): las nueve pantallas responden 200 sin errores de PHP ni de base |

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
| phpMyAdmin rechazó `CREATE TRIGGER` (#1142): el hosting no da ese permiso. | Se importó `database/despliegue-sin-disparadores.sql`. En el servidor INV-6 queda en la aplicación (P4 inserta versiones nuevas), no en la base. |
| El hosting da un solo usuario MySQL. | Las herramientas del agente usan ese usuario con la sesión en `READ ONLY` (`db_lector()`): S4 queda **parcial** en el servidor. |
| El administrador de archivos no deja subir un archivo llamado `.env`. | El estudiante creó `.env` a mano en `htdocs` con su clave; nunca pasó por el repositorio. |
| El subdominio nuevo tardó unos minutos en resolver (DNS). | Se esperó a que propagara. |

## Comprobaciones de seguridad del despliegue
- [x] La app no usa root (S4): `config.php` con `'entorno' => 'produccion'`.
- [x] `https://…/.env` y `https://…/prompts/estratega_v1.md` responden 403.
- [x] La clave de API está solo en el `.env` del servidor, fuera del repositorio.
- [x] Con la base apagada o una clave errónea, la pantalla no muestra rutas ni usuarios (S6).
