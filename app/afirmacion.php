<?php
// P4 · Registrar o corregir afirmación (R-01, R-11, R-13).
// INV-1: no se guarda sin fuente. INV-6: corregir = insertar versión nueva + anterior a histórico.
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/Validador.php';

$errores = [];
$exito = null;
$total = fn() => (int)fila('SELECT COUNT(*) AS n FROM afirmacion')['n'];

$corregirId = (int)($_GET['corregir'] ?? $_POST['corregir'] ?? 0);
$original = $corregirId ? fila('SELECT * FROM afirmacion WHERE id = ? AND es_historico = 0', [$corregirId]) : null;
if ($corregirId && !$original) { $errores[] = 'La afirmación no existe o ya es histórica: solo se corrige la versión vigente.'; $corregirId = 0; }

// Sujetos disponibles (organización, cargos y personas)
$sujetos = [];
foreach (consulta('SELECT id, razon_social FROM organizacion') as $o) $sujetos["organizacion:{$o['id']}"] = ['Organización · ' . $o['razon_social'], false];
foreach (consulta('SELECT id, codigo, titulo_original, es_simulado FROM cargo ORDER BY codigo') as $c) $sujetos["cargo:{$c['id']}"] = ['Cargo · ' . $c['codigo'] . ' · ' . $c['titulo_original'], (bool)$c['es_simulado']];
foreach (consulta('SELECT id, codigo, nombre, es_simulada FROM persona ORDER BY codigo') as $p) $sujetos["persona:{$p['id']}"] = ['Persona · ' . $p['codigo'] . ' · ' . $p['nombre'], (bool)$p['es_simulada']];
$fuentes = consulta('SELECT id, codigo, titulo_documento, es_simulada FROM fuente ORDER BY es_simulada, codigo');

$d = [
    'sujeto'    => $original ? "{$original['sujeto_tipo']}:{$original['sujeto_id']}" : (isset($_GET['tipo'], $_GET['id']) ? $_GET['tipo'] . ':' . (int)$_GET['id'] : ''),
    'atributo'  => $original['atributo'] ?? '',
    'valor'     => $original['valor'] ?? '',
    'literal'   => $original['texto_literal'] ?? '',
    'fuente_id' => $original ? (string)$original['fuente_id'] : '',
    'evidencia' => $original['estado_evidencia'] ?? '',
    'vigencia'  => $original['estado_vigencia'] ?? 'vigente_con_evidencia',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $_) $d[$k] = trim((string)($_POST[$k] ?? ''));
    $antes = $total();

    if (!isset($sujetos[$d['sujeto']])) $errores[] = 'Elige el sujeto de la afirmación.';
    if ($d['atributo'] === '') $errores[] = 'El atributo es obligatorio.';
    if ($d['valor'] === '') $errores[] = 'El valor es obligatorio.';
    if ($e = Validador::fuente($d['fuente_id'])) $errores[] = $e;                        // INV-1
    if ($e = Validador::estados($d['evidencia'], $d['vigencia'])) $errores[] = $e;      // INV-5
    if ($original && $d['valor'] === $original['valor'] && $d['fuente_id'] === (string)$original['fuente_id']
        && $d['evidencia'] === $original['estado_evidencia']) {
        $errores[] = 'La corrección no cambia nada respecto de la versión vigente.';
    }
    // Regla 3.3: un dato sobre un sujeto simulado no se atribuye a una fuente real.
    if (!$errores && $sujetos[$d['sujeto']][1]) {
        $fu = fila('SELECT es_simulada FROM fuente WHERE id = ?', [(int)$d['fuente_id']]);
        if ($fu && !$fu['es_simulada']) $errores[] = 'E_FUENTE_REAL: un dato sobre un registro simulado debe apuntar a una fuente simulada (DEMO-).';
    }

    if ($errores) {
        $codigo = str_starts_with($errores[0], 'E_') ? strstr($errores[0], ':', true) : 'E_VALIDACION';
        Validador::registrarRechazo($codigo, implode(' | ', $errores), $d);
        $errores[] = 'No se guardó nada: el directorio sigue con ' . $antes . ' afirmaciones. El rechazo quedó registrado.';
    } else {
        [$tipo, $sid] = explode(':', $d['sujeto']);
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('INSERT INTO afirmacion (sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id,
                                   estado_evidencia, estado_vigencia, version, reemplaza_a_id)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$tipo, (int)$sid, $d['atributo'], $d['valor'], $d['literal'] !== '' ? $d['literal'] : null,
                          (int)$d['fuente_id'], $d['evidencia'], $d['vigencia'],
                          $original ? $original['version'] + 1 : 1, $original['id'] ?? null]);
            $nuevoId = (int)$pdo->lastInsertId();
            if ($original) {
                // INV-6: la versión anterior NO se modifica; solo pasa a histórico.
                $pdo->prepare("UPDATE afirmacion SET es_historico = 1, estado_vigencia = 'historico' WHERE id = ?")
                    ->execute([$original['id']]);
            }
            $pdo->commit();
            $exito = $original
                ? "Corrección guardada: versión " . ($original['version'] + 1) . " vigente (#$nuevoId); la versión {$original['version']} (#{$original['id']}) quedó como histórica."
                : "Afirmación #$nuevoId guardada.";
            $original = null; $corregirId = 0;
            $enlace = 'detalle.php?tipo=' . $tipo . '&id=' . (int)$sid;
        } catch (PDOException $ex) {
            $pdo->rollBack();
            registrar_error($ex);
            $errores[] = 'La base de datos rechazó la operación: ' . mensaje_seguro($ex);
        }
    }
}

