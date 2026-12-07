<?php
// Lee el archivo .env de la raíz del repositorio (no se versiona; ver .env.example).
// Nunca se escribe una clave en el código.
function env(string $clave, ?string $porDefecto = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $archivo = dirname(__DIR__, 2) . '/.env';
        if (is_readable($archivo)) {
            foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                $linea = trim($linea);
                if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) continue;
                [$k, $v] = array_map('trim', explode('=', $linea, 2));
                $vars[$k] = trim($v, "\"'");
            }
        }
    }
    $v = $vars[$clave] ?? getenv($clave);
    return ($v === false || $v === '') ? $porDefecto : $v;
}
