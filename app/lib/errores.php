<?php
// Día 6 · S6 (mensajes de error). En el navegador nunca se muestran rutas, consultas ni credenciales:
// el detalle completo va al registro de errores de PHP y la pantalla recibe un mensaje genérico con un código
// de referencia para buscarlo en el registro. En la línea de comandos (pruebas) no cambia nada.

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    set_exception_handler(function (Throwable $e): void {
        $ref = registrar_error($e);
        if (!headers_sent()) http_response_code(500);
        $esApi = str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/');
        if ($esApi) {
            if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Error interno del servidor.', 'referencia' => $ref], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>PREVERIX · Error</title></head><body>'
           . '<h1>PREVERIX no pudo completar la operación</h1>'
           . '<p>' . htmlspecialchars(mensaje_seguro($e), ENT_QUOTES, 'UTF-8') . '</p>'
           . '<p>Código de referencia: <code>' . $ref . '</code>. El detalle quedó en el registro del servidor.</p>'
           . '<p><a href="ficha.php">Volver al inicio</a></p></body></html>';
    });
}

/** Guarda el detalle completo (con ruta y traza) en el registro de errores y devuelve un código de referencia. */
function registrar_error(Throwable $e): string
{
    $ref = date('Ymd-His') . '-' . bin2hex(random_bytes(2));
    error_log("PREVERIX [$ref] " . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    return $ref;
}

/**
 * Mensaje apto para la pantalla. Los errores de la base no se muestran tal cual (pueden contener la consulta,
 * el usuario o el servidor): solo se conserva el código E_... que levantan los disparadores y CHECK del esquema.
 */
function mensaje_seguro(Throwable $e): string
{
    $m = $e->getMessage();
    if ($e instanceof PDOException) {
        if (preg_match('/\b(E_[A-Z_]+)\b[^\n]*/u', $m, $x)) return mb_substr($x[0], 0, 200);
        if (str_contains($m, 'ck_')) {
            preg_match('/\b(ck_[a-z_]+)\b/', $m, $c);
            return 'La base rechazó el dato por la restricción ' . ($c[1] ?? 'CHECK') . '.';
        }
        return match (true) {
            str_contains($m, '[2002]'), str_contains($m, '[1045]'), str_contains($m, '[1049]')
                => 'La base de datos no está disponible en este momento. Inténtalo de nuevo en unos minutos.',
            default => 'La base de datos rechazó la operación.',
        };
    }
    // Las excepciones propias de la aplicación ya están redactadas para el usuario, pero nunca llevan rutas.
    return preg_replace('#([A-Za-z]:)?[\\\\/][^\s:]*\.php#', '[archivo]', $m);
}
