<?php
// Conexión PDO con sentencias preparadas y modo estricto de MySQL.
function db(): PDO
{
    // Día 5: mientras el agente ejecuta una herramienta, TODA consulta usa el usuario de solo lectura.
    if (!empty($GLOBALS['__preverix_solo_lectura'])) return db_lector();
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

/**
 * Conexión de SOLO LECTURA para las herramientas del agente (Documento 5, 4.1): el mismo usuario
 * preverix_lector del servidor MCP (permiso SELECT únicamente, database/usuario-mcp.sql), con las
 * credenciales MCP_DB_* de .env. Nunca root. La sesión además se abre en modo READ ONLY (ADR-002).
 */
function db_lector(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        require_once __DIR__ . '/env.php';
        $usuario = env('MCP_DB_USER', 'preverix_lector');
        if ($usuario === 'root') {
            throw new RuntimeException('Las herramientas del agente no usan root: configura MCP_DB_USER=preverix_lector en .env.');
        }
        $dsn = 'mysql:host=' . env('MCP_DB_HOST', '127.0.0.1') . ';port=' . env('MCP_DB_PORT', '3306')
             . ';dbname=' . env('MCP_DB_NAME', 'preverix') . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, $usuario, (string)env('MCP_DB_PASS', ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('No se pudo conectar con el usuario de solo lectura ' . $usuario
                . ' (revisa MCP_DB_PASS en .env y database/usuario-mcp.sql): ' . $e->getMessage());
        }
        $pdo->exec('SET SESSION TRANSACTION READ ONLY');
    }
    return $pdo;
}

/** Ejecuta $fn con todas las consultas dirigidas al usuario de solo lectura. */
function con_solo_lectura(callable $fn)
{
    $antes = $GLOBALS['__preverix_solo_lectura'] ?? false;
    $GLOBALS['__preverix_solo_lectura'] = true;
    try {
        return $fn();
    } finally {
        $GLOBALS['__preverix_solo_lectura'] = $antes;
    }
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
