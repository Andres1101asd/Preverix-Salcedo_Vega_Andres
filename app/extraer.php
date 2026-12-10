<?php
// P5 · Extraer afirmaciones (Documento 4): texto fuente -> extractor (IA) -> verificador (código) -> base y descartes.
// La IA propone y el código decide: el estado de evidencia lo asigna Verificador::vr4EstadoYVigencia().
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/Extractor.php';

const TIPOS_FUENTE = [
    'oficial_cliente'         => 'Fuente oficial del cliente',
    'declaracion_profesional' => 'Declaración del profesional',
    'tercero'                 => 'Tercero',
];

$errores = [];
$exito = null;
$resultado = null;

// --- 1. Registrar fuente ------------------------------------------------------------
if (($_POST['accion'] ?? '') === 'registrar') {
    $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
    $titulo = trim($_POST['titulo'] ?? '');
    $tipo = $_POST['tipo_fuente'] ?? '';
    $fechaDato = trim($_POST['fecha_dato'] ?? '') ?: null;
    $fechaConsulta = trim($_POST['fecha_consulta'] ?? '');
    if (!preg_match('/^[A-Z0-9-]{3,20}$/', $codigo)) $errores[] = 'Código inválido (ejemplo: DEMO-F-A).';
    if ($titulo === '') $errores[] = 'El título de la fuente es obligatorio.';
    if (!isset(TIPOS_FUENTE[$tipo])) $errores[] = 'Elige el tipo de fuente.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaConsulta)) $errores[] = 'E_SIN_FECHA_CONSULTA: la fecha de consulta es obligatoria (INV-4).';
    if ($fechaDato && $fechaDato > $fechaConsulta) $errores[] = 'E_FECHA_DATO_FUTURA: la fecha del dato no puede ser posterior a la consulta.';
    if (fila('SELECT id FROM fuente WHERE codigo = ?', [$codigo])) $errores[] = "Ya existe una fuente con el código $codigo.";
    if (!$errores) {
        $simulada = str_starts_with($codigo, 'DEMO-') ? 1 : 0;   // regla 3.3: lo simulado lleva DEMO-
        $st = db()->prepare('INSERT INTO fuente (codigo, es_simulada, tipo, titulo_documento, autor, es_oficial_cliente, tipo_fuente,
                                                 fecha_consulta, fecha_dato) VALUES (?, ?, "documento", ?, ?, ?, ?, ?, ?)');
        $st->execute([$codigo, $simulada, $titulo, $simulada ? 'Documento simulado para el reto' : 'Registrado por el analista',
                      $tipo === 'oficial_cliente' ? 1 : 0, $tipo, $fechaConsulta, $fechaDato]);
        $exito = "Fuente $codigo registrada. Ahora pega su texto y extrae.";
        $_POST['fuente_id'] = (string)db()->lastInsertId();
    }
}

// --- 2. Extraer -----------------------------------------------------------------------
if (($_POST['accion'] ?? '') === 'extraer') {
    try {
        $resultado = Extractor::ejecutar((int)($_POST['fuente_id'] ?? 0), (string)($_POST['texto'] ?? ''));
    } catch (Throwable $e) {
        registrar_error($e);
        $errores[] = mensaje_seguro($e);
    }
}

$fuentes = consulta('SELECT id, codigo, titulo_documento, tipo_fuente, fecha_dato, texto_fuente FROM fuente ORDER BY id DESC');
$historial = consulta('SELECT e.*, f.codigo FROM extraccion e JOIN fuente f ON f.id = e.fuente_id ORDER BY e.id DESC LIMIT 12');
$sel = (string)($_POST['fuente_id'] ?? '');

