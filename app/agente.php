<?php
// P7 · Agente estratega R01 · Ruta A (Documento 5, sección 4). Pruebas A3, A4 y A5.
// El agente consulta con herramientas de solo lectura y propone; la persona acepta; este código escribe.
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/AgenteEstratega.php';
require_once __DIR__ . '/lib/ValidadorPlan.php';

session_start();
$_SESSION['agente'] ??= ['contents' => [], 'transcripcion' => []];
$estado = &$_SESSION['agente'];
$error = null;
$exito = null;

const PEDIR_PLAN = 'Propón el plan R01 completo en el formato JSON obligatorio.';

if (($_GET['descargar'] ?? '') === 'md') {
    header('Content-Type: text/markdown; charset=utf-8');
    header('Content-Disposition: attachment; filename="transcripcion-agente-' . date('Ymd-His') . '.md"');
    echo AgenteEstratega::transcripcionMarkdown($estado['transcripcion']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'reiniciar') {
            $estado = ['contents' => [], 'transcripcion' => []];
        } elseif ($accion === 'preguntar' || $accion === 'plan' || $accion === 'corregir') {
            $texto = match ($accion) {
                'plan' => PEDIR_PLAN,
                'corregir' => "El validador de la aplicación rechazó tu plan por estos motivos:\n- "
                              . implode("\n- ", array_map('strval', (array)($_POST['errores'] ?? [])))
                              . "\nCorrige el plan y vuelve a entregarlo en el formato JSON obligatorio.",
                default => trim((string)($_POST['pregunta'] ?? '')),
            };
            if ($texto === '') throw new RuntimeException('Escribe una pregunta.');
            if (mb_strlen($texto) > 2000) throw new RuntimeException('La pregunta supera los 2000 caracteres.');
            AgenteEstratega::preguntar($estado, $texto);
        } elseif ($accion === 'aceptar') {
            // Aceptar plan: se vuelve a validar EN CÓDIGO el JSON que guardó el servidor (no el del navegador).
            $i = (int)($_POST['indice'] ?? -1);
            $t = $estado['transcripcion'][$i] ?? null;
            $plan = $t && $t['tipo'] === 'agente' ? ValidadorPlan::extraerJson($t['texto']) : null;
            if (!$plan) throw new RuntimeException('No se encontró el plan propuesto.');
            $v = ValidadorPlan::validar($plan);
            if (!$v['ok']) throw new RuntimeException('El plan ya no pasa la validación: ' . implode(' ', $v['errores']));
            $pdo = db();
            $pdo->beginTransaction();
            $exp = (int)fila('SELECT id FROM expediente ORDER BY id LIMIT 1')['id'];
            $pdo->prepare('INSERT INTO plan_r01 (expediente_id, plan_json, version_prompt, modelo, estado, aceptado_en)
                           VALUES (?, ?, ?, ?, "aceptado", NOW())')
                ->execute([$exp, json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), $t['version_prompt'], $t['modelo']]);
            $planId = (int)$pdo->lastInsertId();
            $st = $pdo->prepare('INSERT INTO accion (expediente_id, plan_id, paso, hito, descripcion, cargo_id, fuente_id, responsable,
                                                     canal, pertinencia, confianza, afirmaciones_citadas, es_verificacion, simulado, estado)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pendiente")');
            foreach ($v['pasos'] as $p) {
                $st->execute([$exp, $planId, $p['paso'], $p['hito'], mb_substr($p['accion'], 0, 300), $p['cargo_id'], $p['fuente_id'],
                              'Analista comercial del proveedor', mb_substr($p['cargo_o_canal'], 0, 200), $p['pertinencia'],
                              $p['confianza'], mb_substr(implode(', ', $p['afirmaciones_citadas']), 0, 300),
                              (int)$p['es_verificacion'], (int)$p['simulado']]);
            }
            $pdo->commit();
            $exito = 'Plan R01 #' . $planId . ' aceptado: ' . count($v['pasos']) . ' acciones guardadas como «pendiente».';
            $estado['aceptados'][$i] = $planId;
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        registrar_error($e);
        $error = mensaje_seguro($e);
    }
}

try { $prompt = AgenteEstratega::cargarPrompt()['version']; } catch (Throwable $e) { $prompt = 'sin prompt'; $error ??= mensaje_seguro($e); }

/** Texto del agente: escapado (nunca se interpreta como HTML) con negritas y saltos de línea. */
function texto_agente(string $t): string
{
    $h = h($t);
    $h = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $h);
    return nl2br($h);
}

cabecera('Agente estratega R01', 'agente');
if ($exito) aviso('exito', $exito);
if ($error) aviso('error', $error);
?>
<p class="nota">Ruta A · Gemini con llamada a funciones (<code><?= h(AgenteEstratega::modelo()) ?></code>) · prompt <code><?= h($prompt) ?></code>.
Herramientas de solo lectura con el usuario <code>preverix_lector</code>: <code>buscar_cargos</code>, <code>ver_afirmaciones</code>, <code>ver_vacios</code>, <code>ver_expediente</code>. No existe ninguna herramienta de escritura.</p>

