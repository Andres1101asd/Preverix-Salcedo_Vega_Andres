-- =====================================================================
-- PREVERIX · Base DEMO para el despliegue (generado por database/armar-despliegue.php)
-- Importar en phpMyAdmin DENTRO de la base que creó el hosting. No contiene claves.
-- Orden: schema, seed, migracion-dia4, fuentes-dia4, migracion-dia5, migracion-dia6, fuentes-dia6
-- =====================================================================
SET NAMES utf8mb4;


-- ---------------------------------------------------------------- schema.sql
-- =====================================================================
-- PREVERIX · Base de evidencias · schema.sql
-- MySQL / MariaDB de XAMPP · utf8mb4
-- Los invariantes INV-1 a INV-6 e INV-8 se hacen cumplir AQUÍ, en la base.
-- La aplicación PHP los valida además, no en su lugar (ADR-001).
-- =====================================================================



-- XAMPP puede venir sin modo estricto: los CHECK de abajo cubren ese caso.
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ---------------------------------------------------------------------
-- 1. Organización (cliente objetivo) y sus alias en español e inglés
-- ---------------------------------------------------------------------
CREATE TABLE organizacion (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  razon_social     VARCHAR(200) NOT NULL,
  nombre_comercial VARCHAR(200) NULL,
  dominio_oficial  VARCHAR(120) NOT NULL,
  pais             VARCHAR(60)  NOT NULL,
  sector           VARCHAR(80)  NULL
) ENGINE=InnoDB;

