<?php
// P2 · Directorio: cargos y personas con estado de evidencia y vigencia (R-12, R-13, R-14).
require_once __DIR__ . '/lib/layout.php';

$f = [
    'familia'   => $_GET['familia'] ?? '',
    'nivel'     => $_GET['nivel'] ?? '',
    'evidencia' => $_GET['evidencia'] ?? '',
    'vigencia'  => $_GET['vigencia'] ?? '',
    'titular'   => $_GET['titular'] ?? '',
    'personas'  => $_GET['personas'] ?? '',
];
// Solo se aceptan valores de los catálogos: nada del usuario se concatena en el SQL.
if (!isset(FAMILIAS[$f['familia']])) $f['familia'] = '';
if (!isset(NIVELES[$f['nivel']])) $f['nivel'] = '';
if (!isset(ESTADOS_EVIDENCIA[$f['evidencia']])) $f['evidencia'] = '';
if (!isset(ESTADOS_VIGENCIA[$f['vigencia']])) $f['vigencia'] = '';

/** Afirmaciones vigentes (no históricas) de un sujeto, con el filtro de estado aplicado. */
function afirmaciones(string $tipo, int $id, array $f): array
{
    // Día 4: se muestra la fuente de cada dato; en personas se incluyen las afirmaciones de sus vínculos.
    $sql = 'SELECT a.id, a.sujeto_tipo, a.atributo, a.valor, a.sujeto_texto, a.traduccion_es, a.estado_evidencia, a.estado_vigencia, a.version,
                   f.codigo AS fuente_codigo
              FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
             WHERE ((a.sujeto_tipo = ? AND a.sujeto_id = ?)
                    OR (? = \'persona\' AND a.sujeto_tipo = \'vinculo\' AND a.sujeto_id IN (SELECT v.id FROM vinculo v WHERE v.persona_id = ?)))
               AND a.es_historico = 0';
    $p = [$tipo, $id, $tipo, $id];
    if ($f['evidencia'] !== '') { $sql .= ' AND a.estado_evidencia = ?'; $p[] = $f['evidencia']; }
    if ($f['vigencia'] !== '')  { $sql .= ' AND a.estado_vigencia = ?';  $p[] = $f['vigencia']; }
    return consulta($sql . ' ORDER BY a.atributo, a.id', $p);
}

function lista_afirmaciones(array $afs): string
{
    if (!$afs) return '<span class="vacio">Sin afirmaciones con este filtro</span>';
    $html = '<ul class="afirmaciones">';
    foreach ($afs as $a) {
        $cls = $a['estado_evidencia'] === 'sugerido_preverix' ? ' class="sugerido-fila"' : '';
        $sobre = ($a['sujeto_texto'] !== null && in_array($a['sujeto_tipo'], ['organizacion', 'vinculo'], true))
               ? ' <small>(' . h($a['sujeto_texto']) . ')</small>' : '';
        $html .= '<li' . $cls . '><b>' . h($a['atributo']) . ':</b>' . $sobre . ' ' . h($a['valor'])
               . ($a['traduccion_es'] ? ' <small>[es: ' . h($a['traduccion_es']) . ']</small>' : '') . ' '
               . etiqueta_evidencia($a['estado_evidencia']) . ' ' . etiqueta_vigencia($a['estado_vigencia'])
               . ($a['version'] > 1 ? ' <span class="badge version">v' . (int)$a['version'] . '</span>' : '')
               . ' <span class="fuente-cod">· ' . h($a['fuente_codigo']) . '</span></li>';
    }
    return $html . '</ul>';
}

$filtrandoEstado = $f['evidencia'] !== '' || $f['vigencia'] !== '';

// --- Cargos ---
$sql = 'SELECT c.*, (SELECT GROUP_CONCAT(CONCAT(p.codigo, " · ", p.nombre) SEPARATOR ", ")
                       FROM vinculo v JOIN persona p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares
          FROM cargo c WHERE 1 = 1';
$p = [];
if ($f['familia'] !== '') { $sql .= ' AND c.familia = ?'; $p[] = $f['familia']; }
if ($f['nivel'] !== '')   { $sql .= ' AND c.nivel = ?';   $p[] = $f['nivel']; }
if ($f['titular'] === 'sin') { $sql .= ' AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)'; }
$cargos = consulta($sql . ' ORDER BY FIELD(c.familia, "compras_bienes", "materiales_almacenes", "procura_proyectos", "otra"), FIELD(c.nivel, "gerencia", "jefatura", "profesional"), c.id', $p);

// --- Personas ---
$sql = 'SELECT p.*, (SELECT GROUP_CONCAT(c.titulo_original SEPARATOR ", ")
                       FROM vinculo v JOIN cargo c ON c.id = v.cargo_id WHERE v.persona_id = p.id) AS cargos
          FROM persona p WHERE 1 = 1';
if ($f['personas'] === 'sin') {
    $sql .= ' AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.persona_id = p.id AND v.cargo_id IS NOT NULL)';
}
$personas = consulta($sql . ' ORDER BY p.codigo');

$org = fila('SELECT * FROM organizacion ORDER BY id LIMIT 1');

function sel(string $nombre, array $opciones, string $actual, string $todos): string
{
    $html = '<select name="' . $nombre . '"><option value="">' . h($todos) . '</option>';
    foreach ($opciones as $v => $t) {
        $html .= '<option value="' . h($v) . '"' . ($v === $actual ? ' selected' : '') . '>' . h($t) . '</option>';
    }
    return $html . '</select>';
}

cabecera('Directorio y mapa', 'directorio');
?>
<form method="get" class="filtros">
  <?= sel('familia', array_diff_key(FAMILIAS, ['otra' => 1]), $f['familia'], 'Todas las familias') ?>
  <?= sel('nivel', NIVELES, $f['nivel'], 'Todos los niveles') ?>
  <?= sel('evidencia', ESTADOS_EVIDENCIA, $f['evidencia'], 'Todos los estados de evidencia') ?>
  <?= sel('vigencia', ESTADOS_VIGENCIA, $f['vigencia'], 'Toda vigencia') ?>
  <?= sel('titular', ['sin' => 'Solo cargos sin titular'], $f['titular'], 'Cargos: todos') ?>
  <?= sel('personas', ['sin' => 'Solo personas sin cargo'], $f['personas'], 'Personas: todas') ?>
  <button type="submit">Filtrar</button> <a href="directorio.php">Limpiar</a>
</form>

<?php if ($org):
    $afsOrg = afirmaciones('organizacion', (int)$org['id'], $f); ?>
<section class="tarjeta org">
  <h2><a href="detalle.php?tipo=organizacion&id=<?= (int)$org['id'] ?>"><?= h($org['razon_social']) ?></a>
      <small><?= h($org['dominio_oficial']) ?> · <?= h($org['pais']) ?> · organización real</small></h2>
  <?= lista_afirmaciones($afsOrg) ?>
</section>
<?php endif; ?>

<h2>Cargos (<?= count($cargos) ?>)</h2>
<table>
<tr><th>Código</th><th>Título original</th><th>Traducción</th><th>Familia · Nivel</th><th>Titular</th><th>Afirmaciones vigentes</th></tr>
<?php foreach ($cargos as $c):
    $afs = afirmaciones('cargo', (int)$c['id'], $f);
    if ($filtrandoEstado && !$afs) continue; ?>
<tr>
  <td><a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>"><?= h($c['codigo']) ?></a> <?= etiqueta_simulado((bool)$c['es_simulado']) ?></td>
  <td><?= h($c['titulo_original']) ?> <span class="idioma"><?= h($c['idioma']) ?></span></td>
  <td><?= $c['titulo_traducido'] !== null ? h($c['titulo_traducido']) : '<span class="vacio">—</span>' ?></td>
  <td><?= h(FAMILIAS[$c['familia']]) ?> · <?= h(NIVELES[$c['nivel']]) ?></td>
  <td><?= $c['titulares'] ? h($c['titulares']) : '<span class="badge sin">Sin titular registrado</span>' ?></td>
  <td><?= lista_afirmaciones($afs) ?></td>
</tr>
<?php endforeach; ?>
</table>

<h2>Personas (<?= count($personas) ?>)</h2>
<table>
<tr><th>Código</th><th>Nombre</th><th>Cargo(s)</th><th>Afirmaciones vigentes</th></tr>
<?php foreach ($personas as $pe):
    $afs = afirmaciones('persona', (int)$pe['id'], $f);
    if ($filtrandoEstado && !$afs) continue; ?>
<tr>
  <td><a href="detalle.php?tipo=persona&id=<?= (int)$pe['id'] ?>"><?= h($pe['codigo']) ?></a> <?= etiqueta_simulado((bool)$pe['es_simulada']) ?></td>
  <td><?= h($pe['nombre']) ?></td>
  <td><?= $pe['cargos'] ? h($pe['cargos']) : '<span class="badge sin">Sin cargo conocido</span>' ?></td>
  <td><?= lista_afirmaciones($afs) ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php pie();
