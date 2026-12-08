<?php
// P6 · Auditor de vacíos y mapa familia × nivel (Documento 5, sección 3 y 3.1). Pruebas A1 y A2.
// El estado de cada celda lo decide app/lib/Auditor.php (código, sin IA).
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/vistas_dia5.php';

$simular = ($_GET['simular'] ?? '') === 'cubierto';
$aud = $simular ? Auditor::simularTodoCubierto() : Auditor::ejecutar();
$celdaId = (int)($_GET['celda'] ?? 0);

cabecera('Auditor de vacíos y mapa', 'mapa');
?>
<p class="nota">El auditor es código sin IA (<code>app/lib/Auditor.php</code>): recorre las nueve celdas de la matriz del D0 y cuenta las afirmaciones vigentes de los cargos de cada familia y nivel. Ejecutado el <?= h(date('Y-m-d H:i:s')) ?>.</p>
<p>
  <a class="boton" href="mapa.php?ejecutar=1">Ejecutar auditor sobre la base</a>
  <a class="boton secundario" href="mapa.php?simular=cubierto">A2 · Simular que todas las celdas tienen evidencia</a>
  <a href="api/auditoria.php" target="_blank">Ver JSON del auditor</a>
</p>
<?php if ($simular) aviso('error', $aud['simulacion']); ?>
<?php if (isset($_GET['ejecutar'])) aviso('exito', 'Auditor ejecutado el ' . date('Y-m-d H:i:s') . ': ' . $aud['total_vacios'] . ' vacío(s) en ' . $aud['total_celdas'] . ' celdas.'); ?>

<h2>Mapa familia × nivel</h2>
<?= mapa_html($aud, true, $celdaId ?: null) ?>

<h2>Vacíos detectados <small><?= $aud['total_vacios'] ?> de <?= $aud['total_celdas'] ?> celdas</small></h2>
<?= vacios_html($aud) ?>

<?php
$celda = null;
foreach ($aud['celdas'] as $c) if ($c['celda_id'] === $celdaId) $celda = $c;
if ($celda):
    $cargos = consulta('SELECT c.id, c.codigo, c.titulo_original, c.idioma, c.titulo_traducido, c.es_simulado,
                               (SELECT GROUP_CONCAT(CONCAT(p.codigo, " · ", p.nombre) SEPARATOR ", ")
                                  FROM vinculo v JOIN persona p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares
                          FROM cargo c WHERE c.familia = ? AND c.nivel = ? ORDER BY c.codigo', [$celda['familia'], $celda['nivel']]); ?>
<h2 id="cargos">Cargos de la celda <?= h($celda['celda']) ?> <small><?= h($celda['estado_texto']) ?></small></h2>
<?php if (!$cargos): ?><p class="vacio">Sin cargos registrados en esta celda. Un vacío no demuestra que el cargo no exista.</p><?php endif; ?>
<table>
<tr><th>Cargo</th><th>Título original</th><th>Titular</th><th>Evidencia (afirmaciones vigentes)</th></tr>
<?php foreach ($cargos as $c):
    $afs = consulta('SELECT a.id, a.atributo, a.valor, a.estado_evidencia, a.estado_vigencia, f.codigo AS fuente
                       FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
                      WHERE a.es_historico = 0 AND ((a.sujeto_tipo = "cargo" AND a.sujeto_id = ?)
                         OR (a.sujeto_tipo = "vinculo" AND a.sujeto_id IN (SELECT v.id FROM vinculo v WHERE v.cargo_id = ?)))
                      ORDER BY a.id', [$c['id'], $c['id']]); ?>
<tr>
  <td><a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>"><?= h($c['codigo']) ?></a> <?= etiqueta_simulado((bool)$c['es_simulado']) ?></td>
  <td><?= h($c['titulo_original']) ?> <span class="idioma"><?= h($c['idioma']) ?></span><?= $c['titulo_traducido'] ? '<br><small>' . h($c['titulo_traducido']) . '</small>' : '' ?></td>
  <td><?= $c['titulares'] ? h($c['titulares']) : '<span class="badge sin">Sin titular registrado</span>' ?></td>
  <td><?php if (!$afs) echo '<span class="vacio">Sin afirmaciones vigentes</span>'; ?>
    <ul class="afirmaciones"><?php foreach ($afs as $a): ?>
      <li<?= $a['estado_evidencia'] === 'sugerido_preverix' ? ' class="sugerido-fila"' : '' ?>><b>AF-<?= (int)$a['id'] ?></b> · <?= h($a['atributo']) ?>: <?= h($a['valor']) ?>
        <?= etiqueta_evidencia($a['estado_evidencia']) ?> <?= etiqueta_vigencia($a['estado_vigencia']) ?> <span class="fuente-cod">· <?= h($a['fuente']) ?></span></li>
    <?php endforeach; ?></ul></td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p class="nota">Haz clic en una celda del mapa para ver sus cargos con su evidencia.</p>
<?php endif; pie();
