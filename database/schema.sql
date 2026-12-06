-- =====================================================================
-- PREVERIX · Base de evidencias · schema.sql
-- MySQL / MariaDB de XAMPP · utf8mb4
-- Los invariantes INV-1 a INV-6 e INV-8 se hacen cumplir AQUÍ, en la base.
-- La aplicación PHP los valida además, no en su lugar (ADR-001).
-- =====================================================================

DROP DATABASE IF EXISTS preverix;
CREATE DATABASE preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;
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
