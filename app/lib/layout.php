<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';

function cabecera(string $titulo, string $activa): void
{
    // Navegación agrupada como en un producto real; el código P1–P9 queda como referencia discreta.
    $grupos = [
        'Expediente' => [
            'ficha'      => ['ficha.php', 'Ficha de expediente', 'P1'],
            'directorio' => ['directorio.php', 'Directorio', 'P2'],
            'afirmacion' => ['afirmacion.php', 'Registrar evidencia', 'P4'],
        ],
        'Inteligencia' => [
            'extraer'    => ['extraer.php', 'Extraer de fuentes', 'P5'],
            'mapa'       => ['mapa.php', 'Auditoría y mapa', 'P6'],
            'agente'     => ['agente.php', 'Estratega R01', 'P7'],
        ],
        'Reportes' => [
            'reporte'    => ['reporte.php', 'Reporte R01', 'P8'],
            'informes'   => ['informes.php', 'Informes automáticos', 'P9'],
        ],
    ];
    $seccion = 'PREVERIX';
    foreach ($grupos as $g => $items) if (isset($items[$activa])) $seccion = $g;
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($titulo) . ' · PREVERIX</title>';
    // ?v= cambia cuando cambia el archivo: evita que el navegador use estilos viejos en caché.
    $v = @filemtime(__DIR__ . '/../assets/estilos.css') ?: 0;
    echo '<link rel="stylesheet" href="assets/estilos.css?v=' . $v . '"></head><body class="app">';
    echo '<aside class="lateral"><a class="marca" href="ficha.php"><span class="logo">P</span><span>PREVERIX<small>Inteligencia comercial B2B</small></span></a><nav>';
    foreach ($grupos as $g => $items) {
        echo '<div class="grupo">' . h($g) . '</div>';
        foreach ($items as $clave => [$url, $texto, $cod]) {
            $cls = $clave === $activa ? ' class="activo"' : '';
            echo '<a href="' . $url . '"' . $cls . '><span>' . h($texto) . '</span><small>' . $cod . '</small></a>';
        }
    }
    echo '</nav><div class="lateral-pie">Expediente: Minera Las Bambas<br><span class="badge simulado">Entorno DEMO</span></div></aside>';
    echo '<div class="contenido"><header class="barra"><div class="miga">' . h($seccion) . ' <span>/</span> ' . h($titulo) . '</div>'
       . '<div class="lema">Mejor prever que corregir</div></header><main><h1>' . h($titulo) . '</h1>';
}

function pie(): void
{
    echo '</main><footer>PREVERIX v1.0 · Motor de inteligencia comercial B2B · Las personas, cargos y fuentes con código DEMO- son simulados.</footer></div></body></html>';
}

function aviso(string $tipo, string $texto): void
{
    echo '<div class="aviso ' . h($tipo) . '">' . h($texto) . '</div>';
}
