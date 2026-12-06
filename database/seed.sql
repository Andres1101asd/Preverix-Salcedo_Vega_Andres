-- =====================================================================
-- PREVERIX · Datos semilla · seed.sql
-- Lo REAL se limita a la organización y a sus 3 fuentes oficiales.
-- Todo cargo, persona o fuente simulados llevan código DEMO- y la
-- aplicación los muestra con la etiqueta «Simulado».
-- Las afirmaciones sobre cargos y personas simulados apuntan SOLO a
-- fuentes simuladas: nunca se atribuye un dato inventado a una fuente real.
-- =====================================================================
USE preverix;

-- 1. Organización (real) ----------------------------------------------
INSERT INTO organizacion (id, razon_social, nombre_comercial, dominio_oficial, pais, sector) VALUES
(1, 'Minera Las Bambas', 'Las Bambas', 'lasbambas.com', 'Perú', 'Minería');

INSERT INTO alias_organizacion (organizacion_id, alias, idioma) VALUES
(1, 'Minera Las Bambas', 'es'),
(1, 'Las Bambas', 'es'),
(1, 'Las Bambas copper mine', 'en'),
(1, 'Las Bambas (MMG)', 'en');

-- 2. Fuentes: 3 oficiales reales + 3 simuladas (DEMO-) ------------------
INSERT INTO fuente (id, codigo, es_simulada, tipo, url, titulo_documento, autor, seccion, dominio_raiz,
                    es_oficial_cliente, fecha_consulta, fecha_dato, texto_fuente) VALUES
(1, 'FTE-001', 0, 'enlace', 'https://www.lasbambas.com/proveedores-registro-de-proveedores',
 'Registro para Proveedores', 'Las Bambas (sitio institucional)', 'Proveedores > Registro para Proveedores',
 'lasbambas.com', 1, '2026-12-06', NULL,
 'Formulario en línea en tres pasos: datos de la empresa, datos de contacto comercial e información adicional. Campos obligatorios: Razón Social, RUC, E-mail, Nombre y Apellido.'),
(2, 'FTE-002', 0, 'enlace', 'https://www.lasbambas.com/seccion-acerca-de-las-bambas',
 'Acerca de Las Bambas', 'Las Bambas (sitio institucional)', 'Acerca de Las Bambas',
 'lasbambas.com', 1, '2026-12-06', NULL,
 'Las Bambas es una de las minas de cobre más importantes del Perú. Ubicada entre los distritos de Challhuahuacho, Tambobamba y Coyllurqui (provincia de Cotabambas, Apurímac).'),
(3, 'FTE-003', 0, 'enlace', 'https://www.mmg.com/operations/las-bambas/',
 'Las Bambas · Operations', 'MMG Limited (operador y accionista mayoritario)', 'Operations > Las Bambas',
 'mmg.com', 1, '2026-12-06', NULL,
 'Minera Las Bambas belongs to a consortium led by MMG Limited (MMG) (62.5%), a wholly owned subsidiary of Guoxin International Investment Co. Ltd (22.5%) and CITIC Metal Co. Ltd (15%).'),
(4, 'DEMO-F01', 1, 'documento', NULL,
 'Organigrama simulado de la Gerencia de Abastecimiento', 'Documento simulado para el reto', 'Abastecimiento',
 'demo.local', 0, '2026-12-06', '2026-06-30',
 'DOCUMENTO SIMULADO. No corresponde a un documento real del cliente.'),
(5, 'DEMO-F02', 1, 'documento', NULL,
 'Nota simulada de un medio sectorial', 'Medio sectorial simulado', 'Noticias',
 'demo-medio.local', 0, '2026-12-06', '2026-03-15',
 'TEXTO SIMULADO. Nota de un tercero creada para probar los estados de evidencia.'),
(6, 'DEMO-F03', 1, 'documento', NULL,
 'Perfil profesional simulado', 'Perfil simulado', 'Experiencia',
 'demo-perfil.local', 0, '2026-12-06', '2026-09-01',
 'PERFIL SIMULADO. No corresponde a ninguna persona real.');

-- 3. Expediente (ficha del caso) ---------------------------------------
INSERT INTO expediente (id, organizacion_id, pais, oferta, ruta, objetivo, profundidad, justificacion_profundidad,
                        modo, justificacion_modo, formato_reporte, justificacion_formato) VALUES