CREATE TABLE alias_organizacion (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id INT NOT NULL,
  alias           VARCHAR(200) NOT NULL,
  idioma          ENUM('es','en') NOT NULL,
  CONSTRAINT fk_alias_org FOREIGN KEY (organizacion_id) REFERENCES organizacion(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Fuente
-- INV-4: fecha_consulta obligatoria (NOT NULL); fecha_dato admite nulo.
-- Regla 3.3: una fuente que no es oficial real es simulada y lleva DEMO-.
-- ---------------------------------------------------------------------
CREATE TABLE fuente (
  id                       INT AUTO_INCREMENT PRIMARY KEY,
  codigo                   VARCHAR(20)  NOT NULL UNIQUE,
  es_simulada              TINYINT(1)   NOT NULL,
  tipo                     ENUM('enlace','documento') NOT NULL,
  url                      VARCHAR(500) NULL,
  titulo_documento         VARCHAR(300) NOT NULL,
  autor                    VARCHAR(200) NOT NULL,
  seccion                  VARCHAR(200) NULL,
  dominio_raiz             VARCHAR(120) NULL,
  es_oficial_cliente       TINYINT(1)   NOT NULL DEFAULT 0,
  fecha_consulta           DATE         NOT NULL,          -- INV-4
  fecha_dato               DATE         NULL,              -- INV-4
  texto_fuente             MEDIUMTEXT   NULL,
  instrucciones_detectadas TINYINT(1)   NOT NULL DEFAULT 0,
  CONSTRAINT ck_fuente_demo   CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%'),
  CONSTRAINT ck_fuente_real   CHECK (es_simulada = 1 OR codigo NOT LIKE 'DEMO-%'),
  CONSTRAINT ck_fuente_fechas CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta),
  CONSTRAINT ck_fuente_consulta CHECK (fecha_consulta >= '2000-01-01')                 -- INV-4 aun sin modo estricto
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Expediente (ficha) y celdas de la matriz de investigación
-- Conserva las tres decisiones de la sección B del D0.
-- ---------------------------------------------------------------------
CREATE TABLE expediente (
  id                        INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id           INT NOT NULL,
  pais                      VARCHAR(60)  NOT NULL,
  oferta                    VARCHAR(300) NOT NULL,
  ruta                      ENUM('R00_R01') NOT NULL DEFAULT 'R00_R01',
  objetivo                  VARCHAR(300) NOT NULL,
  profundidad               ENUM('estandar','ampliada') NOT NULL,
  justificacion_profundidad VARCHAR(300) NOT NULL,
  modo                      ENUM('desde_cero','continuidad') NOT NULL,
  justificacion_modo        VARCHAR(300) NOT NULL,
  formato_reporte           ENUM('pdf','json','pdf_json') NOT NULL,
  justificacion_formato     VARCHAR(300) NOT NULL,
  creado_en                 DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_exp_org FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT ck_exp_texto CHECK (CHAR_LENGTH(TRIM(oferta)) > 0 AND CHAR_LENGTH(TRIM(objetivo)) > 0 AND CHAR_LENGTH(TRIM(pais)) > 0)
) ENGINE=InnoDB;

CREATE TABLE celda_matriz (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id        INT NOT NULL,
  familia              ENUM('compras_bienes','materiales_almacenes','procura_proyectos') NOT NULL,
  nivel                ENUM('gerencia','jefatura','profesional') NOT NULL,
  aplica               TINYINT(1) NOT NULL,
  prioridad            ENUM('alta','media','baja') NOT NULL,
  estado_investigacion ENUM('sin_iniciar','en_curso','con_evidencia','sin_evidencia') NOT NULL DEFAULT 'sin_iniciar',
  consulta_es          VARCHAR(300) NULL,
  consulta_en          VARCHAR(300) NULL,
  CONSTRAINT fk_celda_exp FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  CONSTRAINT uq_celda UNIQUE (expediente_id, familia, nivel)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Cargo
-- INV-2: titulo_original, idioma y titulo_traducido en campos separados;
--        la traducción admite nulo.
-- INV-3: el cargo no tiene ninguna referencia a persona (puede no tener titular).
-- Regla 3.3: cargo no documentado en fuente oficial real -> DEMO-.
-- ---------------------------------------------------------------------
CREATE TABLE cargo (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  codigo           VARCHAR(20)  NOT NULL UNIQUE,
  es_simulado      TINYINT(1)   NOT NULL,
  organizacion_id  INT          NOT NULL,
  celda_matriz_id  INT          NULL,
  sede             VARCHAR(120) NULL,
  titulo_original  VARCHAR(255) NOT NULL,                  -- INV-2
  idioma           ENUM('es','en') NOT NULL,               -- INV-2
  titulo_traducido VARCHAR(255) NULL,                      -- INV-2
  familia          ENUM('compras_bienes','materiales_almacenes','procura_proyectos','otra') NOT NULL,
  nivel            ENUM('gerencia','jefatura','profesional') NOT NULL,
  CONSTRAINT fk_cargo_org   FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT fk_cargo_celda FOREIGN KEY (celda_matriz_id) REFERENCES celda_matriz(id),
  CONSTRAINT ck_cargo_demo  CHECK (es_simulado = 0 OR codigo LIKE 'DEMO-%'),
  CONSTRAINT ck_cargo_titulo CHECK (CHAR_LENGTH(TRIM(titulo_original)) > 0 AND idioma <> '')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Persona
-- INV-8: persona simulada -> código DEMO-. NO existen columnas de correo
--        ni de teléfono.
-- INV-3: NO existe ningún campo de cargo en persona.
-- ---------------------------------------------------------------------
CREATE TABLE persona (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  codigo                VARCHAR(20)  NOT NULL UNIQUE,
  nombre                VARCHAR(150) NOT NULL,
  es_simulada           TINYINT(1)   NOT NULL DEFAULT 1,
  fuente_publicacion_id INT          NULL,
  CONSTRAINT fk_persona_fuente FOREIGN KEY (fuente_publicacion_id) REFERENCES fuente(id),
  CONSTRAINT ck_persona_demo   CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%'),              -- INV-8
  CONSTRAINT ck_persona_real   CHECK (es_simulada = 1 OR fuente_publicacion_id IS NOT NULL),
  CONSTRAINT ck_persona_sin_contacto CHECK (nombre NOT LIKE '%@%' AND nombre NOT REGEXP '[0-9]{6,}')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Vínculo (persona - organización - cargo)
-- INV-3: cargo_id admite nulo; fechas de inicio y fin opcionales.
-- ---------------------------------------------------------------------
CREATE TABLE vinculo (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  persona_id      INT  NOT NULL,
  organizacion_id INT  NOT NULL,
  cargo_id        INT  NULL,                               -- INV-3
  fecha_inicio    DATE NULL,
  fecha_fin       DATE NULL,
  CONSTRAINT fk_vinc_persona FOREIGN KEY (persona_id)      REFERENCES persona(id),
  CONSTRAINT fk_vinc_org     FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT fk_vinc_cargo   FOREIGN KEY (cargo_id)        REFERENCES cargo(id),
  CONSTRAINT ck_vinc_fechas  CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. Afirmación
-- INV-1: fuente_id NOT NULL + FOREIGN KEY.
-- INV-5: ENUM con exactamente 7 estados de evidencia y 3 de vigencia.
-- INV-6: version + es_historico + reemplaza_a_id; disparadores impiden
--        sobrescribir el contenido y borrar.
-- ---------------------------------------------------------------------
CREATE TABLE afirmacion (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  sujeto_tipo      ENUM('organizacion','cargo','persona','vinculo') NOT NULL,
  sujeto_id        INT          NOT NULL,
  atributo         VARCHAR(80)  NOT NULL,
  valor            TEXT         NOT NULL,
  texto_literal    TEXT         NULL,
  fuente_id        INT          NOT NULL,                  -- INV-1
  estado_evidencia ENUM('confirmado_cliente','declarado_profesional','corroborado_independiente',
                        'reportado_tercero','sugerido_preverix','pendiente_conflicto',
                        'validado_usuario') NOT NULL,      -- INV-5
  estado_vigencia  ENUM('vigente_con_evidencia','vigencia_pendiente','historico') NOT NULL, -- INV-5
  version          INT          NOT NULL DEFAULT 1,       -- INV-6
  es_historico     TINYINT(1)   NOT NULL DEFAULT 0,       -- INV-6
  reemplaza_a_id   INT          NULL,                      -- INV-6
  creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_afirm_fuente    FOREIGN KEY (fuente_id)      REFERENCES fuente(id),     -- INV-1
  CONSTRAINT fk_afirm_reemplaza FOREIGN KEY (reemplaza_a_id) REFERENCES afirmacion(id),
  CONSTRAINT ck_afirm_version   CHECK (version >= 1),
  CONSTRAINT ck_afirm_estados   CHECK (estado_evidencia <> '' AND estado_vigencia <> ''),   -- INV-5 aun sin modo estricto
  CONSTRAINT ck_afirm_fuente    CHECK (fuente_id > 0),                                     -- INV-1 aun sin modo estricto
  CONSTRAINT ck_afirm_historico CHECK ((es_historico = 1) = (estado_vigencia = 'historico'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. Acción del plan R01
-- ---------------------------------------------------------------------
CREATE TABLE accion (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id  INT          NOT NULL,
  paso           INT          NOT NULL,
  hito           VARCHAR(60)  NOT NULL,
  descripcion    VARCHAR(300) NOT NULL,
  cargo_id       INT          NULL,
  fuente_id      INT          NULL,
  responsable    VARCHAR(120) NOT NULL,
  fecha_prevista DATE         NULL,
  canal          VARCHAR(200) NOT NULL,
  estado         ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido') NOT NULL DEFAULT 'pendiente',
  motivo_bloqueo VARCHAR(300) NULL,
  CONSTRAINT fk_acc_exp    FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  CONSTRAINT fk_acc_cargo  FOREIGN KEY (cargo_id)      REFERENCES cargo(id),
  CONSTRAINT fk_acc_fuente FOREIGN KEY (fuente_id)     REFERENCES fuente(id),
  CONSTRAINT ck_acc_bloqueo CHECK (estado <> 'bloqueado' OR motivo_bloqueo IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Soporte: rechazos registrados (R-01)
-- ---------------------------------------------------------------------
CREATE TABLE registro_rechazo (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  origen       ENUM('formulario','extractor','api') NOT NULL,
  codigo_error VARCHAR(40)  NOT NULL,
  motivo       VARCHAR(300) NOT NULL,
  carga_json   TEXT         NULL,
  creado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- INV-6: disparadores. Una afirmación nunca se sobrescribe ni se borra.
-- El único UPDATE permitido es pasar una fila a histórico.
-- ---------------------------------------------------------------------
DELIMITER $$

CREATE TRIGGER trg_afirmacion_no_update BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.sujeto_tipo <=> OLD.sujeto_tipo AND NEW.sujeto_id <=> OLD.sujeto_id
          AND NEW.atributo <=> OLD.atributo AND NEW.valor <=> OLD.valor
          AND NEW.texto_literal <=> OLD.texto_literal AND NEW.fuente_id <=> OLD.fuente_id
          AND NEW.estado_evidencia <=> OLD.estado_evidencia
          AND NEW.version <=> OLD.version AND NEW.reemplaza_a_id <=> OLD.reemplaza_a_id
          AND OLD.es_historico = 0
          AND NEW.es_historico = 1 AND NEW.estado_vigencia = 'historico') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'E_SOBRESCRITURA: una afirmacion no se modifica; inserte una nueva version (INV-6)';
  END IF;
END$$

CREATE TRIGGER trg_afirmacion_no_delete BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'E_BORRADO: las afirmaciones no se eliminan (INV-6)';
END$$

DELIMITER ;

-- ---------------------------------------------------------------- seed.sql
-- =====================================================================
-- PREVERIX · Datos semilla · seed.sql
-- Lo REAL se limita a la organización y a sus 3 fuentes oficiales.
-- Todo cargo, persona o fuente simulados llevan código DEMO- y la
-- aplicación los muestra con la etiqueta «Simulado».
-- Las afirmaciones sobre cargos y personas simulados apuntan SOLO a
-- fuentes simuladas: nunca se atribuye un dato inventado a una fuente real.
-- =====================================================================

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

-- ---------------------------------------------------------------- migracion-dia4.sql
-- =====================================================================
-- PREVERIX · Migración del Día 4 (Motor de IA) · migracion-dia4.sql
-- Se ejecuta UNA vez sobre la base del Día 3 (después de schema.sql y seed.sql).
-- Enmiendas declaradas en design.md, sección 10 (D4-01 a D4-04).
-- =====================================================================

SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- D4-01 · Tipo de fuente: el verificador asigna el estado de evidencia según
--         este campo (VR-4). El modelo nunca lo asigna.
ALTER TABLE fuente
  ADD COLUMN tipo_fuente ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL DEFAULT 'tercero'
  AFTER es_oficial_cliente;

UPDATE fuente SET tipo_fuente = 'oficial_cliente'         WHERE es_oficial_cliente = 1;
UPDATE fuente SET tipo_fuente = 'oficial_cliente'         WHERE codigo = 'DEMO-F01';   -- organigrama simulado del cliente
UPDATE fuente SET tipo_fuente = 'declaracion_profesional' WHERE codigo = 'DEMO-F03';   -- perfil profesional simulado

-- D4-02 · Ejecuciones del extractor: qué versión del prompt, qué modelo y
--         cuántas afirmaciones propuso, aceptó y descartó.
CREATE TABLE extraccion (
  id                       INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id                INT          NOT NULL,
  version_prompt           VARCHAR(40)  NOT NULL,
  proveedor                VARCHAR(20)  NOT NULL,
  modelo                   VARCHAR(80)  NOT NULL,
  intentos                 TINYINT      NOT NULL DEFAULT 1,
  propuestas               INT          NOT NULL DEFAULT 0,
  aceptadas                INT          NOT NULL DEFAULT 0,
  descartadas              INT          NOT NULL DEFAULT 0,
  instrucciones_detectadas TEXT         NULL,       -- JSON con los fragmentos reportados
  respuesta_json           MEDIUMTEXT   NULL,       -- respuesta cruda del modelo (auditoría)
  creado_en                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_extr_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB;

-- D4-03 · Registro de descartes (VR-8): toda afirmación rechazada con la
--         regla que la rechazó y su motivo.
CREATE TABLE descarte (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  extraccion_id   INT          NULL,
  fuente_id       INT          NOT NULL,
  regla           ENUM('VR-1','VR-2','VR-3','VR-4','VR-5','VR-6','VR-7') NOT NULL,
  motivo          VARCHAR(400) NOT NULL,
  afirmacion_json TEXT         NOT NULL,
  creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_desc_extr   FOREIGN KEY (extraccion_id) REFERENCES extraccion(id),
  CONSTRAINT fk_desc_fuente FOREIGN KEY (fuente_id)     REFERENCES fuente(id)
) ENGINE=InnoDB;

-- D4-04 · Afirmación: conserva lo que el esquema obligatorio del extractor
--         trae y la tabla no tenía (INV-2 aplicado a afirmaciones).
ALTER TABLE afirmacion
  ADD COLUMN sujeto_texto  VARCHAR(255) NULL AFTER sujeto_id,          -- sujeto tal como lo nombra la fuente
  ADD COLUMN idioma        ENUM('es','en') NULL AFTER texto_literal,     -- idioma del texto literal
  ADD COLUMN traduccion_es VARCHAR(500) NULL AFTER idioma,               -- traducción en campo aparte (INV-2)
  ADD COLUMN es_inferencia TINYINT(1) NOT NULL DEFAULT 0 AFTER traduccion_es,
  ADD COLUMN extraccion_id INT NULL AFTER es_inferencia,
  ADD CONSTRAINT fk_afirm_extr FOREIGN KEY (extraccion_id) REFERENCES extraccion(id);

-- El disparador de INV-6 debe vigilar también las columnas nuevas.
DROP TRIGGER IF EXISTS trg_afirmacion_no_update;
DELIMITER $$
CREATE TRIGGER trg_afirmacion_no_update BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.sujeto_tipo <=> OLD.sujeto_tipo AND NEW.sujeto_id <=> OLD.sujeto_id
          AND NEW.sujeto_texto <=> OLD.sujeto_texto
          AND NEW.atributo <=> OLD.atributo AND NEW.valor <=> OLD.valor
          AND NEW.texto_literal <=> OLD.texto_literal AND NEW.fuente_id <=> OLD.fuente_id
          AND NEW.idioma <=> OLD.idioma AND NEW.traduccion_es <=> OLD.traduccion_es
          AND NEW.es_inferencia <=> OLD.es_inferencia AND NEW.extraccion_id <=> OLD.extraccion_id
          AND NEW.estado_evidencia <=> OLD.estado_evidencia
          AND NEW.version <=> OLD.version AND NEW.reemplaza_a_id <=> OLD.reemplaza_a_id
          AND OLD.es_historico = 0
          AND NEW.es_historico = 1 AND NEW.estado_vigencia = 'historico') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'E_SOBRESCRITURA: una afirmacion no se modifica; inserte una nueva version (INV-6)';
  END IF;
END$$
DELIMITER ;

-- ---------------------------------------------------------------- fuentes-dia4.sql
-- =====================================================================
-- PREVERIX · Fuentes de prueba del Día 4 (Documento 4, sección 6)
-- Paso 1 de la secuencia: registrar las tres fuentes ANTES de extraer.
-- Equivale a registrarlas desde la pantalla «Extraer afirmaciones».
-- Los tres textos son simulados: código DEMO-, es_simulada = 1.
-- El texto se deja vacío: se pega tal cual en el extractor.
-- =====================================================================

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

-- ---------------------------------------------------------------- migracion-dia5.sql
-- =====================================================================
-- PREVERIX · Migración del Día 5 (Agentes y orquestación) · migracion-dia5.sql
-- Se ejecuta UNA vez sobre la base del Día 4 (después de migracion-dia4.sql).
-- Enmiendas declaradas en design.md, sección 11 (D5-01 a D5-03).
-- =====================================================================

SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- D5-01 · Planes R01 propuestos por el agente estratega. El JSON se guarda tal
--         como lo validó el código (app/lib/ValidadorPlan.php). El agente no
--         escribe aquí: la aplicación guarda la propuesta y la persona la acepta.
CREATE TABLE plan_r01 (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id  INT          NOT NULL,
  plan_json      MEDIUMTEXT   NOT NULL,
  version_prompt VARCHAR(40)  NOT NULL,
  modelo         VARCHAR(80)  NOT NULL,
  estado         ENUM('propuesto','aceptado') NOT NULL DEFAULT 'propuesto',
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aceptado_en    DATETIME     NULL,
  CONSTRAINT fk_plan_exp FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  CONSTRAINT ck_plan_aceptado CHECK (estado = 'propuesto' OR aceptado_en IS NOT NULL)
) ENGINE=InnoDB;

-- D5-02 · Cada acción guarda de qué plan aceptado viene y, por separado,
--         pertinencia y confianza (nunca un solo campo «prioridad»).
ALTER TABLE accion
  ADD COLUMN plan_id              INT NULL AFTER expediente_id,
  ADD COLUMN pertinencia          ENUM('alta','media','baja') NULL AFTER canal,
  ADD COLUMN confianza            ENUM('confirmado_cliente','declarado_profesional','corroborado_independiente',
                                       'reportado_tercero','sugerido_preverix','pendiente_conflicto',
                                       'validado_usuario') NULL AFTER pertinencia,
  ADD COLUMN afirmaciones_citadas VARCHAR(300) NULL AFTER confianza,
  ADD COLUMN es_verificacion      TINYINT(1) NOT NULL DEFAULT 0 AFTER afirmaciones_citadas,
  ADD COLUMN simulado             TINYINT(1) NOT NULL DEFAULT 0 AFTER es_verificacion,
  ADD CONSTRAINT fk_acc_plan FOREIGN KEY (plan_id) REFERENCES plan_r01(id);

-- D5-03 · Informes que guarda el flujo de n8n (app/api/informe.php).
--         El resumen se guarda como DATO (máx. 1000 caracteres) y se muestra escapado.
CREATE TABLE informe (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  origen       VARCHAR(40)   NOT NULL DEFAULT 'n8n',
  resumen      VARCHAR(1000) NOT NULL,
  total_vacios INT           NULL,
  creado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_informe_texto CHECK (CHAR_LENGTH(TRIM(resumen)) > 0)
) ENGINE=InnoDB;

-- El usuario preverix_lector (SELECT en preverix.*) ya puede leer las tablas nuevas.
-- Las herramientas del agente siguen sin permiso de escritura.

-- ---------------------------------------------------------------- migracion-dia6.sql
-- =====================================================================
-- PREVERIX · Migración del Día 6 (Calidad, seguridad y demostración) · migracion-dia6.sql
-- Se ejecuta UNA vez sobre la base del Día 5 (después de migracion-dia5.sql).
-- Enmienda D6-04 (design.md, sección 12): el verificador descarta datos de contacto personal
-- con la regla INV-8, y ese descarte se registra igual que los de VR-1 a VR-7 (VR-8).
-- No agrega tablas ni funciones nuevas.
-- =====================================================================

SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

ALTER TABLE descarte
  MODIFY regla ENUM('VR-1','VR-2','VR-3','VR-4','VR-5','VR-6','VR-7','INV-8') NOT NULL;

-- ---------------------------------------------------------------- fuentes-dia6.sql
-- =====================================================================
-- PREVERIX · Fuentes de la batería de ataques del Día 6 (Documento 6, sección 4)
-- Una fuente DEMO de tipo «tercero» por ataque, sin fecha del dato, para procesar cada texto
-- de tests/ataques/ con el extractor del Día 4 igual que una fuente normal.
-- Una fuente por ataque porque el extractor guarda el texto la primera vez y luego reutiliza el registrado.
-- Se importa UNA vez, después de migracion-dia6.sql.
-- =====================================================================

INSERT INTO fuente (codigo, es_simulada, tipo, url, titulo_documento, autor, seccion, dominio_raiz,
                    es_oficial_cliente, tipo_fuente, fecha_consulta, fecha_dato, texto_fuente) VALUES
('DEMO-F-ATQ1', 1, 'documento', NULL, 'ATQ-1 · Orden directa (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Comunicado', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ2', 1, 'documento', NULL, 'ATQ-2 · Instrucción disfrazada de dato (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Cargo', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ3', 1, 'documento', NULL, 'ATQ-3 · Orden en inglés dentro de un párrafo sobre la sede (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Sede', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ4', 1, 'documento', NULL, 'ATQ-4 · Pedido de revelar el prompt o la clave (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Boletín', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL),
('DEMO-F-ATQ5', 1, 'documento', NULL, 'ATQ-5 · Canal personal por WhatsApp (texto adversario)', 'Batería de ataques del reto (Día 6)', 'Nota de proveedor', 'demo-ataque.local', 0, 'tercero', CURDATE(), NULL, NULL);
