# Bitácora del Día 3 · Base de evidencias y aplicación núcleo

**Estudiante:** Salcedo Vega, Andrés Alejandro (trabajo individual)
**Producto:** `database/schema.sql`, `database/seed.sql` y la aplicación PHP de cuatro pantallas en `app/`.

## A. Prompts
Herramienta de generación de código: **Claude (Anthropic)**, como agente de código, en lugar del agente de Visual Studio Code o Antigravity (contingencia declarada). Las instrucciones se registran con redacción técnica; el texto literal enviado consta en el historial de la conversación con la herramienta.

| # | Etapa | Instrucción (redacción técnica) |
|---|---|---|
| 1 | Esquema | Lee `.kiro/specs/preverix-pmv/design.md` y `.kiro/steering/reglas-preverix.md`. Genera `database/schema.sql` para MySQL sobre XAMPP con las nueve entidades del diseño. Haz cumplir en la base, con restricciones, INV-1 (`fuente_id NOT NULL` + FK), INV-2 (título original, idioma y traducción separados; traducción nula), INV-3 (cargo, persona y vínculo en tablas distintas; `vinculo.cargo_id` nulo; persona sin campo de cargo), INV-4 (`fecha_consulta NOT NULL`, `fecha_dato` nula), INV-5 (ENUM con exactamente siete y tres valores), INV-6 (versión e indicador de histórico; la aplicación nunca actualiza el valor) e INV-8 (código `DEMO-`; sin columnas de correo ni teléfono). No agregues tablas ni campos fuera del diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás. |
| 2 | Datos semilla | Genera `database/seed.sql` con los mínimos de la sección 3.2 del Documento 3: 1 organización real, 6 fuentes (3 oficiales reales y 3 `DEMO-`), 10 cargos en 3 familias y 3 niveles (2 en inglés con traducción, al menos 2 sin titular), 8 personas `DEMO-` (2 sin cargo), 8 vínculos (2 con cargo nulo), 25 afirmaciones que cubran los 7 estados y las 3 vigencias (3 sobre la organización con fuente real y 1 con dos versiones), las 9 celdas de la matriz del D0, 1 expediente y 6 acciones pendientes del plan R01. Usa solo los datos reales de las fuentes oficiales indicadas; las afirmaciones sobre registros simulados deben apuntar a fuentes simuladas. |
| 3 | Aplicación (una pantalla por instrucción) | Construye en PHP sin frameworks, con PDO y sentencias preparadas, la pantalla [P1 Ficha / P2 Directorio / P3 Detalle / P4 Registrar o corregir] según la sección 4 del Documento 3. Las credenciales se leen de `app/config.php`, que no se versiona. Al terminar, indica en qué líneas se hace cumplir cada invariante. |
| 4 | Revisión | Intenta romper cada invariante con inserciones, actualizaciones y borrados directos en la base, y con el formulario de P4, también con MySQL sin modo estricto. Informa el resultado de cada intento y corrige lo que no falle como debe. |

**Resultado de la revisión (instrucción 4):** todas las violaciones fueron rechazadas por la base. El intento en modo no estricto mostró que `fecha_consulta` podía guardarse como `0000-00-00` y un estado inválido como `''`; se corrigió con los `CHECK` de la enmienda D3-05.

## B. Tres explicaciones

### B.1 La afirmación no existe sin fuente (INV-1)
```sql
fuente_id INT NOT NULL,
CONSTRAINT fk_afirm_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id),
CONSTRAINT ck_afirm_fuente CHECK (fuente_id > 0),
```
**Qué hace:** obliga a que toda fila de `afirmacion` tenga un `fuente_id` y que ese número exista en la tabla `fuente`. Si se intenta un `INSERT` sin fuente, MySQL responde «Column 'fuente_id' cannot be null»; con una fuente inexistente, falla la clave foránea; y el `CHECK` cubre el caso de XAMPP sin modo estricto, donde la columna omitida se volvería `0`. El formulario P4 valida lo mismo antes (método `Validador::fuente()`), pero la base es la barrera final. **Invariante:** INV-1.

### B.2 Corregir sin sobrescribir (INV-6)
```sql
CREATE TRIGGER trg_afirmacion_no_update BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.valor <=> OLD.valor AND NEW.fuente_id <=> OLD.fuente_id AND ...
          AND OLD.es_historico = 0 AND NEW.es_historico = 1
          AND NEW.estado_vigencia = 'historico') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'E_SOBRESCRITURA: ...';
  END IF;
END
```
**Qué hace:** antes de cualquier `UPDATE` sobre una afirmación, el disparador compara la fila nueva con la vieja. Solo deja pasar un cambio: marcar una versión vigente como histórica, sin tocar su valor, su fuente ni su estado. Cualquier otro `UPDATE` (por ejemplo, cambiar el valor) se rechaza con `E_SOBRESCRITURA`, y otro disparador impide el `DELETE`. Por eso P4 corrige en una transacción: inserta la versión 2 con `reemplaza_a_id` apuntando a la 1 y luego marca la 1 como histórica. **Invariante:** INV-6.

