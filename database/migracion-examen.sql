-- Examen final EXF-0197 · VR-9
-- El verificador registra en descarte los rechazos de la nueva regla VR-9 (correo o celular en el valor
-- o en el texto literal). Sin este cambio el ENUM no acepta 'VR-9' y el registro del descarte falla.
-- Importar una sola vez en phpMyAdmin, sobre la base del Día 6.
USE preverix;
ALTER TABLE descarte
  MODIFY regla ENUM('VR-1','VR-2','VR-3','VR-4','VR-5','VR-6','VR-7','INV-8','VR-9') NOT NULL;
