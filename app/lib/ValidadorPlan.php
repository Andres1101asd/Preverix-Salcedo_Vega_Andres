<?php
// Validación del plan R01 EN CÓDIGO (Documento 5, 4.4 y sección 6).
// El modelo propone el JSON; esta clase lo revisa antes de mostrarlo. Si falta una cita o se
// mezclan pertinencia y confianza, la propuesta se rechaza. Ningún modelo participa aquí.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';

class ValidadorPlan
{
    public const ADVERTENCIA = 'El plan no garantiza una solicitud de cotización.';
    public const CLAVES_RAIZ = ['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'];
    public const CLAVES_PASO = ['paso', 'accion', 'cargo_o_canal', 'pertinencia', 'confianza',
                                'afirmaciones_citadas', 'es_verificacion', 'simulado'];
    public const PERTINENCIA = ['alta', 'media', 'baja'];

    /** Los seis hitos de R01 y las palabras con que se reconocen en el texto de la acción. */
    public const HITOS = [
        'Registro'                => '/registr/u',
        'Categoría'               => '/categor/u',
        'Interlocutor'            => '/interlocutor/u',
        'Presentación'            => '/present/u',
        'Evaluación'              => '/evalua|homolog/u',
        'Solicitud de cotización' => '/cotizaci|rfq/u',
    ];

    /** Canales que el agente no puede proponer (regla 4 del prompt). */
    private const CANAL_PROHIBIDO = '/linkedin|facebook|instagram|whatsapp|twitter|tiktok|telegram|red(es)? social|@/u';