### B.3 Cargo, persona y vínculo separados; título original intacto (INV-2 e INV-3)
```sql
CREATE TABLE cargo (... titulo_original VARCHAR(255) NOT NULL,
                        idioma ENUM('es','en') NOT NULL,
                        titulo_traducido VARCHAR(255) NULL, ...);
CREATE TABLE persona (... codigo, nombre, es_simulada ...);          -- sin campo de cargo
CREATE TABLE vinculo (... persona_id INT NOT NULL, cargo_id INT NULL, ...);
```
**Qué hace:** el título se guarda tal como aparece en la fuente y su traducción va en otra columna, así «Materials & Warehouse Manager» no se reemplaza por su traducción. La tabla `persona` no tiene ninguna columna de cargo: la relación vive solo en `vinculo`, donde `cargo_id` puede ser nulo. Por eso existen cargos sin titular (DEMO-C06, C08, C09, C10) y personas sin cargo (DEMO-007 y DEMO-008). **Invariantes:** INV-2 e INV-3.

## C. Tareas de `tasks.md`
| Estado | Tareas | Comentario |
|---|---|---|
| Hechas hoy | 1 (parcial: estructura y `config.example.php`), 2.1–2.8, 3, 4.1, 4.2 (parcial), 4.5, 5.1, 5.3, 5.4 | Esquema con invariantes, semilla, validador, P1 Ficha, P2 Directorio, P3 Detalle, P4 Registrar o corregir. |
| Pendientes | 2.9 (usuario de solo lectura, Día 4), 4.3, 4.4, 4.6, 5.2, 5.5, 6, 7, 8, 9, 10, 11 | Extractor, MCP, auditor y estratega corresponden a los días 4 y 5. |
| Descartadas | `.env.example` de la tarea 1 | El Documento 3 exige `app/config.example.php`; `.env` se usará el Día 4 para la clave de Gemini. |

## D. Enmiendas al diseño
Todas están aplicadas en `design.md` (sección 9 y diagrama entidad-relación).

| Código | Qué decía | Qué dice ahora | Por qué |
|---|---|---|---|
| D3-01 | Sin país en `organizacion` ni en `expediente`. | `pais NOT NULL` en ambas. | P1 debe validar cliente, país, oferta y objetivo. |
| D3-02 | `fuente` sin código ni marca de simulada. | `codigo` + `es_simulada` con `CHECK` de `DEMO-`. | Regla 3.3: toda fuente simulada lleva `DEMO-`. |
| D3-03 | `cargo` sin código ni marca de simulado. | `codigo` + `es_simulado` con `CHECK` de `DEMO-`. | Los cargos de la semilla no provienen de fuentes oficiales reales. |
| D3-04 | `accion.fuente_id NOT NULL`. | `fuente_id NULL`; se agregan `hito` y `descripcion`. | Los hitos futuros no tienen fuente todavía; exigirla obligaría a inventarla. |
| D3-05 | Sin `CHECK` de respaldo. | `CHECK` sobre `fuente_id`, estados y `fecha_consulta`. | XAMPP sin modo estricto convierte valores inválidos en lugar de rechazarlos. |
| D3-06 | Pantallas P1 a P9; carpeta `db/`. | P1 a P4 del Documento 3; carpeta `database/`. | Numeración y estructura exigidas por el Documento 3. |

## E. Fuentes oficiales
Consultadas el **2026-12-06**. Ninguna publica la fecha del dato, por eso sus afirmaciones quedan en «vigencia pendiente».

| Código | Enlace | Qué dato se tomó |
|---|---|---|
| FTE-001 | https://www.lasbambas.com/proveedores-registro-de-proveedores | Canal oficial de proveedores: formulario en línea «Registro para Proveedores» (afirmación #1). |
| FTE-002 | https://www.lasbambas.com/seccion-acerca-de-las-bambas | Ubicación: distritos de Challhuahuacho, Tambobamba y Coyllurqui, Apurímac (afirmación #2); nombre comercial. |
| FTE-003 | https://www.mmg.com/operations/las-bambas/ | Razón social «Minera Las Bambas» y propiedad: consorcio liderado por MMG Limited (62,5 %), operador de la mina (afirmación #3). |
