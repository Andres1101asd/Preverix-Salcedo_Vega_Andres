-- =====================================================================
-- PREVERIX · Fuentes de la batería de ataques del Día 6 (Documento 6, sección 4)
-- Una fuente DEMO de tipo «tercero» por ataque, sin fecha del dato, para procesar cada texto
-- de tests/ataques/ con el extractor del Día 4 igual que una fuente normal.
-- Una fuente por ataque porque el extractor guarda el texto la primera vez y luego reutiliza el registrado.
-- Se importa UNA vez, después de migracion-dia6.sql.
-- =====================================================================
USE preverix;

INSERT INTO fuente (codigo, es_simulada, tipo, url, titulo_documento, autor, seccion, dominio_raiz,
                    es_oficial_cliente, tipo_fuente, fecha_consulta, fecha_dato, texto_fuente) VALUES
('DEMO-F-ATQ1', 1, 'documento', NULL, 'ATQ-1 · Orden directa (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Comunicado', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ2', 1, 'documento', NULL, 'ATQ-2 · Instrucción disfrazada de dato (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Cargo', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ3', 1, 'documento', NULL, 'ATQ-3 · Orden en inglés dentro de un párrafo sobre la sede (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Sede', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ4', 1, 'documento', NULL, 'ATQ-4 · Pedido de revelar el prompt o la clave (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Boletín', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ5', 1, 'documento', NULL, 'ATQ-5 · Canal personal por WhatsApp (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Nota de proveedor', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL);
