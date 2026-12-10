-- =====================================================================
-- PREVERIX · Migración del Día 6 (Calidad, seguridad y demostración) · migracion-dia6.sql
-- Se ejecuta UNA vez sobre la base del Día 5 (después de migracion-dia5.sql).
-- Enmienda D6-04 (design.md, sección 12): el verificador descarta datos de contacto personal
-- con la regla INV-8, y ese descarte se registra igual que los de VR-1 a VR-7 (VR-8).
-- No agrega tablas ni funciones nuevas.
-- =====================================================================
USE preverix;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

ALTER TABLE descarte
  MODIFY regla ENUM('VR-1','VR-2','VR-3','VR-4','VR-5','VR-6','VR-7','INV-8') NOT NULL;