function op(string $v, string $t, string $actual): string
{
    return '<option value="' . h($v) . '"' . ($v === $actual ? ' selected' : '') . '>' . h($t) . '</option>';
}

cabecera($corregirId ? 'Corregir afirmación #' . $corregirId : 'Registrar afirmación', 'afirmacion');
if ($exito) { aviso('exito', $exito); echo '<p><a class="boton" href="' . h($enlace) . '">Ver detalle con historial</a></p>'; }
foreach ($errores as $e) aviso('error', $e);
if ($original): ?>
<div class="tarjeta"><b>Versión vigente (v<?= (int)$original['version'] ?>):</b> <?= h($original['atributo']) ?> = <?= h($original['valor']) ?>
  <?= etiqueta_evidencia($original['estado_evidencia']) ?>
  <p class="nota">Al guardar se crea la versión <?= (int)$original['version'] + 1 ?>; la actual pasa a histórico y no se borra ni se modifica.</p></div>
<?php endif; ?>
<form method="post" class="formulario" novalidate>
  <?php if ($corregirId): ?><input type="hidden" name="corregir" value="<?= $corregirId ?>"><?php endif; ?>
  <label>Sujeto *
    <select name="sujeto" <?= $corregirId ? 'disabled' : '' ?>><option value="">— Elige —</option>
      <?php foreach ($sujetos as $k => [$t, $sim]) echo op($k, $t . ($sim ? ' (Simulado)' : ''), $d['sujeto']); ?>
    </select></label>
  <?php if ($corregirId): ?><input type="hidden" name="sujeto" value="<?= h($d['sujeto']) ?>"><?php endif; ?>
  <label>Atributo * <input name="atributo" value="<?= h($d['atributo']) ?>" <?= $corregirId ? 'readonly' : '' ?> placeholder="funcion, sede, titulo…"></label>
  <label>Valor * <input name="valor" value="<?= h($d['valor']) ?>"></label>
  <label>Texto literal de la fuente <input name="literal" value="<?= h($d['literal']) ?>"></label>
  <label>Fuente * <small>(obligatoria: INV-1)</small>
    <select name="fuente_id"><option value="">— Sin fuente —</option>
      <?php foreach ($fuentes as $f) echo op((string)$f['id'], $f['codigo'] . ' · ' . $f['titulo_documento'] . ($f['es_simulada'] ? ' (Simulado)' : ' (Oficial real)'), $d['fuente_id']); ?>
    </select></label>
  <label>Estado de evidencia *
    <select name="evidencia"><option value="">— Elige —</option>
      <?php foreach (ESTADOS_EVIDENCIA as $k => $t) echo op($k, $t, $d['evidencia']); ?>
    </select></label>
  <label>Vigencia *
    <select name="vigencia">
      <?php foreach (array_diff_key(ESTADOS_VIGENCIA, ['historico' => 1]) as $k => $t) echo op($k, $t, $d['vigencia']); ?>
    </select></label>
  <button type="submit"><?= $corregirId ? 'Guardar como nueva versión' : 'Guardar afirmación' ?></button>
</form>
<?php pie();
