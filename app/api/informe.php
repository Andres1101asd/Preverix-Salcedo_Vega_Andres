<?php
// POST app/api/informe.php · Guarda el resumen que redacta n8n (nodo 5) en la tabla informe.
// - Exige la cabecera X-Preverix-Token igual a INFORME_TOKEN de .env (el endpoint puede quedar expuesto con ngrok).
// - El texto debe tener entre 1 y 1000 caracteres; se guarda como DATO, nunca como instrucción
//   (no se evalúa, no se pasa a ningún modelo y se muestra escapado en P9).
// Cuerpo JSON: {"resumen": "...", "total_vacios": 4}
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/env.php';
require_once __DIR__ . '/../lib/api.php';

api_cabeceras();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_responder(405, ['error' => 'Use POST.']);

$token = env('INFORME_TOKEN');
if (!$token) api_responder(503, ['error' => 'Configura INFORME_TOKEN en .env para habilitar este endpoint.']);
if (!hash_equals($token, (string)($_SERVER['HTTP_X_PREVERIX_TOKEN'] ?? ''))) api_responder(401, ['error' => 'Token inválido.']);

$cuerpo = json_decode((string)file_get_contents('php://input'), true);
$resumen = is_array($cuerpo) && is_string($cuerpo['resumen'] ?? null) ? trim($cuerpo['resumen']) : '';
$total = is_array($cuerpo) && is_int($cuerpo['total_vacios'] ?? null) ? $cuerpo['total_vacios'] : null;

if ($resumen === '') api_responder(422, ['error' => 'E_INFORME_VACIO: falta el campo resumen.']);
if (mb_strlen($resumen) > 1000) {
    api_responder(422, ['error' => 'E_INFORME_LARGO: el resumen tiene ' . mb_strlen($resumen) . ' caracteres; el máximo es 1000.']);
}
// Se eliminan caracteres de control (salvo saltos de línea); el resto se guarda tal cual, como dato.
$resumen = preg_replace('/[^\P{C}\n]/u', '', $resumen);

try {
    $st = db()->prepare('INSERT INTO informe (origen, resumen, total_vacios) VALUES ("n8n", ?, ?)');
    $st->execute([$resumen, $total]);
    api_responder(201, ['ok' => true, 'informe_id' => (int)db()->lastInsertId(), 'caracteres' => mb_strlen($resumen)]);
} catch (Throwable $e) {
    api_responder(500, ['error' => mensaje_seguro($e), 'referencia' => registrar_error($e)]);
}
