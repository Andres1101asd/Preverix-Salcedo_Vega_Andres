<?php
// P3 · Detalle con evidencia: afirmaciones atributo por atributo, con fuente, fechas e historial (R-02, R-05, R-11, R-13).
require_once __DIR__ . '/lib/layout.php';

$tipos = ['cargo' => 'cargo', 'persona' => 'persona', 'organizacion' => 'organizacion'];
$tipo = $tipos[$_GET['tipo'] ?? ''] ?? null;
$id = (int)($_GET['id'] ?? 0);
if (!$tipo || $id <= 0) { header('Location: directorio.php'); exit; }

$sujeto = fila("SELECT * FROM $tipo WHERE id = ?", [$id]);   // $tipo viene de una lista cerrada
if (!$sujeto) { header('Location: directorio.php'); exit; }

$afs = consulta('SELECT a.*, f.codigo AS f_codigo, f.titulo_documento, f.url, f.autor, f.seccion,
                        f.fecha_consulta, f.fecha_dato, f.es_simulada AS f_simulada, f.es_oficial_cliente
                   FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
                  WHERE (a.sujeto_tipo = ? AND a.sujeto_id = ?)
                     OR (? = \'persona\' AND a.sujeto_tipo = \'vinculo\' AND a.sujeto_id IN (SELECT v.id FROM vinculo v WHERE v.persona_id = ?))
                  ORDER BY a.atributo, a.es_historico, a.version DESC, a.id', [$tipo, $id, $tipo, $id]);
$porAtributo = [];
foreach ($afs as $a) $porAtributo[$a['atributo']][] = $a;

$titulo = match ($tipo) {
    'cargo' => 'Cargo ' . $sujeto['codigo'],
    'persona' => 'Persona ' . $sujeto['codigo'],
    default => $sujeto['razon_social'],
};
cabecera($titulo, 'directorio');
?>
<section class="tarjeta">
<?php if ($tipo === 'cargo'): ?>
  <p><?= etiqueta_simulado((bool)$sujeto['es_simulado']) ?></p>
  <dl class="ficha-cargo">
    <dt>Título original (tal como aparece en la fuente)</dt><dd class="titulo-original"><?= h($sujeto['titulo_original']) ?></dd>
    <dt>Idioma del título</dt><dd><?= $sujeto['idioma'] === 'en' ? 'Inglés (en)' : 'Español (es)' ?></dd>
    <dt>Traducción</dt><dd><?= $sujeto['titulo_traducido'] !== null ? h($sujeto['titulo_traducido']) : '<span class="vacio">No requiere / no registrada</span>' ?></dd>
    <dt>Familia · Nivel</dt><dd><?= h(FAMILIAS[$sujeto['familia']]) ?> · <?= h(NIVELES[$sujeto['nivel']]) ?></dd>
    <dt>Sede</dt><dd><?= h($sujeto['sede'] ?? '—') ?></dd>
    <dt>Titular</dt><dd><?php
      $tit = consulta('SELECT p.id, p.codigo, p.nombre FROM vinculo v JOIN persona p ON p.id = v.persona_id WHERE v.cargo_id = ?', [$id]);
      echo $tit ? implode(', ', array_map(fn($t) => '<a href="detalle.php?tipo=persona&id=' . (int)$t['id'] . '">' . h($t['codigo'] . ' · ' . $t['nombre']) . '</a>', $tit))
                : '<span class="badge sin">Sin titular registrado</span>'; ?></dd>
  </dl>
<?php elseif ($tipo === 'persona'): ?>
  <p><?= etiqueta_simulado((bool)$sujeto['es_simulada']) ?></p>
  <dl><dt>Nombre</dt><dd><?= h($sujeto['nombre']) ?></dd>
      <dt>Cargo(s) por vínculo</dt><dd><?php
      $vs = consulta('SELECT c.id, c.codigo, c.titulo_original FROM vinculo v LEFT JOIN cargo c ON c.id = v.cargo_id WHERE v.persona_id = ?', [$id]);
      $con = array_filter($vs, fn($v) => $v['id'] !== null);
      echo $con ? implode(', ', array_map(fn($c) => '<a href="detalle.php?tipo=cargo&id=' . (int)$c['id'] . '">' . h($c['titulo_original']) . '</a>', $con))
                : '<span class="badge sin">Sin cargo conocido</span>'; ?></dd></dl>
<?php else: ?>
  <dl><dt>Nombre comercial</dt><dd><?= h($sujeto['nombre_comercial']) ?></dd>
      <dt>Dominio oficial</dt><dd><?= h($sujeto['dominio_oficial']) ?></dd>
      <dt>Alias</dt><dd><?= h(implode(' · ', array_map(fn($a) => $a['alias'] . ' (' . $a['idioma'] . ')', consulta('SELECT alias, idioma FROM alias_organizacion WHERE organizacion_id = ?', [$id])))) ?></dd></dl>
<?php endif; ?>
  <p><a class="boton" href="afirmacion.php?tipo=<?= h($tipo) ?>&id=<?= $id ?>">+ Registrar afirmación</a></p>
</section>

<h2>Evidencia atributo por atributo</h2>
<?php if (!$porAtributo): ?><p class="vacio">Sin afirmaciones registradas. Un vacío no demuestra que el dato no exista.</p><?php endif; ?>
<?php foreach ($porAtributo as $atributo => $lista): ?>
<section class="tarjeta">
  <h3><?= h($atributo) ?></h3>
  <table>
  <tr><th>Versión</th><th>Valor</th><th>Estado</th><th>Fuente</th><th>Fecha del dato</th><th>Fecha de consulta</th><th></th></tr>
  <?php foreach ($lista as $a): ?>
  <tr class="<?= $a['es_historico'] ? 'historico' : ($a['estado_evidencia'] === 'sugerido_preverix' ? 'sugerido-fila' : '') ?>">
    <td>v<?= (int)$a['version'] ?><?= $a['reemplaza_a_id'] ? ' <small>(reemplaza a #' . (int)$a['reemplaza_a_id'] . ')</small>' : '' ?></td>
    <td><?= $a['sujeto_texto'] ? '<small>Sobre: ' . h($a['sujeto_texto']) . '</small><br>' : '' ?><?= h($a['valor']) ?>
        <?= $a['idioma'] ? ' <span class="idioma">' . h($a['idioma']) . '</span>' : '' ?>
        <?= $a['traduccion_es'] ? '<br><small>Traducción (campo aparte): ' . h($a['traduccion_es']) . '</small>' : '' ?>
        <?= $a['texto_literal'] ? '<br><q>' . h($a['texto_literal']) . '</q>' : '' ?></td>
    <td><?= etiqueta_evidencia($a['estado_evidencia']) ?><br><?= etiqueta_vigencia($a['estado_vigencia']) ?></td>
    <td><?= h($a['f_codigo']) ?> <?= etiqueta_simulado((bool)$a['f_simulada']) ?><?= $a['es_oficial_cliente'] ? ' <span class="badge oficial">Oficial</span>' : '' ?><br>
        <?= $a['url'] ? '<a href="' . h($a['url']) . '" target="_blank" rel="noopener">' . h($a['titulo_documento']) . '</a>' : h($a['titulo_documento']) ?>
        <br><small><?= h($a['autor']) ?><?= $a['seccion'] ? ' · ' . h($a['seccion']) : '' ?></small></td>
    <td><?= $a['fecha_dato'] ? h($a['fecha_dato']) : '<span class="vacio">Sin fecha del dato</span>' ?></td>
    <td><?= h($a['fecha_consulta']) ?></td>
    <td><?= $a['es_historico'] ? '' : '<a href="afirmacion.php?corregir=' . (int)$a['id'] . '">Corregir</a>' ?></td>
  </tr>
  <?php endforeach; ?>
  </table>
</section>
<?php endforeach; pie();
