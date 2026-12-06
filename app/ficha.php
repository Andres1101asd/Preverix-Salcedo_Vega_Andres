<?php
// P1 · Ficha de expediente: crea y edita el único expediente del PMV (R-09, R-10).
require_once __DIR__ . '/lib/layout.php';

$errores = [];
$ok = false;
$exp = fila('SELECT * FROM expediente ORDER BY id LIMIT 1');
$orgs = consulta('SELECT id, razon_social FROM organizacion ORDER BY razon_social');

$campos = ['organizacion_id', 'pais', 'oferta', 'objetivo', 'profundidad', 'justificacion_profundidad',
           'modo', 'justificacion_modo', 'formato_reporte', 'justificacion_formato'];
$datos = $exp ?? array_fill_keys($campos, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $c) {
        $datos[$c] = trim((string)($_POST[$c] ?? ''));
    }
    $obligatorios = [
        'organizacion_id' => 'Cliente', 'pais' => 'País', 'oferta' => 'Oferta', 'objetivo' => 'Objetivo',
        'justificacion_profundidad' => 'Justificación de la profundidad',
        'justificacion_modo' => 'Justificación del modo',
        'justificacion_formato' => 'Justificación del formato',
    ];
    foreach ($obligatorios as $c => $nombre) {
        if ($datos[$c] === '') {
            $errores[] = "El campo «{$nombre}» es obligatorio.";
        }
    }
    if (!in_array($datos['profundidad'], ['estandar', 'ampliada'], true)) $errores[] = 'Elige la profundidad.';
    if (!in_array($datos['modo'], ['desde_cero', 'continuidad'], true)) $errores[] = 'Elige el modo.';
    if (!in_array($datos['formato_reporte'], ['pdf', 'json', 'pdf_json'], true)) $errores[] = 'Elige el formato del reporte.';

    if (!$errores) {
        $valores = array_map(fn($c) => $datos[$c], $campos);
        if ($exp) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", $campos));
            $st = db()->prepare("UPDATE expediente SET $set WHERE id = ?");
            $st->execute([...$valores, $exp['id']]);
        } else {
            $st = db()->prepare('INSERT INTO expediente (' . implode(', ', $campos) . ') VALUES (' . rtrim(str_repeat('?, ', count($campos)), ', ') . ')');
            $st->execute($valores);
        }
        $ok = true;
        $exp = fila('SELECT * FROM expediente ORDER BY id LIMIT 1');
        $datos = $exp;
    }
}

function opcion(string $valor, string $texto, string $actual): string
{
    return '<option value="' . h($valor) . '"' . ($valor === $actual ? ' selected' : '') . '>' . h($texto) . '</option>';
}

cabecera($exp ? 'Ficha de expediente' : 'Crear expediente', 'ficha');
if ($ok) aviso('exito', 'Expediente guardado.');
foreach ($errores as $e) aviso('error', $e);
?>
<p class="nota">El PMV maneja un solo expediente activo. Ruta: R00 «Conocer la organización» → R01 «Conseguir mi primera cotización».</p>
<form method="post" class="formulario" novalidate>
  <fieldset><legend>Datos del caso</legend>
    <label>Cliente *
      <select name="organizacion_id">
        <option value="">— Elige —</option>
        <?php foreach ($orgs as $o) echo opcion((string)$o['id'], $o['razon_social'], (string)$datos['organizacion_id']); ?>
      </select></label>
    <label>País * <input name="pais" value="<?= h($datos['pais']) ?>"></label>
    <label>Oferta del proveedor * <input name="oferta" value="<?= h($datos['oferta']) ?>"></label>
    <label>Objetivo * <input name="objetivo" value="<?= h($datos['objetivo']) ?>"></label>
  </fieldset>
  <fieldset><legend>Decisiones del D0 (sección B)</legend>
    <label>Profundidad
      <select name="profundidad"><?= opcion('estandar', 'Estándar', (string)$datos['profundidad']) . opcion('ampliada', 'Ampliada', (string)$datos['profundidad']) ?></select></label>
    <label>Justificación * <input name="justificacion_profundidad" value="<?= h($datos['justificacion_profundidad']) ?>"></label>
    <label>Modo
      <select name="modo"><?= opcion('desde_cero', 'Desde cero', (string)$datos['modo']) . opcion('continuidad', 'Continuidad', (string)$datos['modo']) ?></select></label>
    <label>Justificación * <input name="justificacion_modo" value="<?= h($datos['justificacion_modo']) ?>"></label>
    <label>Formato del reporte
      <select name="formato_reporte"><?= opcion('pdf_json', 'PDF + JSON', (string)$datos['formato_reporte']) . opcion('pdf', 'PDF', (string)$datos['formato_reporte']) . opcion('json', 'JSON', (string)$datos['formato_reporte']) ?></select></label>
    <label>Justificación * <input name="justificacion_formato" value="<?= h($datos['justificacion_formato']) ?>"></label>
  </fieldset>
  <button type="submit"><?= $exp ? 'Guardar cambios' : 'Crear expediente' ?></button>
</form>
<?php if ($exp):
    $acciones = consulta('SELECT paso, hito, descripcion, canal, estado FROM accion WHERE expediente_id = ? ORDER BY paso', [$exp['id']]); ?>
<h2>Plan R01 · hitos</h2>
<table><tr><th>#</th><th>Hito</th><th>Descripción</th><th>Canal</th><th>Estado</th></tr>
<?php foreach ($acciones as $a): ?>
<tr><td><?= h((string)$a['paso']) ?></td><td><?= h($a['hito']) ?></td><td><?= h($a['descripcion']) ?></td><td><?= h($a['canal']) ?></td><td><span class="badge accion"><?= h($a['estado']) ?></span></td></tr>
<?php endforeach; ?>
</table>
<?php endif; pie();
