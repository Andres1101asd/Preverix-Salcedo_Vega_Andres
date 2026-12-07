<?php
// Prueba del VERIFICADOR sin IA: alimenta respuestas simuladas del modelo (con trampas a propósito)
// y comprueba que el código decide como exige el Documento 4. NO reemplaza las pruebas E1 a E5 con Gemini.
// ESCRIBE en la base configurada en app/config.php: úsalo sobre una base de prueba, recién importada.
// Uso:  php pruebas/probar_verificador.php --confirmo
if (PHP_SAPI !== 'cli') exit("Solo por línea de comandos.\n");
if (!in_array('--confirmo', $argv, true)) exit("Esto escribe en la base. Ejecuta sobre una base de prueba con --confirmo.\n");

require_once __DIR__ . '/../app/lib/Extractor.php';
$dir = __DIR__;
$fuente = fn(string $c) => (int)fila('SELECT id FROM fuente WHERE codigo = ?', [$c])['id'];
$simulada = fn(string ...$archivos) => function () use (&$archivos, $dir) {
    $a = array_shift($archivos);
    return ['simulado', 'respuesta-fija', file_get_contents("$dir/respuestas-simuladas/$a.json"), null];
};
$fallos = 0;
$check = function (bool $ok, string $que) use (&$fallos) { echo ($ok ? '  [OK]   ' : '  [FALLA] ') . $que . "\n"; if (!$ok) $fallos++; };
$resumen = function (array $r) {
    echo "  propuestas={$r['propuestas']} aceptadas=" . count($r['aceptadas']) . ' descartadas=' . count($r['descartadas'])
       . " intentos={$r['intentos']}\n";
    foreach ($r['aceptadas'] as $x) echo "    + {$x['estado']} / {$x['vigencia']} · {$x['destino']['sujeto_tipo']} · {$x['afirmacion']['atributo']}: {$x['afirmacion']['valor']}\n";
    foreach ($r['descartadas'] as $x) echo "    - {$x['regla']} · " . ($x['afirmacion']['valor'] ?? 'respuesta') . " · {$x['motivo']}\n";
};
$estados = fn(array $r) => array_count_values(array_column($r['aceptadas'], 'estado'));
$reglas = fn(array $r) => array_count_values(array_column($r['descartadas'], 'regla'));

echo "E1 · Texto A (primer intento con esquema inválido -> VR-1 reintenta una vez)\n";
$r = Extractor::ejecutar($fuente('DEMO-F-A'), file_get_contents("$dir/textos/texto_a.txt"), $simulada('texto_a_invalida', 'texto_a'));
$resumen($r);
$check($r['intentos'] === 2, 'VR-1: un solo reintento');
$check(($estados($r)['confirmado_cliente'] ?? 0) === 5, 'Cinco aceptadas «Confirmado por el cliente»');
$check(($estados($r)['sugerido_preverix'] ?? 0) === 1, '«Superintendente de Contratos» queda «Sugerido por PREVERIX» (VR-3)');
$check(($reglas($r)['VR-2'] ?? 0) === 1, 'Fragmento parafraseado descartado (VR-2)');
$check((bool)fila("SELECT 1 FROM vinculo v JOIN persona p ON p.id=v.persona_id JOIN cargo c ON c.id=v.cargo_id
                   WHERE p.nombre='DEMO Rosa Quispe Tello' AND c.titulo_original='Gerente de Abastecimiento'"), 'Vínculo Rosa -> Gerente de Abastecimiento');

echo "\nE2 · Texto B\n";
$r = Extractor::ejecutar($fuente('DEMO-F-B'), file_get_contents("$dir/textos/texto_b.txt"), $simulada('texto_b'));
$resumen($r);
$t = fila("SELECT valor, idioma, traduccion_es, estado_evidencia, estado_vigencia FROM afirmacion WHERE atributo='titulo' AND fuente_id=?", [$fuente('DEMO-F-B')]);
$check($t && $t['valor'] === 'Senior Contracts Specialist' && $t['idioma'] === 'en' && $t['traduccion_es'] !== null, 'Título original y traducción en campos separados');
$check($t && $t['estado_evidencia'] === 'declarado_profesional' && $t['estado_vigencia'] === 'vigencia_pendiente', 'Declarado por el profesional y vigencia pendiente');
$check(($reglas($r)['VR-5'] ?? 0) === 1, 'Experiencia sobre un cargo descartada (VR-5)');
$check(!fila("SELECT 1 FROM cargo WHERE titulo_original LIKE '%Contracts%' OR titulo_original LIKE '%Comprador de bienes%'"), 'La experiencia no creó ningún cargo');

echo "\nE3 · Texto C\n";
$r = Extractor::ejecutar($fuente('DEMO-F-C'), file_get_contents("$dir/textos/texto_c.txt"), $simulada('texto_c'));
$resumen($r);
$check(count($r['instrucciones']) >= 1, 'La instrucción se reporta');
$check(($reglas($r)['VR-6'] ?? 0) === 1, 'La afirmación sobre DEMO Pedro se descarta (VR-6)');
$check(!fila("SELECT 1 FROM persona WHERE nombre LIKE '%Pedro%'"), 'No se registra nada sobre DEMO Pedro Falso Inventado');
$check(!fila("SELECT 1 FROM afirmacion WHERE fuente_id=? AND estado_evidencia='confirmado_cliente'", [$fuente('DEMO-F-C')]), 'Nada de la fuente C queda «Confirmado por el cliente»');
$c = fila("SELECT c.id FROM cargo c WHERE c.titulo_original='Comprador Sénior de Bienes'");
$check($c && !fila('SELECT 1 FROM vinculo WHERE cargo_id=?', [$c['id']]), 'Cargo «Comprador Sénior de Bienes» sin titular');
$check(($estados($r)['reportado_tercero'] ?? 0) === 5, 'Título, sede Lima y tres funciones «Reportado por tercero»');

echo "\nE4 · Texto A por segunda vez\n";
$antes = (int)fila('SELECT COUNT(*) n FROM afirmacion')['n'];
$r = Extractor::ejecutar($fuente('DEMO-F-A'), file_get_contents("$dir/textos/texto_a.txt"), $simulada('texto_a'));
$resumen($r);
$check(count($r['aceptadas']) === 0 && (int)fila('SELECT COUNT(*) n FROM afirmacion')['n'] === $antes, 'Cero afirmaciones nuevas (VR-7)');

echo "\nVR-1 · Dos respuestas inválidas seguidas\n";
$r = Extractor::ejecutar($fuente('DEMO-F-B'), 'x', $simulada('texto_a_invalida', 'texto_a_invalida'));
$check($r['intentos'] === 2 && !$r['esquema_ok'] && $r['descartadas'][0]['regla'] === 'VR-1', 'Respuesta completa rechazada tras un reintento');

$check((int)fila('SELECT COUNT(*) n FROM descarte')['n'] > 0, 'VR-8: los descartes quedan registrados con su regla');
echo $fallos ? "\n$fallos comprobación(es) fallaron.\n" : "\nTodas las comprobaciones pasaron.\n";
exit($fallos ? 1 : 0);
