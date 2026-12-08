-- =====================================================================
-- PREVERIX · Migración del Día 5 (Agentes y orquestación) · migracion-dia5.sql
-- Se ejecuta UNA vez sobre la base del Día 4 (después de migracion-dia4.sql).
-- Enmiendas declaradas en design.md, sección 11 (D5-01 a D5-03).
-- =====================================================================
USE preverix;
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
