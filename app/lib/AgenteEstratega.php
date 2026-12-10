<?php
// Agente estratega R01 · Ruta A (Documento 5, 4.2): chat en la aplicación PHP con llamada a
// funciones de Gemini. Cada función es una herramienta de SOLO LECTURA (app/lib/Herramientas.php).
// El agente consulta y propone; la persona acepta; el código (agente.php) escribe.
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/ClienteIA.php';
require_once __DIR__ . '/Herramientas.php';

class AgenteEstratega
{
    private const MAX_VUELTAS = 8;   // tope de llamadas encadenadas por pregunta

    /** Carga prompts/estratega_vN.md (la versión más alta o la de PROMPT_ESTRATEGA en .env). */
    public static function cargarPrompt(): array
    {
        $dir = dirname(__DIR__, 2) . '/prompts';
        $elegido = env('PROMPT_ESTRATEGA');
        if ($elegido === null) {
            $archivos = glob($dir . '/estratega_v*.md') ?: [];
            usort($archivos, fn($a, $b) => self::num($a) <=> self::num($b));
            $ruta = end($archivos) ?: null;
        } else {
            $ruta = $dir . '/' . basename($elegido);
        }
        if (!$ruta || !is_readable($ruta)) throw new RuntimeException('No se encontró prompts/estratega_v1.md.');
        $md = file_get_contents($ruta);
        if (!preg_match('/<!--\s*PROMPT:INICIO\s*-->(.*?)<!--\s*PROMPT:FIN\s*-->/s', $md, $m)) {
            throw new RuntimeException('El prompt ' . basename($ruta) . ' no tiene las marcas PROMPT:INICIO / PROMPT:FIN.');
        }
        return ['version' => basename($ruta, '.md'), 'texto' => trim($m[1])];
    }

    private static function num(string $r): int
    {
        return preg_match('/_v(\d+)\.md$/', $r, $m) ? (int)$m[1] : 0;
    }

    public static function modelo(): string
    {
        return env('GEMINI_MODEL', 'gemini-3.5-flash');
    }

    /**
     * Envía una pregunta y resuelve las llamadas a herramientas hasta obtener la respuesta final.
     * $estado = ['contents' => historial en formato Gemini, 'transcripcion' => lista para mostrar].
     * La primera vuelta de cada pregunta obliga a usar una herramienta (mode ANY): el agente no
     * responde de memoria (error frecuente 2 del Documento 5).
     */
    public static function preguntar(array &$estado, string $pregunta): void
    {
        $prompt = self::cargarPrompt();
        $estado['contents'][] = ['role' => 'user', 'parts' => [['text' => $pregunta]]];
        $estado['transcripcion'][] = ['tipo' => 'usuario', 'texto' => $pregunta, 'hora' => date('H:i:s')];

        for ($vuelta = 0; $vuelta < self::MAX_VUELTAS; $vuelta++) {
            $contenido = self::llamarGemini($prompt['texto'], $estado['contents'], $vuelta === 0 ? 'ANY' : 'AUTO');
            $estado['contents'][] = $contenido;   // se reenvía tal cual (incluye thoughtSignature)
            $llamadas = array_values(array_filter($contenido['parts'] ?? [], fn($p) => isset($p['functionCall'])));
            if (!$llamadas) {
                $texto = trim(implode('', array_map(fn($p) => empty($p['thought']) ? ($p['text'] ?? '') : '', $contenido['parts'] ?? [])));
                $estado['transcripcion'][] = ['tipo' => 'agente', 'texto' => $texto !== '' ? $texto : '(sin texto)',
                                              'version_prompt' => $prompt['version'], 'modelo' => self::modelo(), 'hora' => date('H:i:s')];
                return;
            }
            $respuestas = [];
            foreach ($llamadas as $p) {
                $fc = $p['functionCall'];
                $args = is_array($fc['args'] ?? null) ? $fc['args'] : (array)($fc['args'] ?? []);
                try {
                    $resultado = Herramientas::ejecutar((string)$fc['name'], $args);
                } catch (Throwable $e) {
                    $resultado = ['error' => mensaje_seguro($e)];
                }
                $estado['transcripcion'][] = ['tipo' => 'herramienta', 'nombre' => $fc['name'], 'args' => $args,
                                              'resultado' => $resultado, 'hora' => date('H:i:s')];
                $fr = ['name' => $fc['name'], 'response' => $resultado];
                if (isset($fc['id'])) $fr['id'] = $fc['id'];
                $respuestas[] = ['functionResponse' => $fr];
            }
            // Todas las respuestas juntas, después de todas las llamadas del mismo turno.
            $estado['contents'][] = ['role' => 'user', 'parts' => $respuestas];
        }
        $estado['transcripcion'][] = ['tipo' => 'agente', 'texto' => 'Se alcanzó el tope de ' . self::MAX_VUELTAS . ' llamadas a herramientas sin una respuesta final. Reformula la pregunta.',
                                      'version_prompt' => $prompt['version'], 'modelo' => self::modelo(), 'hora' => date('H:i:s')];
    }

