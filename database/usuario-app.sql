-- =====================================================================
-- PREVERIX · Usuario de la APLICACIÓN para el despliegue (Día 6 · S4)
-- La aplicación nunca usa root fuera de XAMPP local. Este usuario tiene solo
-- lo que el código necesita: SELECT, INSERT y UPDATE. Sin DELETE (INV-6: las
-- afirmaciones no se borran), sin DROP, ALTER, CREATE ni GRANT.
-- Ejecutar como administrador de MySQL (en XAMPP: root en phpMyAdmin → SQL).
-- En un hosting compartido el panel crea el usuario por ti: no ejecutes este
-- archivo allí; solo comprueba que el usuario del panel no sea root.
-- CAMBIA la clave antes de ejecutar y escríbela en app/config.php (no se sube).
-- =====================================================================
DROP USER IF EXISTS 'preverix_app'@'localhost';
DROP USER IF EXISTS 'preverix_app'@'127.0.0.1';

CREATE USER 'preverix_app'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
CREATE USER 'preverix_app'@'127.0.0.1' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';

GRANT SELECT, INSERT, UPDATE ON preverix.* TO 'preverix_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON preverix.* TO 'preverix_app'@'127.0.0.1';
FLUSH PRIVILEGES;

-- Comprobación (S4): debe mostrar solo SELECT, INSERT, UPDATE.
SHOW GRANTS FOR 'preverix_app'@'localhost';
