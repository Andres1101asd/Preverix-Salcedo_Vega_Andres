<?php
// Flujo completo: texto fuente -> extractor (IA) -> verificador (código) -> base y descartes.
require_once __DIR__ . '/ClienteIA.php';
require_once __DIR__ . '/Verificador.php';

class Extractor
{
    /**
     * Procesa el texto de una fuente registrada. $llamada permite probar el verificador
     * sin llamar a la API (solo la usa pruebas/probar_verificador.php).
     */
    public static function ejecutar(int $fuenteId, string $texto, ?callable $llamada = null): array
    {
        $fuente = fila('SELECT * FROM fuente WHERE id = ?', [$fuenteId]);
        if (!$fuente) throw new RuntimeException('E_SIN_FUENTE: registra primero la fuente.');
        if (trim($texto) === '') throw new RuntimeException('Pega el texto de la fuente.');

        // La fuente guarda su texto la primera vez; después se procesa siempre el texto registrado.
        // Se guarda dentro de la transacción, solo si la llamada al modelo llegó a responder.
        $guardarTexto = $fuente['texto_fuente'] === null || trim($fuente['texto_fuente']) === '';
        if (!$guardarTexto) {
            $texto = $fuente['texto_fuente'];
        }

        $prompt = ClienteIA::cargarPrompt();
        $usuario = ClienteIA::mensajeUsuario($fuente['codigo'], $texto);
        $llamada ??= fn() => ClienteIA::llamar($prompt['texto'], $usuario);

        // VR-1: un solo reintento si la respuesta no cumple el esquema. Sin bucles.
        $intentos = 0;
        $contingencia = null;
        $errores = [];
        $json = null;
        $crudo = '';
        $proveedor = $modelo = '';
        while ($intentos < 2) {
            $intentos++;
            [$proveedor, $modelo, $crudo, $c] = $llamada();
            $contingencia ??= $c;
            $json = json_decode(self::limpiar($crudo), true);
            $errores = Verificador::vr1Esquema($json);
            if (!$errores) break;
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($guardarTexto) {
                $pdo->prepare('UPDATE fuente SET texto_fuente = ? WHERE id = ?')->execute([$texto, $fuenteId]);
            }
            $st = $pdo->prepare('INSERT INTO extraccion (fuente_id, version_prompt, proveedor, modelo, intentos, propuestas,
                                        instrucciones_detectadas, respuesta_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $propuestas = $errores ? 0 : count($json['afirmaciones']);
            $st->execute([$fuenteId, $prompt['version'], $proveedor, $modelo, $intentos, $propuestas,
                          $errores ? null : json_encode($json['instrucciones_detectadas'], JSON_UNESCAPED_UNICODE), $crudo]);
            $extraccionId = (int)$pdo->lastInsertId();

            if ($errores) {
                // VR-1 + VR-8: se rechaza la respuesta completa y queda en el registro de descartes.
                Verificador::vr8RegistrarDescarte($extraccionId, $fuenteId, 'VR-1',
                    'Respuesta rechazada tras ' . $intentos . ' intentos: ' . implode(' ', array_slice($errores, 0, 3)),
                    ['respuesta' => mb_substr($crudo, 0, 2000)]);
                $res = ['aceptadas' => [], 'descartadas' => [['afirmacion' => null, 'regla' => 'VR-1',
                        'motivo' => 'La respuesta no cumple el esquema: ' . implode(' ', $errores)]], 'instrucciones' => []];
            } else {
                $res = Verificador::procesar($fuente, $texto, $json, $extraccionId);
            }
            $pdo->prepare('UPDATE extraccion SET aceptadas = ?, descartadas = ? WHERE id = ?')
                ->execute([count($res['aceptadas']), $errores ? 0 : count($res['descartadas']), $extraccionId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $res + ['extraccion_id' => $extraccionId, 'propuestas' => $propuestas, 'intentos' => $intentos,
                       'version_prompt' => $prompt['version'], 'proveedor' => $proveedor, 'modelo' => $modelo,
                       'contingencia' => $contingencia, 'fuente' => $fuente, 'esquema_ok' => !$errores];
    }

    /** Algunos modelos envuelven el JSON en ```json ... ```; se quita el envoltorio, no se corrige el contenido. */
    private static function limpiar(string $s): string
    {
        $s = trim($s);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $s, $m)) return $m[1];
        return $s;
    }
}
