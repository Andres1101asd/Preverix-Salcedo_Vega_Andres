-- =====================================================================
-- PREVERIX · Migración del Día 4 (Motor de IA) · migracion-dia4.sql
-- Se ejecuta UNA vez sobre la base del Día 3 (después de schema.sql y seed.sql).
-- Enmiendas declaradas en design.md, sección 10 (D4-01 a D4-04).
-- =====================================================================
USE preverix;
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
