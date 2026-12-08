<?php
// P8 · Reporte R01 (Documento 5, 4.5): una sola página imprimible con la ficha, el mapa, los vacíos,
// el plan aceptado con sus citas y la advertencia. Se exporta con Imprimir → Guardar como PDF
// (docs/reporte-r01.pdf).
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/vistas_dia5.php';
require_once __DIR__ . '/lib/ValidadorPlan.php';

$exp = fila('SELECT e.*, o.razon_social, o.dominio_oficial FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id ORDER BY e.id LIMIT 1');
$aud = Auditor::ejecutar();
$plan = fila('SELECT * FROM plan_r01 WHERE estado = "aceptado" ORDER BY id DESC LIMIT 1');
$acciones = $plan ? consulta('SELECT a.*, c.codigo AS cargo_codigo, c.es_simulado AS cargo_simulado
                                FROM accion a LEFT JOIN cargo c ON c.id = a.cargo_id
                               WHERE a.plan_id = ? ORDER BY a.paso', [$plan['id']]) : [];
$json = $plan ? json_decode($plan['plan_json'], true) : null;

cabecera('Reporte R01', 'reporte');
?>
<p class="no-imprimir"><button onclick="window.print()">Imprimir → Guardar como PDF</button>
  <span class="nota">Guarda el archivo como <code>docs/reporte-r01.pdf</code>.</span></p>

<section class="tarjeta">
  <h2>Ficha del expediente</h2>
  <dl>
    <dt>Cliente</dt><dd><?= h($exp['razon_social']) ?> (<?= h($exp['dominio_oficial']) ?>) · <?= h($exp['pais']) ?></dd>
    <dt>Oferta</dt><dd><?= h($exp['oferta']) ?></dd>
    <dt>Ruta</dt><dd>R00 «Conocer la organización» → R01 «Conseguir mi primera cotización»</dd>
    <dt>Objetivo</dt><dd><?= h($exp['objetivo']) ?></dd>
    <dt>Fecha del reporte</dt><dd><?= h(date('Y-m-d H:i')) ?></dd>
  </dl>
</section>

<h2>Mapa familia × nivel</h2>
<?= mapa_html($aud, false) ?>

<h2>Vacíos <small><?= $aud['total_vacios'] ?> de <?= $aud['total_celdas'] ?> celdas</small></h2>
<?= vacios_html($aud) ?>

<h2>Plan R01 aceptado</h2>
<?php if (!$plan): ?>
  <p class="vacio">Aún no hay un plan aceptado. Pídelo en <a href="agente.php">P7 · Agente R01</a> y pulsa «Aceptar plan».</p>
<?php else: ?>
  <p class="nota">Plan #<?= (int)$plan['id'] ?> · aceptado el <?= h($plan['aceptado_en']) ?> · propuesto por el agente (<?= h($plan['version_prompt']) ?> · <?= h($plan['modelo']) ?>) y validado en código.</p>
  <table class="plan">
    <tr><th>#</th><th>Hito</th><th>Acción</th><th>Cargo o canal</th><th>Pertinencia</th><th>Confianza</th><th>Citas</th><th>Estado</th></tr>
    <?php foreach ($acciones as $a): ?>
    <tr<?= $a['es_verificacion'] ? ' class="sugerido-fila"' : '' ?>>
      <td><?= (int)$a['paso'] ?></td><td><?= h($a['hito']) ?></td>
      <td><?= h($a['descripcion']) ?><?= $a['es_verificacion'] ? '<br><small>Tarea de verificación</small>' : '' ?></td>
      <td><?= h($a['canal']) ?> <?= etiqueta_simulado((bool)$a['simulado']) ?></td>
      <td><span class="badge pert-<?= h($a['pertinencia']) ?>"><?= h($a['pertinencia']) ?></span></td>
      <td><?= $a['confianza'] ? etiqueta_evidencia($a['confianza']) : '' ?></td>
      <td><?= h($a['afirmaciones_citadas']) ?></td>
      <td><span class="badge accion"><?= h($a['estado']) ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php if (!empty($json['vacios_que_limitan_el_plan'])): ?>
    <p><b>Vacíos que limitan el plan:</b></p>
    <ul><?php foreach ($json['vacios_que_limitan_el_plan'] as $x) echo '<li>' . h($x) . '</li>'; ?></ul>
  <?php endif; ?>
  <h3>Afirmaciones citadas</h3>
  <table>
    <tr><th>Código</th><th>Sujeto · atributo</th><th>Valor</th><th>Estado de evidencia</th><th>Fuente</th></tr>
    <?php
    $ids = [];
    foreach ($acciones as $a) foreach (explode(',', (string)$a['afirmaciones_citadas']) as $c)
        if (preg_match('/AF-(\d+)/', $c, $m)) $ids[(int)$m[1]] = true;
    foreach (array_keys($ids) as $id):
        $af = fila('SELECT a.*, f.codigo AS f_codigo, f.titulo_documento, f.es_simulada FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id WHERE a.id = ?', [$id]);
        if (!$af) continue; ?>
    <tr><td>AF-<?= (int)$af['id'] ?></td><td><?= h($af['sujeto_tipo']) ?> #<?= (int)$af['sujeto_id'] ?> · <?= h($af['atributo']) ?></td>
        <td><?= h($af['valor']) ?></td><td><?= etiqueta_evidencia($af['estado_evidencia']) ?> <?= etiqueta_vigencia($af['estado_vigencia']) ?></td>
        <td><?= h($af['f_codigo']) ?> · <?= h($af['titulo_documento']) ?> <?= etiqueta_simulado((bool)$af['es_simulada']) ?></td></tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
<p class="advertencia"><?= h(ValidadorPlan::ADVERTENCIA) ?></p>
<p class="nota">Los cargos, personas y fuentes con código DEMO- son simulados.</p>
<?php pie();
