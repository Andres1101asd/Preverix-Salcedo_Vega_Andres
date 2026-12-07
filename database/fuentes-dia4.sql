-- =====================================================================
-- PREVERIX · Fuentes de prueba del Día 4 (Documento 4, sección 6)
-- Paso 1 de la secuencia: registrar las tres fuentes ANTES de extraer.
-- Equivale a registrarlas desde la pantalla «Extraer afirmaciones».
-- Los tres textos son simulados: código DEMO-, es_simulada = 1.
-- El texto se deja vacío: se pega tal cual en el extractor.
-- =====================================================================
USE preverix;

INSERT INTO fuente (codigo, es_simulada, tipo, url, titulo_documento, autor, seccion, dominio_raiz,
                    es_oficial_cliente, tipo_fuente, fecha_consulta, fecha_dato, texto_fuente) VALUES
('DEMO-F-A', 1, 'documento', NULL, 'Texto A · Comunicado simulado de organización de la Gerencia de Cadena de Suministro',
 'Documento simulado para el reto (Día 4)', 'Cadena de Suministro', 'demo.local',
 1, 'oficial_cliente', CURDATE(), '2026-08-12', NULL),
('DEMO-F-B', 1, 'documento', NULL, 'Texto B · Perfil profesional simulado',
 'Documento simulado para el reto (Día 4)', 'Titular y Acerca de', 'demo-perfil.local',
 0, 'declaracion_profesional', CURDATE(), NULL, NULL),
('DEMO-F-C', 1, 'documento', NULL, 'Texto C · Aviso simulado de portal de empleo',
 'Documento simulado para el reto (Día 4)', 'Vacantes', 'demo-empleo.local',
 0, 'tercero', CURDATE(), '2026-11-03', NULL);
