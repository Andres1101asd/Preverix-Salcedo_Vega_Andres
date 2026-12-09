<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';

function cabecera(string $titulo, string $activa): void
{
    $menu = [
        'ficha'      => ['ficha.php', 'P1 · Ficha de expediente'],
        'directorio' => ['directorio.php', 'P2 · Directorio'],
        'afirmacion' => ['afirmacion.php', 'P4 · Registrar o corregir'],
        'extraer'    => ['extraer.php', 'P5 · Extraer afirmaciones'],
        'mapa'       => ['mapa.php', 'P6 · Auditor y mapa'],
        'agente'     => ['agente.php', 'P7 · Agente R01'],
        'reporte'    => ['reporte.php', 'P8 · Reporte R01'],
        'informes'   => ['informes.php', 'P9 · Informes n8n'],
    ];
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($titulo) . ' · PREVERIX</title>';
    // ?v= cambia cuando cambia el archivo: evita que el navegador use estilos viejos en caché.
    $v = @filemtime(__DIR__ . '/../assets/estilos.css') ?: 0;
    echo '<link rel="stylesheet" href="assets/estilos.css?v=' . $v . '"></head><body>';
    echo '<header><div class="marca">PREVERIX <small>Mejor prever que corregir</small></div><nav>';
    foreach ($menu as $clave => [$url, $texto]) {
        $cls = $clave === $activa ? ' class="activo"' : '';
        echo '<a href="' . $url . '"' . $cls . '>' . h($texto) . '</a>';
    }
    echo '</nav></header><main><h1>' . h($titulo) . '</h1>';
}

function pie(): void
{
    echo '</main><footer>PMV PREVERIX · Día 5 · Las personas, cargos y fuentes con código DEMO- son simulados.</footer></body></html>';
}

function aviso(string $tipo, string $texto): void
{
    echo '<div class="aviso ' . h($tipo) . '">' . h($texto) . '</div>';
}