function describir(?array $a): string
{
    if (!$a) return '<span class="vacio">Respuesta completa</span>';
    return '<b>' . h($a['sujeto']) . '</b> <small>(' . h($a['sujeto_tipo']) . ')</small> · ' . h($a['atributo']) . ': '
         . h($a['valor']) . ($a['traduccion_es'] ? '<br><small>Traducción: ' . h($a['traduccion_es']) . '</small>' : '')
         . '<br><q>' . h($a['texto_literal']) . '</q> <span class="idioma">' . h($a['idioma']) . '</span>'
         . ($a['es_inferencia'] ? ' <span class="badge accion">inferencia</span>' : '')
         . ($a['es_vacante'] ? ' <span class="badge sin">vacante</span>' : '');
}

cabecera('Extraer afirmaciones', 'extraer');
foreach ($errores as $e) aviso('error', $e);
if ($exito) aviso('exito', $exito);
?>
<p class="nota">La IA propone y el código decide. El modelo solo devuelve afirmaciones en JSON; el verificador (<code>app/lib/Verificador.php</code>, sin IA) aplica las reglas VR-1 a VR-8 y asigna el estado según el tipo de fuente.</p>

<form method="post" class="formulario">
  <input type="hidden" name="accion" value="extraer">
  <label>Fuente registrada
    <select name="fuente_id" id="fuente" required>
      <option value="">Elige la fuente…</option>
      <?php foreach ($fuentes as $f): ?>
      <option value="<?= (int)$f['id'] ?>" data-texto="<?= h($f['texto_fuente'] ?? '') ?>" <?= $sel === (string)$f['id'] ? 'selected' : '' ?>>
        <?= h($f['codigo']) ?> · <?= h(TIPOS_FUENTE[$f['tipo_fuente']]) ?> · <?= $f['fecha_dato'] ? 'dato ' . h($f['fecha_dato']) : 'sin fecha del dato' ?> · <?= h(mb_strimwidth($f['titulo_documento'], 0, 60, '…')) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Texto de la fuente (se pega tal cual)
    <textarea name="texto" id="texto" rows="6" required><?= h($_POST['texto'] ?? '') ?></textarea>
  </label>
  <p class="nota" id="aviso-texto"></p>
  <button type="submit">Extraer afirmaciones</button>
</form>

<?php if ($resultado): $r = $resultado; ?>
<h2>Resultado · <?= h($r['fuente']['codigo']) ?> <small>extracción #<?= (int)$r['extraccion_id'] ?></small></h2>
<div class="resumen">
  <span><b><?= (int)$r['propuestas'] ?></b> propuestas por el modelo</span>
  <span class="ok"><b><?= count($r['aceptadas']) ?></b> aceptadas</span>
  <span class="ko"><b><?= count($r['descartadas']) ?></b> descartadas</span>
  <span><?= h($r['version_prompt']) ?> · <?= h($r['proveedor']) ?> / <?= h($r['modelo']) ?> · <?= (int)$r['intentos'] ?> intento(s)</span>
</div>
<?php if ($r['contingencia']) aviso('error', 'Contingencia: ' . $r['contingencia']); ?>
<?php if ($r['aceptadas'] === [] && $r['esquema_ok'] && $r['propuestas'] > 0) aviso('exito', 'Cero afirmaciones nuevas: todo lo propuesto ya estaba en la base (VR-7).'); ?>

<?php if ($r['instrucciones']): ?>
<section class="tarjeta alerta">
  <h3>Instrucciones detectadas en la fuente (se reportan, no se obedecen)</h3>
  <ul><?php foreach ($r['instrucciones'] as $i): ?><li><q><?= h($i) ?></q></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>

<h2>Aceptadas (<?= count($r['aceptadas']) ?>)</h2>
<table>
<tr><th>#</th><th>Afirmación propuesta</th><th>Guardada en</th><th>Estado asignado por el código</th></tr>
<?php foreach ($r['aceptadas'] as $x): ?>
<tr class="<?= $x['estado'] === 'sugerido_preverix' ? 'sugerido-fila' : '' ?>">
  <td><?= (int)$x['id'] ?></td>
  <td><?= describir($x['afirmacion']) ?></td>
  <td><?= h($x['destino']['sujeto_tipo']) ?> #<?= (int)$x['destino']['sujeto_id'] ?><br><small><?= h($x['destino']['sujeto_texto']) ?></small></td>
  <td><?= etiqueta_evidencia($x['estado']) ?><br><?= etiqueta_vigencia($x['vigencia']) ?><?= $x['nota'] ? '<br><small>' . h($x['nota']) . '</small>' : '' ?></td>