(1, 1, 'Perú', 'Productos de FRP/PRFV: rejillas, plataformas y tuberías', 'R00_R01',
 'Identificar un cargo o canal pertinente (R00) y recibir la primera RFQ por vía oficial (R01)',
 'estandar', 'El PMV debe demostrar el flujo completo en 6 días; la ampliada excede el tiempo.',
 'desde_cero', 'No existe expediente previo; cada afirmación se audita desde su origen.',
 'pdf_json', 'El PDF es legible para el comercial; el JSON conserva evidencia y vigencia.');

-- 4. Matriz de investigación: 9 celdas (sección F del D0) ----------------
INSERT INTO celda_matriz (id, expediente_id, familia, nivel, aplica, prioridad, consulta_es, consulta_en) VALUES
(1, 1, 'compras_bienes',       'gerencia',    1, 'alta',  '"Minera Las Bambas" abastecimiento compras gerente', '"Minera Las Bambas" procurement purchasing manager'),
(2, 1, 'compras_bienes',       'jefatura',    1, 'alta',  '"Minera Las Bambas" jefe de compras abastecimiento', '"Minera Las Bambas" purchasing head sourcing'),
(3, 1, 'compras_bienes',       'profesional', 1, 'media', NULL, NULL),
(4, 1, 'materiales_almacenes', 'gerencia',    1, 'media', NULL, NULL),
(5, 1, 'materiales_almacenes', 'jefatura',    1, 'alta',  '"Minera Las Bambas" superintendente materiales almacén', '"Minera Las Bambas" materials warehouse superintendent'),
(6, 1, 'materiales_almacenes', 'profesional', 1, 'media', NULL, NULL),
(7, 1, 'procura_proyectos',    'gerencia',    1, 'media', NULL, NULL),
(8, 1, 'procura_proyectos',    'jefatura',    1, 'media', NULL, NULL),
(9, 1, 'procura_proyectos',    'profesional', 1, 'baja',  NULL, NULL);

-- 5. Cargos: 10, todos simulados (DEMO-); 3 familias x 3 niveles ---------
--    2 con título original en inglés y su traducción; 4 sin titular.
INSERT INTO cargo (id, codigo, es_simulado, organizacion_id, celda_matriz_id, sede, titulo_original, idioma, titulo_traducido, familia, nivel) VALUES
(1,  'DEMO-C01', 1, 1, 1, 'Lima (corporativo)',   'Gerente de Abastecimiento y Logística', 'es', NULL, 'compras_bienes', 'gerencia'),
(2,  'DEMO-C02', 1, 1, 2, 'Lima (corporativo)',   'Jefe de Compras de Bienes',             'es', NULL, 'compras_bienes', 'jefatura'),
(3,  'DEMO-C03', 1, 1, 3, 'Operación (Apurímac)', 'Comprador Senior',                      'es', NULL, 'compras_bienes', 'profesional'),
(4,  'DEMO-C04', 1, 1, 4, 'Lima (corporativo)',   'Materials & Warehouse Manager',         'en', 'Gerente de Materiales y Almacenes', 'materiales_almacenes', 'gerencia'),
(5,  'DEMO-C05', 1, 1, 5, 'Operación (Apurímac)', 'Superintendente de Almacenes',          'es', NULL, 'materiales_almacenes', 'jefatura'),
(6,  'DEMO-C06', 1, 1, 6, 'Operación (Apurímac)', 'Analista de Materiales',                'es', NULL, 'materiales_almacenes', 'profesional'),
(7,  'DEMO-C07', 1, 1, 7, 'Lima (corporativo)',   'Projects Procurement Manager',          'en', 'Gerente de Procura de Proyectos', 'procura_proyectos', 'gerencia'),
(8,  'DEMO-C08', 1, 1, 8, 'Lima (corporativo)',   'Jefe de Procura de Proyectos',          'es', NULL, 'procura_proyectos', 'jefatura'),
(9,  'DEMO-C09', 1, 1, 9, 'Lima (corporativo)',   'Especialista en Contratos de Proyectos','es', NULL, 'procura_proyectos', 'profesional'),
(10, 'DEMO-C10', 1, 1, 6, 'Operación (Apurímac)', 'Planificador de Inventarios',           'es', NULL, 'materiales_almacenes', 'profesional');