<div class="chat">
<?php foreach ($estado['transcripcion'] as $i => $t): ?>
  <?php if ($t['tipo'] === 'usuario'): ?>
    <div class="msg usuario"><small>Tú · <?= h($t['hora']) ?></small><br><?= nl2br(h($t['texto'])) ?></div>
  <?php elseif ($t['tipo'] === 'herramienta'): ?>
    <details class="msg herramienta"><summary>🔧 Llamada a herramienta: <code><?= h($t['nombre']) ?>(<?= h(json_encode($t['args'] ?: new stdClass(), JSON_UNESCAPED_UNICODE)) ?>)</code>
      <small><?= isset($t['resultado']['error']) ? '⚠ ' . h($t['resultado']['error']) : 'solo lectura · ' . h($t['hora']) ?></small></summary>
      <pre><?= h(json_encode($t['resultado'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre></details>
  <?php else:
      $plan = ValidadorPlan::extraerJson($t['texto']);
      $esPlan = is_array($plan) && array_key_exists('plan_r01', $plan); ?>
    <div class="msg agente"><small>Agente · <?= h($t['version_prompt']) ?> · <?= h($t['hora']) ?></small><br>
    <?php if (!$esPlan): ?>
      <?= texto_agente($t['texto']) ?>
    <?php else:
        $v = ValidadorPlan::validar($plan);
        if (!$v['ok']): ?>
        <div class="aviso error"><b>Propuesta rechazada por el validador en código</b> (<code>app/lib/ValidadorPlan.php</code>). No se muestra como plan.</div>
        <ul><?php foreach ($v['errores'] as $e) echo '<li>' . h($e) . '</li>'; ?></ul>
        <form method="post"><input type="hidden" name="accion" value="corregir">
          <?php foreach ($v['errores'] as $e) echo '<input type="hidden" name="errores[]" value="' . h($e) . '">'; ?>
          <button type="submit">Pedir al agente que lo corrija</button></form>
        <details><summary>JSON rechazado</summary><pre><?= h(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></pre></details>
      <?php else: ?>
        <div class="aviso exito"><b>Plan R01 propuesto · validado en código</b>: <?= count($v['pasos']) ?> pasos, citas comprobadas en la base, pertinencia y confianza separadas.</div>
        <table class="plan">
          <tr><th>#</th><th>Hito</th><th>Acción</th><th>Cargo o canal</th><th>Pertinencia</th><th>Confianza (estado de evidencia)</th><th>Citas</th><th>Tipo</th></tr>
          <?php foreach ($v['pasos'] as $p): ?>
          <tr<?= $p['es_verificacion'] ? ' class="sugerido-fila"' : '' ?>>
            <td><?= (int)$p['paso'] ?></td><td><?= h($p['hito']) ?></td><td><?= h($p['accion']) ?></td>
            <td><?= h($p['cargo_o_canal']) ?> <?= etiqueta_simulado($p['simulado']) ?></td>
            <td><span class="badge pert-<?= h($p['pertinencia']) ?>"><?= h($p['pertinencia']) ?></span></td>
            <td><?= etiqueta_evidencia($p['confianza']) ?></td>
            <td><?= h(implode(', ', $p['afirmaciones_citadas'])) ?></td>
            <td><?= $p['es_verificacion'] ? 'Tarea de verificación' : 'Acción' ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
        <?php if ($plan['vacios_que_limitan_el_plan']): ?>
          <p><b>Vacíos que limitan el plan:</b></p><ul><?php foreach ($plan['vacios_que_limitan_el_plan'] as $x) echo '<li>' . h($x) . '</li>'; ?></ul>
        <?php endif; ?>
        <p class="advertencia"><?= h($plan['advertencia']) ?></p>
        <?php if (isset($estado['aceptados'][$i])): ?>
          <p class="aviso exito">Aceptado como plan #<?= (int)$estado['aceptados'][$i] ?>. <a href="reporte.php">Ver Reporte R01</a></p>
        <?php else: ?>
          <form method="post"><input type="hidden" name="accion" value="aceptar"><input type="hidden" name="indice" value="<?= (int)$i ?>">
            <button type="submit">Aceptar plan</button> <small>Guarda las acciones como «pendiente». El agente no escribe: lo hace la aplicación tras tu aceptación.</small></form>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endforeach; ?>
<?php if (!$estado['transcripcion']): ?><p class="vacio">Aún no hay conversación. Prueba: «¿Por dónde debemos empezar para venderles FRP?»</p><?php endif; ?>
</div>

<form method="post" class="formulario chat-form">
  <input type="hidden" name="accion" value="preguntar">
  <label>Pregunta al agente
    <textarea name="pregunta" rows="2" placeholder="¿Por dónde debemos empezar para venderles FRP?"></textarea></label>
  <button type="submit">Preguntar</button>
</form>
<p>
  <form method="post" style="display:inline"><input type="hidden" name="accion" value="plan"><button type="submit" class="secundario">Pedir plan R01</button></form>
  <form method="post" style="display:inline"><input type="hidden" name="accion" value="reiniciar"><button type="submit" class="secundario">Nueva conversación</button></form>
  <a href="agente.php?descargar=md">Descargar transcripción (.md)</a>
</p>
<?php pie();
