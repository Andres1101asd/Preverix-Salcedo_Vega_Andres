<?php
// GET app/api/auditoria.php · JSON del auditor de vacíos (código, sin IA) para el nodo 2 de n8n.
// Solo lectura: se ejecuta con el usuario preverix_lector.
require_once __DIR__ . '/../lib/Auditor.php';
require_once __DIR__ . '/../lib/api.php';

api_cabeceras();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') api_responder(405, ['error' => 'Use GET.']);
try {
    $r = con_solo_lectura(fn() => Auditor::ejecutar());
    $r['hay_vacios'] = $r['total_vacios'] > 0;
    api_responder(200, $r);
} catch (Throwable $e) {
    api_responder(500, ['error' => mensaje_seguro($e), 'referencia' => registrar_error($e)]);
}
