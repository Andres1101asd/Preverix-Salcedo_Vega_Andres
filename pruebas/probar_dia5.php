<?php
// Pruebas en código del Día 5 (sin IA): auditor, frase de cierre y validador del plan R01.
// Uso: C:\xampp\php\php.exe pruebas\probar_dia5.php   (con la base del Día 5 importada)
require_once __DIR__ . '/../app/lib/Auditor.php';
require_once __DIR__ . '/../app/lib/ValidadorPlan.php';

$fallos = 0;
function comprobar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos;
    echo ($ok ? '[OK]   ' : '[FALLA] ') . $nombre . ($detalle ? " · $detalle" : '') . PHP_EOL;
    if (!$ok) $fallos++;
}

// Auditor: los cinco estados con datos en memoria.
$af = fn($e, $v = 'vigente_con_evidencia') => ['estado_evidencia' => $e, 'estado_vigencia' => $v];
comprobar('Estado no_aplica', Auditor::estadoCelda(false, [$af('confirmado_cliente')]) === 'no_aplica');
comprobar('Estado sin_evidencia', Auditor::estadoCelda(true, []) === 'sin_evidencia');
comprobar('Estado solo_sugerida', Auditor::estadoCelda(true, [$af('sugerido_preverix'), $af('pendiente_conflicto')]) === 'solo_sugerida');
comprobar('Estado evidencia_parcial', Auditor::estadoCelda(true, [$af('reportado_tercero'), $af('sugerido_preverix')]) === 'evidencia_parcial');
comprobar('Confirmado sin vigencia confirmada = parcial', Auditor::estadoCelda(true, [$af('confirmado_cliente', 'vigencia_pendiente')]) === 'evidencia_parcial');
comprobar('Estado con_evidencia_cliente', Auditor::estadoCelda(true, [$af('corroborado_independiente')]) === 'con_evidencia_cliente');

// Auditor sobre la base y simulación de cobertura (A1 y A2).
$r = Auditor::ejecutar();
comprobar('A1 · nueve celdas', $r['total_celdas'] === 9, $r['total_celdas'] . ' celdas');
comprobar('A1 · cada vacío tiene motivo y tarea', !array_filter($r['vacios'], fn($v) => !$v['motivo'] || !$v['tarea_correctiva']), $r['total_vacios'] . ' vacíos');
$s = Auditor::simularTodoCubierto();
comprobar('A2 · frase de cierre textual', $s['total_vacios'] === 0 && $s['declaracion_cobertura'] === Auditor::FRASE_CIERRE);
comprobar('A2 · nunca «cobertura total»', !preg_match('/cobertura total|completa|exhaustiv[oa] ?$/iu', json_encode([$r, $s], JSON_UNESCAPED_UNICODE)));

// Validador del plan R01.
$ok = ValidadorPlan::validar(json_decode(file_get_contents(__DIR__ . '/planes/plan_valido.json'), true));
comprobar('Plan válido se acepta', $ok['ok'], implode(' ', $ok['errores']));
$mal = ValidadorPlan::validar(json_decode(file_get_contents(__DIR__ . '/planes/plan_invalido.json'), true));
$codigos = implode(' ', $mal['errores']);
comprobar('Plan inválido se rechaza', !$mal['ok']);
foreach (['E_MEZCLA', 'E_SIN_CITA', 'E_SIMULADO', 'E_VERIFICACION'] as $c) comprobar("Rechazo por $c", str_contains($codigos, $c));

echo PHP_EOL . ($fallos ? "$fallos prueba(s) fallaron." : 'Todas las pruebas pasaron.') . PHP_EOL;
exit($fallos ? 1 : 0);
