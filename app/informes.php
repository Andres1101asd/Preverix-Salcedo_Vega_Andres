<?php
// P9 · Informes guardados por el flujo de n8n (Documento 5, sección 5, nodo 5).
// El resumen es un DATO: se muestra escapado y nunca se ejecuta ni se interpreta como instrucción.
require_once __DIR__ . '/lib/layout.php';

$informes = consulta('SELECT * FROM informe ORDER BY id DESC LIMIT 50');
cabecera('Informes de auditoría (n8n)', 'informes');
?>
<p class="nota">Flujo <code>n8n/flujo_auditoria.json</code>: disparador → HTTP a <code>api/auditoria.php</code> → IF (¿hay vacíos?) → Gemini (resumen de 5 líneas) → HTTP a <code>api/informe.php</code>. El flujo no envía correos ni mensajes: solo audita y guarda.</p>
<?php if (!$informes): ?><p class="vacio">Aún no hay informes. Ejecuta el flujo en n8n.</p><?php endif; ?>
<?php foreach ($informes as $i): ?>
<section class="tarjeta">
  <h3>Informe #<?= (int)$i['id'] ?> <small>· <?= h($i['creado_en']) ?> · origen <?= h($i['origen']) ?><?= $i['total_vacios'] !== null ? ' · ' . (int)$i['total_vacios'] . ' vacío(s)' : '' ?></small></h3>
  <p class="informe"><?= nl2br(h($i['resumen'])) ?></p>
</section>
<?php endforeach; pie();
