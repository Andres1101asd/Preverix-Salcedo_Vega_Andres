-- =====================================================================
-- PREVERIX · Usuario de la base para el servidor MCP (Documento 4, sección 5)
-- Un usuario propio, con permiso SELECT únicamente. Nunca root.
-- Ejecutar como root (phpMyAdmin > SQL, o mysql -u root).
-- CAMBIA la contraseña antes de ejecutar y escríbela solo en tu .env
-- (MCP_DB_PASS). Este archivo no lleva la contraseña real.
-- =====================================================================
DROP USER IF EXISTS 'preverix_lector'@'localhost';
DROP USER IF EXISTS 'preverix_lector'@'127.0.0.1';

CREATE USER 'preverix_lector'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
CREATE USER 'preverix_lector'@'127.0.0.1' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';

-- Solo lectura sobre la base preverix. Nada de INSERT, UPDATE, DELETE, DROP...
GRANT SELECT ON preverix.* TO 'preverix_lector'@'localhost';
GRANT SELECT ON preverix.* TO 'preverix_lector'@'127.0.0.1';
FLUSH PRIVILEGES;

-- Comprobación (debe mostrar solo GRANT SELECT):
SHOW GRANTS FOR 'preverix_lector'@'localhost';

-- Prueba E5 (ejecutar conectado COMO preverix_lector, no como root):
--   C:\xampp\mysql\bin\mysql.exe -u preverix_lector -p preverix
--   INSERT INTO persona (codigo, nombre, es_simulada) VALUES ('DEMO-999', 'Prueba Escritura', 1);
-- Resultado esperado:
--   ERROR 1142 (42000): INSERT command denied to user 'preverix_lector'@'localhost' for table `preverix`.`persona`