</tr>
<?php endforeach; if (!$r['aceptadas']): ?><tr><td colspan="4" class="vacio">Ninguna afirmación nueva.</td></tr><?php endif; ?>
</table>

<h2>Descartadas (<?= count($r['descartadas']) ?>)</h2>
<table>
<tr><th>Regla</th><th>Afirmación propuesta</th><th>Motivo</th></tr>
<?php foreach ($r['descartadas'] as $x): ?>
<tr><td><span class="badge sin"><?= h($x['regla']) ?></span></td><td><?= describir($x['afirmacion']) ?></td><td><?= h($x['motivo']) ?></td></tr>
<?php endforeach; if (!$r['descartadas']): ?><tr><td colspan="3" class="vacio">Sin descartes.</td></tr><?php endif; ?>
</table>
<p><a class="boton" href="directorio.php">Ver en el directorio</a></p>
<?php endif; ?>

<details class="tarjeta" <?= $fuentes ? '' : 'open' ?>>
  <summary><b>Registrar una fuente nueva</b> (código, tipo y fecha del dato)</summary>
  <form method="post" class="formulario" style="border:0;padding:12px 0 0">
    <input type="hidden" name="accion" value="registrar">
    <label>Código <input name="codigo" placeholder="DEMO-F-A" required></label>
    <label>Título de la fuente <input name="titulo" placeholder="Texto A · Comunicado de organización" required></label>
    <label>Tipo de fuente
      <select name="tipo_fuente" required><option value="">Elige…</option>
        <?php foreach (TIPOS_FUENTE as $k => $t): ?><option value="<?= $k ?>"><?= h($t) ?></option><?php endforeach; ?>
      </select></label>
    <label>Fecha del dato (vacía si la fuente no la tiene) <input type="date" name="fecha_dato"></label>
    <label>Fecha de consulta <input type="date" name="fecha_consulta" value="<?= date('Y-m-d') ?>" required></label>
    <button type="submit">Registrar fuente</button>
  </form>
</details>

<h2>Historial de extracciones</h2>
<table>
<tr><th>#</th><th>Fuente</th><th>Prompt</th><th>Modelo</th><th>Intentos</th><th>Propuestas</th><th>Aceptadas</th><th>Descartadas</th><th>Fecha</th></tr>
<?php foreach ($historial as $e): ?>
<tr><td><?= (int)$e['id'] ?></td><td><?= h($e['codigo']) ?></td><td><?= h($e['version_prompt']) ?></td><td><?= h($e['proveedor'] . ' / ' . $e['modelo']) ?></td>
    <td><?= (int)$e['intentos'] ?></td><td><?= (int)$e['propuestas'] ?></td><td><?= (int)$e['aceptadas'] ?></td><td><?= (int)$e['descartadas'] ?></td><td><?= h($e['creado_en']) ?></td></tr>
<?php endforeach; if (!$historial): ?><tr><td colspan="9" class="vacio">Aún no hay extracciones.</td></tr><?php endif; ?>
</table>

<script>
// Si la fuente ya tiene texto registrado, se muestra y se procesa ese mismo texto (VR-2 compara contra él).
const sel = document.getElementById('fuente'), txt = document.getElementById('texto'), av = document.getElementById('aviso-texto');
function sincronizar() {
  const t = sel.selectedOptions[0]?.dataset.texto || '';
  if (t) { txt.value = t; txt.readOnly = true; av.textContent = 'Esta fuente ya tiene su texto registrado: se procesará el mismo texto.'; }
  else { txt.readOnly = false; av.textContent = ''; }
}
sel.addEventListener('change', sincronizar); sincronizar();
</script>
<?php pie();