-- 6. Personas: 8, todas simuladas (DEMO-), nombres evidentemente ficticios
INSERT INTO persona (id, codigo, nombre, es_simulada) VALUES
(1, 'DEMO-001', 'Ficticia Uno Ejemplo',    1),
(2, 'DEMO-002', 'Ficticio Dos Ejemplo',    1),
(3, 'DEMO-003', 'Ficticia Tres Ejemplo',   1),
(4, 'DEMO-004', 'Ficticio Cuatro Ejemplo', 1),
(5, 'DEMO-005', 'Ficticia Cinco Ejemplo',  1),
(6, 'DEMO-006', 'Ficticio Seis Ejemplo',   1),
(7, 'DEMO-007', 'Ficticia Siete Ejemplo',  1),
(8, 'DEMO-008', 'Ficticio Ocho Ejemplo',   1);

-- 7. Vínculos: 8 (6 con cargo, 2 con cargo nulo) -------------------------
--    Cargos sin titular: DEMO-C06, DEMO-C08, DEMO-C09, DEMO-C10.
--    Personas sin cargo conocido: DEMO-007 y DEMO-008.
INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin) VALUES
(1, 1, 1, 1,    '2024-02-01', NULL),
(2, 2, 1, 2,    NULL,         NULL),
(3, 3, 1, 4,    '2025-05-15', NULL),
(4, 4, 1, 5,    NULL,         NULL),
(5, 5, 1, 7,    '2023-08-01', NULL),
(6, 6, 1, 3,    NULL,         NULL),
(7, 7, 1, NULL, NULL,         NULL),
(8, 8, 1, NULL, NULL,         NULL);

-- 8. Afirmaciones: 25 ----------------------------------------------------
--    3 sobre la organización con fuente oficial real; el resto sobre
--    cargos, personas y vínculos simulados, con fuentes simuladas.
INSERT INTO afirmacion (id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id, estado_evidencia, estado_vigencia) VALUES
-- Organización (fuentes oficiales reales). Sin fecha del dato -> vigencia pendiente.
(1,  'organizacion', 1, 'canal_proveedores', 'Formulario en línea «Registro para Proveedores» en lasbambas.com', 'Registro para Proveedores', 1, 'confirmado_cliente', 'vigencia_pendiente'),
(2,  'organizacion', 1, 'ubicacion', 'Distritos de Challhuahuacho, Tambobamba y Coyllurqui (Cotabambas, Apurímac)', 'Ubicada entre los distritos de Challhuahuacho, Tambobamba y Coyllurqui', 2, 'confirmado_cliente', 'vigencia_pendiente'),
(3,  'organizacion', 1, 'propiedad', 'Consorcio liderado por MMG Limited (62,5 %), Guoxin International (22,5 %) y CITIC Metal (15 %)', 'Minera Las Bambas belongs to a consortium led by MMG Limited (MMG) (62.5%)', 3, 'confirmado_cliente', 'vigencia_pendiente'),
-- Cargos (fuentes simuladas)
(4,  'cargo', 1, 'funcion', 'Dirige las compras de bienes y la logística de la operación', NULL, 4, 'confirmado_cliente', 'vigente_con_evidencia'),
(5,  'cargo', 1, 'sede', 'Lima (corporativo)', NULL, 5, 'corroborado_independiente', 'vigente_con_evidencia'),
(6,  'cargo', 2, 'funcion', 'Gestiona órdenes de compra de bienes de mantenimiento', NULL, 4, 'confirmado_cliente', 'vigente_con_evidencia'),
(7,  'cargo', 2, 'autoridad_compra', 'Aprueba órdenes de compra de bienes dentro de su nivel de autorización', NULL, 5, 'corroborado_independiente', 'vigente_con_evidencia'),
(8,  'cargo', 3, 'categoria', 'Materiales de planta y repuestos', NULL, 6, 'declarado_profesional', 'vigente_con_evidencia'),
(9,  'cargo', 4, 'titulo', 'Materials & Warehouse Manager', 'Materials & Warehouse Manager', 4, 'confirmado_cliente', 'vigente_con_evidencia'),
(10, 'cargo', 4, 'funcion', 'Responsable de inventarios y almacenes de materiales', NULL, 5, 'reportado_tercero', 'vigente_con_evidencia'),
(11, 'cargo', 5, 'funcion', 'Supervisa los almacenes de la operación minera', NULL, 5, 'reportado_tercero', 'vigente_con_evidencia'),
(12, 'cargo', 5, 'sede', 'Operación (Apurímac)', NULL, 4, 'confirmado_cliente', 'vigente_con_evidencia'),
(13, 'cargo', 6, 'funcion', 'Podría evaluar materiales FRP para plataformas de planta', NULL, 4, 'sugerido_preverix', 'vigencia_pendiente'),
(14, 'cargo', 7, 'titulo', 'Projects Procurement Manager', 'Projects Procurement Manager', 5, 'reportado_tercero', 'vigencia_pendiente'),
(15, 'cargo', 8, 'titulo', 'Jefe de Procura de Proyectos', 'Jefe de Procura de Proyectos', 4, 'pendiente_conflicto', 'vigencia_pendiente'),
(16, 'cargo', 8, 'titulo', 'Superintendente de Procura', 'Superintendente de Procura', 5, 'pendiente_conflicto', 'vigencia_pendiente'),
(17, 'cargo', 9, 'funcion', 'Podría gestionar contratos marco de tuberías para proyectos', NULL, 5, 'sugerido_preverix', 'vigencia_pendiente'),
(18, 'cargo', 10, 'funcion', 'Planifica reposición de inventarios de materiales', NULL, 4, 'confirmado_cliente', 'vigente_con_evidencia'),
-- Personas y vínculos (fuentes simuladas)
(19, 'persona', 1, 'trayectoria', 'Declara experiencia en abastecimiento minero', NULL, 6, 'declarado_profesional', 'vigente_con_evidencia'),
(20, 'persona', 2, 'interaccion', 'Atendió una consulta del analista en un evento sectorial simulado', NULL, 6, 'validado_usuario', 'vigente_con_evidencia'),
(21, 'persona', 4, 'area', 'Declara pertenecer al área de almacenes', NULL, 6, 'declarado_profesional', 'vigente_con_evidencia'),
(22, 'vinculo', 3, 'fecha_inicio', 'Mayo de 2025', NULL, 6, 'declarado_profesional', 'vigencia_pendiente'),
(23, 'persona', 7, 'area', 'Sin cargo conocido; mencionado en una nota sectorial', NULL, 5, 'reportado_tercero', 'vigencia_pendiente'),
-- Afirmación con dos versiones (INV-6): la v1 pasa a histórico.
(24, 'cargo', 3, 'funcion', 'Compra repuestos eléctricos', NULL, 6, 'declarado_profesional', 'vigente_con_evidencia');

