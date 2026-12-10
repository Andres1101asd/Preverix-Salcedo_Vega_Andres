<?php
// Arma database/despliegue.sql: UN solo archivo para importar en phpMyAdmin del hosting (Día 6 · despliegue).
// Une esquema, semilla y migraciones de los Días 3 a 6 sin «CREATE DATABASE» ni «USE preverix»:
// en un hosting compartido la base ya existe y tiene otro nombre (por ejemplo if0_12345678_preverix).
// Uso: php database/armar-despliegue.php
if (PHP_SAPI !== 'cli') exit("Solo por línea de comandos.\n");
$orden = ['schema', 'seed', 'migracion-dia4', 'fuentes-dia4', 'migracion-dia5', 'migracion-dia6', 'fuentes-dia6'];
$salida = "-- =====================================================================\n"
        . "-- PREVERIX · Base DEMO para el despliegue (generado por database/armar-despliegue.php)\n"
        . "-- Importar en phpMyAdmin DENTRO de la base que creó el hosting. No contiene claves.\n"
        . "-- Orden: " . implode(', ', $orden) . "\n"
        . "-- =====================================================================\n"
        . "SET NAMES utf8mb4;\n\n";
foreach ($orden as $f) {
    $sql = file_get_contents(__DIR__ . "/$f.sql");
    $sql = preg_replace('/^\s*(CREATE DATABASE|DROP DATABASE|USE)\b[^;]*;\s*$/mi', '', $sql);
    $salida .= "\n-- ---------------------------------------------------------------- $f.sql\n" . trim($sql) . "\n";
}
file_put_contents(__DIR__ . '/despliegue.sql', $salida);
echo 'database/despliegue.sql: ' . strlen($salida) . " bytes\n";