    /** Extrae el primer objeto JSON del texto del modelo (puede venir dentro de ```json ... ```). */
    public static function extraerJson(string $texto): ?array
    {
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $texto, $m)) {
            $j = json_decode($m[1], true);
            if (is_array($j)) return $j;
        }
        $ini = strpos($texto, '{');
        $fin = strrpos($texto, '}');
        if ($ini === false || $fin === false || $fin <= $ini) return null;
        $j = json_decode(substr($texto, $ini, $fin - $ini + 1), true);
        return is_array($j) ? $j : null;
    }

    /**
     * Valida el plan. Devuelve ['ok' => bool, 'errores' => [...], 'pasos' => [... con hito y datos de BD]].
     */
    public static function validar(array $plan, ?callable $buscarAfirmacion = null, ?callable $buscarCargo = null): array
    {
        // Día 6 (enmienda D6-03): las dos búsquedas en la base se pueden reemplazar por datos fijos en las pruebas.
        $buscarAfirmacion ??= fn(int $id) => fila('SELECT a.id, a.atributo, a.estado_evidencia, a.es_historico, a.fuente_id, f.es_simulada, f.tipo_fuente
                             FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id WHERE a.id = ?', [$id]);
        $buscarCargo ??= fn(string $codigo) => fila('SELECT id, codigo, es_simulado FROM cargo WHERE codigo = ?', [$codigo]);
        $err = [];
        // 1. Esquema raíz exacto.
        $claves = array_keys($plan);
        sort($claves);
        $esperadas = self::CLAVES_RAIZ;
        sort($esperadas);
        if ($claves !== $esperadas) {
            $err[] = 'E_ESQUEMA: el JSON debe tener exactamente las claves plan_r01, vacios_que_limitan_el_plan y advertencia.';
            return ['ok' => false, 'errores' => $err, 'pasos' => []];
        }
        if (($plan['advertencia'] ?? '') !== self::ADVERTENCIA) {
            $err[] = 'E_ADVERTENCIA: la advertencia debe decir textualmente «' . self::ADVERTENCIA . '».';
        }
        if (!is_array($plan['vacios_que_limitan_el_plan']) || array_filter($plan['vacios_que_limitan_el_plan'], fn($v) => !is_string($v))) {
            $err[] = 'E_ESQUEMA: vacios_que_limitan_el_plan debe ser una lista de textos (celda y motivo).';
        }
        $pasos = $plan['plan_r01'];
        if (!is_array($pasos) || !array_is_list($pasos)) {
            return ['ok' => false, 'errores' => array_merge($err, ['E_ESQUEMA: plan_r01 debe ser una lista de pasos.']), 'pasos' => []];
        }
        // 2. Entre cinco y ocho pasos.
        if (count($pasos) < 5 || count($pasos) > 8) {
            $err[] = 'E_NUM_PASOS: el plan tiene ' . count($pasos) . ' pasos; debe tener entre 5 y 8.';
        }
        $hitosCubiertos = [];
        $salida = [];
        foreach ($pasos as $i => $p) {
            $n = $i + 1;
            if (!is_array($p)) { $err[] = "Paso $n: no es un objeto."; continue; }
            $k = array_keys($p);
            sort($k);
            $kk = self::CLAVES_PASO;
            sort($kk);
            if ($k !== $kk) {
                $err[] = "Paso $n: E_ESQUEMA, campos esperados: " . implode(', ', self::CLAVES_PASO) . '.';
                continue;
            }
            if ($p['paso'] !== $n) $err[] = "Paso $n: el número de paso debe ser $n (secuencia 1, 2, 3…).";
            $accion = is_string($p['accion']) ? trim($p['accion']) : '';
            $canal = is_string($p['cargo_o_canal']) ? trim($p['cargo_o_canal']) : '';
            if ($accion === '') $err[] = "Paso $n: falta la acción.";
            if ($canal === '') $err[] = "Paso $n: falta cargo_o_canal.";
            if (!is_bool($p['es_verificacion']) || !is_bool($p['simulado'])) $err[] = "Paso $n: es_verificacion y simulado deben ser true o false.";

            // 3. Pertinencia y confianza separadas: pertinencia es alta/media/baja; confianza es un estado de evidencia.
            if (!in_array($p['pertinencia'], self::PERTINENCIA, true)) {
                $err[] = "Paso $n: E_PERTINENCIA, debe ser alta, media o baja (no un estado de evidencia).";
            }
            if (in_array($p['confianza'], self::PERTINENCIA, true)) {
                $err[] = "Paso $n: E_MEZCLA, la confianza no es alta/media/baja: es el estado de evidencia de la afirmación citada.";
            } elseif (!is_string($p['confianza']) || !isset(ESTADOS_EVIDENCIA[$p['confianza']])) {
                $err[] = "Paso $n: E_CONFIANZA, debe ser uno de los siete estados de evidencia.";
            }

            // 4. Citas obligatorias y existentes en la base (sin cita, la recomendación no se muestra).
            $citas = is_array($p['afirmaciones_citadas']) ? $p['afirmaciones_citadas'] : [];
            if (!$citas) {
                $err[] = "Paso $n: E_SIN_CITA, toda recomendación cita al menos una afirmación (AF-n).";
            }
            $afs = [];
            foreach ($citas as $c) {
                if (!is_string($c) || !preg_match('/^AF-(\d+)$/', strtoupper(trim($c)), $m)) {
                    $err[] = "Paso $n: E_CITA, «" . (is_string($c) ? $c : json_encode($c)) . '» no es un código de afirmación (AF-n).';
                    continue;
                }
                $a = $buscarAfirmacion((int)$m[1]);
                if (!$a) { $err[] = "Paso $n: E_CITA, la afirmación {$c} no existe en la base."; continue; }
                if ($a['es_historico']) { $err[] = "Paso $n: E_CITA, la afirmación {$c} es histórica."; continue; }
                $afs[] = $a;
            }
            $estados = array_column($afs, 'estado_evidencia');
            // 5. La confianza sale del estado de evidencia de la afirmación citada (el agente no la inventa).
            if ($afs && isset(ESTADOS_EVIDENCIA[$p['confianza']]) && !in_array($p['confianza'], $estados, true)) {
                $err[] = "Paso $n: E_CONFIANZA, «{$p['confianza']}» no es el estado de ninguna afirmación citada (" . implode(', ', $estados) . ').';
            }
            // 6. Lo sugerido o pendiente se propone como tarea de verificación, no como contacto.
            $debil = (bool)array_intersect($estados, ['sugerido_preverix', 'pendiente_conflicto'])
                     || in_array($p['confianza'], ['sugerido_preverix', 'pendiente_conflicto'], true);
            if ($debil && $p['es_verificacion'] !== true) {
                $err[] = "Paso $n: E_VERIFICACION, cita evidencia sugerida o pendiente: debe ser tarea de verificación (es_verificacion = true).";
            }
            // 7. Cargo existente o canal oficial registrado; nunca redes sociales ni correos adivinados.
            $cargo = null;
            if (preg_match('/\b((?:DEMO-C|CAR-)\d+)\b/u', strtoupper($canal), $mc)) {
                $cargo = $buscarCargo($mc[1]);
                if (!$cargo) $err[] = "Paso $n: E_CARGO, el cargo {$mc[1]} no existe en la base.";
            } elseif ($canal !== '') {
                $citaCanal = array_filter($afs, fn($a) => str_starts_with($a['atributo'], 'canal'));
                if (!$citaCanal) {
                    $err[] = "Paso $n: E_CANAL, «{$canal}» no es un cargo de la base: si es un canal, debe citar la afirmación del canal oficial registrado.";
                }
            }
            if (preg_match(self::CANAL_PROHIBIDO, mb_strtolower($canal . ' ' . $accion))) {
                $err[] = "Paso $n: E_CANAL_NO_OFICIAL, no se proponen redes sociales, correos ni datos adivinados.";
            }
            // 8. Lo simulado se nombra como simulado.
            $esSim = ($cargo && $cargo['es_simulado']) || in_array(1, array_map('intval', array_column($afs, 'es_simulada')), true);
            if ($esSim && $p['simulado'] !== true) {
                $err[] = "Paso $n: E_SIMULADO, el paso se apoya en un cargo o fuente simulada (DEMO-): simulado debe ser true.";
            }
            // 9. Hito de R01 que cubre el paso (por palabra clave en la acción).
            $hito = null;
            $txt = mb_strtolower($accion);
            // Primero el prefijo «Hito:» con que empieza la acción; si no lo hay, la primera palabra clave.
            foreach (self::HITOS as $nombre => $re) {
                if (str_starts_with($txt, mb_strtolower($nombre))) { $hito = $nombre; break; }
            }
            if ($hito === null) {
                foreach (self::HITOS as $nombre => $re) {
                    if (preg_match($re, $txt)) { $hito = $nombre; break; }
                }
            }
            if ($hito !== null) $hitosCubiertos[$hito] = true;
            $salida[] = $p + [
                'hito' => $hito ?? 'Otro',
                'cargo_id' => $cargo['id'] ?? null,
                'fuente_id' => $afs[0]['fuente_id'] ?? null,
            ];
        }
        $faltan = array_diff(array_keys(self::HITOS), array_keys($hitosCubiertos));
        if ($faltan) {
            $err[] = 'E_HITOS: el plan no cubre los hitos de R01: ' . implode(', ', $faltan) . ' (la acción debe nombrar el hito).';
        }
        return ['ok' => !$err, 'errores' => $err, 'pasos' => $salida];
    }
}