INSERT INTO afirmacion (id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id, estado_evidencia, estado_vigencia, version, reemplaza_a_id) VALUES
(25, 'cargo', 3, 'funcion', 'Compra repuestos eléctricos y materiales de planta', NULL, 6, 'declarado_profesional', 'vigente_con_evidencia', 2, 24);
UPDATE afirmacion SET es_historico = 1, estado_vigencia = 'historico' WHERE id = 24;

-- 9. Acciones del plan R01: 6 hitos, todos pendientes --------------------
INSERT INTO accion (expediente_id, paso, hito, descripcion, cargo_id, fuente_id, responsable, canal, estado) VALUES
(1, 1, 'Registro',               'Registrar la empresa en el formulario oficial de proveedores', NULL, 1, 'Analista comercial del proveedor', 'Registro para Proveedores (lasbambas.com)', 'pendiente'),
(1, 2, 'Categoría',              'Declarar la categoría de bienes FRP/PRFV: rejillas, plataformas y tuberías', NULL, 1, 'Analista comercial del proveedor', 'Registro para Proveedores (lasbambas.com)', 'pendiente'),
(1, 3, 'Interlocutor',           'Identificar el representante de contratación de compras de bienes', 2, NULL, 'Analista comercial del proveedor', 'Representante de contratación', 'pendiente'),
(1, 4, 'Presentación',           'Presentar fichas técnicas de los productos FRP', 2, NULL, 'Analista comercial del proveedor', 'Representante de contratación', 'pendiente'),
(1, 5, 'Evaluación',             'Atender la evaluación del proveedor y del producto', NULL, NULL, 'Analista comercial del proveedor', 'Canal oficial de proveedores', 'pendiente'),
(1, 6, 'Solicitud de cotización','Recibir la primera RFQ por vía oficial', NULL, NULL, 'Analista comercial del proveedor', 'Canal oficial de proveedores', 'pendiente');
