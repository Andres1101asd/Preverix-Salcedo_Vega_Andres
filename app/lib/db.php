<?php
// Conexión PDO con sentencias preparadas y modo estricto de MySQL.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $archivo = __DIR__ . '/../config.php';
        if (!file_exists($archivo)) {
            die('Falta app/config.php. Copia app/config.example.php como app/config.php.');
        }
        $c = require $archivo;
        $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }
    return $pdo;
}

function consulta(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function fila(string $sql, array $params = []): ?array
{
    $r = consulta($sql, $params);
    return $r[0] ?? null;
}

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
