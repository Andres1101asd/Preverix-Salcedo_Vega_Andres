<?php
// Piezas de pantalla del Día 5 que comparten P6 (mapa) y P8 (reporte R01).
require_once __DIR__ . '/Auditor.php';

/** Matriz 3×3 coloreada por el estado que decidió el auditor (sección 3.1). */
function mapa_html(array $aud, bool $enlaces = true, ?int $seleccionada = null): string
{
    $porClave = [];
    foreach ($aud['celdas'] as $c) $porClave[$c['familia'] . '|' . $c['nivel']] = $c;
    $h = '<table class="mapa"><tr><th>Familia \\ Nivel</th>';
    foreach (NIVELES as $n => $txt) $h .= '<th>' . h($txt) . '</th>';
    $h .= '</tr>';
    foreach (array_diff_key(FAMILIAS, ['otra' => 1]) as $f => $ftxt) {
        $h .= '<tr><th>' . h($ftxt) . '</th>';
        foreach (NIVELES as $n => $_) {
            $c = $porClave["$f|$n"] ?? null;
            if (!$c) { $h .= '<td class="celda no_aplica">—</td>'; continue; }
            $sel = $seleccionada === $c['celda_id'] ? ' seleccionada' : '';
            $contenido = '<b>' . h($c['estado_texto']) . '</b><br><small>' . $c['total_cargos'] . ' cargo(s) · '
                       . $c['total_afirmaciones'] . ' afirmación(es) · prioridad ' . h($c['prioridad']) . '</small>';
            $h .= '<td class="celda ' . h($c['estado']) . $sel . '">'
                . ($enlaces ? '<a href="mapa.php?celda=' . $c['celda_id'] . ($aud['simulacion'] ?? false ? '&simular=cubierto' : '') . '#cargos">' . $contenido . '</a>' : $contenido)
                . '</td>';
        }
        $h .= '</tr>';
    }
    $h .= '</table><p class="leyenda">';
    foreach (Auditor::ESTADOS as $e => $txt) $h .= '<span class="celda ' . $e . '">' . h($txt) . '</span> ';
    return $h . '</p>';
}

/** Lista de vacíos con motivo y tarea correctiva, o la frase de cierre obligatoria. */
function vacios_html(array $aud): string
{
    if (!$aud['vacios']) {
        return '<div class="aviso exito frase-cierre">' . h(Auditor::FRASE_CIERRE) . '</div>';
    }
    $h = '<p class="nota">' . h($aud['declaracion_cobertura']) . '</p><table><tr><th>Celda</th><th>Estado</th><th>Motivo</th><th>Tarea correctiva</th></tr>';
    foreach ($aud['vacios'] as $v) {
        $h .= '<tr><td>' . h($v['celda']) . '<br><small>prioridad ' . h($v['prioridad']) . '</small></td>'
            . '<td><span class="celda ' . h($v['estado']) . '">' . h(Auditor::ESTADOS[$v['estado']]) . '</span></td>'
            . '<td>' . h($v['motivo']) . '</td><td>' . h($v['tarea_correctiva']) . '</td></tr>';
    }
    return $h . '</table>';
}