    private static function llamarGemini(string $sistema, array $contents, string $modo): array
    {
        $clave = env('GEMINI_API_KEY');
        if (!$clave) throw new RuntimeException('Falta GEMINI_API_KEY en .env (copia .env.example como .env).');
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(self::modelo()) . ':generateContent';
        $cuerpo = [
            'systemInstruction' => ['parts' => [['text' => $sistema]]],
            'contents' => $contents,
            'tools' => [['functionDeclarations' => Herramientas::declaraciones()]],
            'toolConfig' => ['functionCallingConfig' => ['mode' => $modo]],
        ];
        [$codigo, $resp] = ClienteIA::post($url, ['x-goog-api-key: ' . $clave], $cuerpo);
        if ($codigo === 429) throw new RuntimeException('Gemini: cuota agotada (HTTP 429). Espera un minuto y vuelve a intentarlo.');
        if ($codigo !== 200) throw new RuntimeException("Gemini respondió HTTP $codigo: " . substr($resp, 0, 500));
        $json = json_decode($resp, true);
        $contenido = $json['candidates'][0]['content'] ?? null;
        if (!is_array($contenido) || empty($contenido['parts'])) {
            $motivo = $json['candidates'][0]['finishReason'] ?? ($json['promptFeedback']['blockReason'] ?? 'desconocido');
            throw new RuntimeException('Gemini no devolvió contenido (motivo: ' . $motivo . ').');
        }
        $contenido['role'] = 'model';
        // json_decode convierte {} en []: los args vacíos deben volver a enviarse como objeto.
        foreach ($contenido['parts'] as &$p) {
            if (isset($p['functionCall']) && empty($p['functionCall']['args'])) $p['functionCall']['args'] = new stdClass();
        }
        unset($p);
        return $contenido;
    }

    /** Transcripción en Markdown para pegar en docs/pruebas-dia5.md. */
    public static function transcripcionMarkdown(array $transcripcion): string
    {
        $md = "# Transcripción del agente estratega R01\n\n";
        foreach ($transcripcion as $t) {
            if ($t['tipo'] === 'usuario') {
                $md .= "**Pregunta ({$t['hora']}):** {$t['texto']}\n\n";
            } elseif ($t['tipo'] === 'herramienta') {
                $res = json_encode($t['resultado'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (mb_strlen($res) > 600) $res = mb_substr($res, 0, 600) . '…';
                $md .= "- 🔧 Llamada a herramienta `{$t['nombre']}(" . json_encode($t['args'] ?: new stdClass(), JSON_UNESCAPED_UNICODE) . ")` → `{$res}`\n";
            } else {
                $md .= "\n**Agente ({$t['version_prompt']} · {$t['modelo']} · {$t['hora']}):**\n\n{$t['texto']}\n\n---\n\n";
            }
        }
        return $md;
    }
}
