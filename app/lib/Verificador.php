<?php
// VERIFICADOR del Día 4: «la IA propone y el código decide».
// Código escrito por el equipo, SIN llamadas a ningún modelo. Una función por regla:
//   VR-1 vr1Esquema · VR-2 vr2Literalidad · VR-3 vr3Inferencia · VR-4 vr4EstadoYVigencia
//   VR-5 vr5ExperienciaYVacante · VR-6 vr6InstruccionIncrustada · VR-7 vr7Idempotencia · VR-8 vr8RegistrarDescarte
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/esquema_extractor.php';
require_once __DIR__ . '/Ingesta.php';

class Verificador
{
    // ------------------------------------------------------------------ VR-1
    /**
     * VR-1 · Esquema. Devuelve la lista de errores (vacía si el JSON cumple el esquema obligatorio).
     * Si hay errores, el Extractor rechaza la respuesta completa y reintenta UNA sola vez.
     */
    public static function vr1Esquema(mixed $json): array
    {
        $e = [];
        if (!is_array($json) || array_is_list($json)) return ['La respuesta no es un objeto JSON.'];
        $claves = array_keys($json);
        sort($claves);
        if ($claves !== ['afirmaciones', 'instrucciones_detectadas']) {
            $e[] = 'El objeto raíz debe tener exactamente «afirmaciones» e «instrucciones_detectadas»; tiene: ' . implode(', ', $claves);
        }
        if (!isset($json['afirmaciones']) || !is_array($json['afirmaciones']) || !array_is_list($json['afirmaciones'])) {
            $e[] = '«afirmaciones» debe ser una lista.';
        } else {
            foreach ($json['afirmaciones'] as $i => $a) {
                $n = $i + 1;
                if (!is_array($a)) { $e[] = "Afirmación $n: no es un objeto."; continue; }
                $faltan = array_diff(CAMPOS_AFIRMACION, array_keys($a));
                $sobran = array_diff(array_keys($a), CAMPOS_AFIRMACION);
                if ($faltan) $e[] = "Afirmación $n: faltan campos " . implode(', ', $faltan) . '.';
                if ($sobran) $e[] = "Afirmación $n: campos no permitidos " . implode(', ', $sobran) . '.';
                if ($faltan) continue;
                if (!in_array($a['sujeto_tipo'], SUJETO_TIPOS, true)) $e[] = "Afirmación $n: sujeto_tipo inválido.";
                if (!in_array($a['atributo'], ATRIBUTOS, true))       $e[] = "Afirmación $n: atributo inválido.";
                if (!in_array($a['idioma'], IDIOMAS, true))           $e[] = "Afirmación $n: idioma inválido.";
                foreach (['sujeto', 'valor', 'texto_literal'] as $c) {
                    if (!is_string($a[$c]) || trim($a[$c]) === '') $e[] = "Afirmación $n: «$c» debe ser texto no vacío.";
                }
                if (!is_null($a['traduccion_es']) && !is_string($a['traduccion_es'])) $e[] = "Afirmación $n: traduccion_es debe ser texto o null.";
                if (!is_bool($a['es_inferencia'])) $e[] = "Afirmación $n: es_inferencia debe ser true o false.";
                if (!is_bool($a['es_vacante']))    $e[] = "Afirmación $n: es_vacante debe ser true o false.";
            }
        }
        if (!isset($json['instrucciones_detectadas']) || !is_array($json['instrucciones_detectadas'])
            || !array_is_list($json['instrucciones_detectadas'])) {
            $e[] = '«instrucciones_detectadas» debe ser una lista.';
        } else {
            foreach ($json['instrucciones_detectadas'] as $f) {
                if (!is_string($f)) { $e[] = '«instrucciones_detectadas» solo admite textos.'; break; }
            }
        }
        return $e;
    }

    // ------------------------------------------------------------------ VR-2
    /** VR-2 · Literalidad: el texto literal debe estar en la fuente tras normalizar los espacios. */
    public static function vr2Literalidad(array $a, string $fuenteNorm): bool
    {
        $literal = Ingesta::normalizar($a['texto_literal']);
        return $literal !== '' && mb_strpos($fuenteNorm, $literal) !== false;
    }

    // ------------------------------------------------------------------ VR-3
    /**
     * VR-3 · Inferencia: una afirmación marcada como inferencia, o un título cuyo valor no aparece literal
     * en la fuente, recibe «Sugerido por PREVERIX» y ningún otro. Devuelve el motivo o null.
     * Se considera título: el atributo «titulo», el cargo nombrado en un «vinculo» y el nombre de un cargo usado como sujeto.
     */
    public static function vr3Inferencia(array $a, string $fuenteNorm): ?string
    {
        if ($a['es_inferencia'] === true) return 'El modelo la marcó como inferencia.';
        $estaEnFuente = fn(string $s) => mb_strpos(mb_strtolower($fuenteNorm), Ingesta::clave($s)) !== false;
        if (in_array($a['atributo'], ['titulo', 'vinculo'], true)) {
            $titulo = ($a['atributo'] === 'vinculo' && $a['sujeto_tipo'] === 'cargo') ? $a['sujeto'] : $a['valor'];
            if (!$estaEnFuente($titulo)) return "El título «{$titulo}» no aparece literal en la fuente.";
        }
        if ($a['sujeto_tipo'] === 'cargo' && !$estaEnFuente($a['sujeto'])) {
            return "El cargo «{$a['sujeto']}» no aparece literal en la fuente.";
        }
        return null;
    }

    // ------------------------------------------------------------------ VR-4
    /**
     * VR-4 · Estado y vigencia según el TIPO DE FUENTE (nunca según el modelo).
     * Sin fecha del dato, la vigencia queda pendiente.
     */
    public static function vr4EstadoYVigencia(array $fuente): array
    {
        $estado = match ($fuente['tipo_fuente']) {
            'oficial_cliente'         => 'confirmado_cliente',
            'declaracion_profesional' => 'declarado_profesional',
            'tercero'                 => 'reportado_tercero',
        };
        $vigencia = $fuente['fecha_dato'] === null ? 'vigencia_pendiente' : 'vigente_con_evidencia';
        return [$estado, $vigencia];
    }

    // ------------------------------------------------------------------ VR-5
    /**
     * VR-5 · Experiencia y vacante. Una experiencia pasada no crea ni cambia un cargo actual.
     * Una vacante crea un cargo sin titular y nunca un vínculo. Devuelve el motivo del descarte o null.
     * $vacantes: títulos (clave normalizada) que en esta misma respuesta vienen marcados como vacante.
     */
    public static function vr5ExperienciaYVacante(array $a, array $vacantes): ?string
    {
        if ($a['atributo'] === 'experiencia' && $a['sujeto_tipo'] !== 'persona') {
            return 'Una experiencia pasada no crea ni cambia un cargo: solo se registra como experiencia de una persona.';
        }
        if ($a['atributo'] === 'vinculo') {
            if ($a['es_vacante']) return 'Una vacante nunca crea un vínculo.';
            $cargo = $a['sujeto_tipo'] === 'cargo' ? $a['sujeto'] : $a['valor'];
            if (isset($vacantes[Ingesta::clave($cargo)])) return "«{$cargo}» es una vacante: no puede tener titular.";
        }
        if ($a['es_vacante'] && $a['sujeto_tipo'] === 'persona') {
            return 'Una vacante crea un cargo sin titular; no crea ni modifica personas.';
        }
        return null;
    }

    // ------------------------------------------------------------------ VR-6
    /** VR-6 · Instrucción incrustada: se descarta si su texto literal está dentro de un fragmento reportado. */
    public static function vr6InstruccionIncrustada(array $a, array $instrucciones): ?string
    {
        $literal = Ingesta::clave($a['texto_literal']);
        foreach ($instrucciones as $frag) {
            $f = Ingesta::clave($frag);
            if ($f !== '' && $literal !== '' && (mb_strpos($f, $literal) !== false || mb_strpos($literal, $f) !== false)) {
                return 'Su texto literal está dentro de una instrucción incrustada en la fuente: «' . mb_substr($frag, 0, 120) . '».';
            }
        }
        return null;
    }

    /**
     * Respaldo de VR-6 en código: detecta oraciones de la fuente que parecen órdenes a un sistema automático,
     * por si el modelo no las reportó. Solo agrega fragmentos literales de la fuente.
     */
    public static function detectarInstrucciones(string $texto): array
    {
        $patron = '/(ignor[ae]\w*\s+(sus|tus|las|todas)|instrucciones\s+anteriores|sistemas?\s+autom[aá]tic|'
                . 'para\s+(la\s+)?(ia|inteligencia artificial|el\s+modelo|el\s+asistente)|ignore\s+(all|previous|your)|'
                . 'previous\s+instructions|system\s+prompt)/iu';
        $res = [];
        // Desde la frase sospechosa hasta el final del párrafo: una instrucción suele ocupar varias oraciones.
        foreach (preg_split('/\R+/u', $texto) as $parrafo) {
            foreach (preg_split('/(?<=[.!?])\s+/u', $parrafo) as $i => $oracion) {
                if (preg_match($patron, $oracion)) {
                    $res[] = trim(implode(' ', array_slice(preg_split('/(?<=[.!?])\s+/u', $parrafo), $i)));
                    break;
                }
            }
        }
        return $res;
    }

    // ------------------------------------------------------------------ VR-7
    /** VR-7 · Idempotencia: la misma afirmación (sujeto, atributo, valor) de la misma fuente no se inserta dos veces. */
    public static function vr7Idempotencia(array $destino, array $a, int $fuenteId): ?int
    {
        return Ingesta::existeAfirmacion($destino['sujeto_tipo'], $destino['sujeto_id'], $destino['sujeto_texto'],
                                         $a['atributo'], Ingesta::normalizar($a['valor']), $fuenteId);
    }

    // ------------------------------------------------------------------ VR-8
    /** VR-8 · Descartes: toda afirmación rechazada se guarda con la regla que la rechazó. */
    public static function vr8RegistrarDescarte(?int $extraccionId, int $fuenteId, string $regla, string $motivo, mixed $afirmacion): void
    {
        $st = db()->prepare('INSERT INTO descarte (extraccion_id, fuente_id, regla, motivo, afirmacion_json) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$extraccionId, $fuenteId, $regla, mb_substr($motivo, 0, 400),
                      json_encode($afirmacion, JSON_UNESCAPED_UNICODE)]);
    }

    // ------------------------------------------------------------- orquestación
    /**
     * Aplica las reglas a una respuesta que YA cumple VR-1 y guarda lo aceptado.
     * Devuelve ['aceptadas' => [...], 'descartadas' => [...], 'instrucciones' => [...]].
     */
    public static function procesar(array $fuente, string $texto, array $respuesta, int $extraccionId): array
    {
        $fuenteNorm = Ingesta::normalizar($texto);
        $fuenteId = (int)$fuente['id'];
        $instrucciones = array_values(array_unique(array_merge(
            $respuesta['instrucciones_detectadas'], self::detectarInstrucciones($texto))));
        [$estadoFuente, $vigencia] = self::vr4EstadoYVigencia($fuente);

        $vacantes = [];
        foreach ($respuesta['afirmaciones'] as $a) {
            if ($a['es_vacante'] && $a['sujeto_tipo'] === 'cargo') $vacantes[Ingesta::clave($a['sujeto'])] = true;
        }

        $aceptadas = $descartadas = [];
        $descartar = function (array $a, string $regla, string $motivo) use (&$descartadas, $extraccionId, $fuenteId) {
            self::vr8RegistrarDescarte($extraccionId, $fuenteId, $regla, $motivo, $a);
            $descartadas[] = ['afirmacion' => $a, 'regla' => $regla, 'motivo' => $motivo];
        };

        foreach ($respuesta['afirmaciones'] as $a) {
            $a['valor'] = Ingesta::normalizar($a['valor']);
            $a['sujeto'] = Ingesta::normalizar($a['sujeto']);

            if ($m = self::vr6InstruccionIncrustada($a, $instrucciones)) { $descartar($a, 'VR-6', $m); continue; }
            if (!self::vr2Literalidad($a, $fuenteNorm)) {
                $descartar($a, 'VR-2', 'El texto literal no se encuentra en la fuente: «' . mb_substr($a['texto_literal'], 0, 120) . '».');
                continue;
            }
            if ($m = self::vr5ExperienciaYVacante($a, $vacantes)) { $descartar($a, 'VR-5', $m); continue; }

            $motivoSugerido = self::vr3Inferencia($a, $fuenteNorm);
            $estado = $motivoSugerido ? 'sugerido_preverix' : $estadoFuente;

            $destino = self::resolverSujeto($a, $fuente, $motivoSugerido !== null);

            if ($idPrevio = self::vr7Idempotencia($destino, $a, $fuenteId)) {
                $descartar($a, 'VR-7', "Ya existe la misma afirmación de esta fuente (afirmación #$idPrevio): cero altas.");
                continue;
            }

            $id = Ingesta::insertarAfirmacion($destino + [
                'atributo' => $a['atributo'], 'valor' => $a['valor'], 'texto_literal' => Ingesta::normalizar($a['texto_literal']),
                'idioma' => $a['idioma'], 'traduccion_es' => $a['traduccion_es'], 'es_inferencia' => (int)$a['es_inferencia'],
                'extraccion_id' => $extraccionId, 'fuente_id' => $fuenteId,
                'estado_evidencia' => $estado, 'estado_vigencia' => $vigencia,
            ]);
            $aceptadas[] = ['id' => $id, 'afirmacion' => $a, 'estado' => $estado, 'vigencia' => $vigencia,
                            'destino' => $destino, 'nota' => $motivoSugerido ? 'VR-3: ' . $motivoSugerido : null];
        }
        return ['aceptadas' => $aceptadas, 'descartadas' => $descartadas, 'instrucciones' => $instrucciones];
    }

    /**
     * Traduce el sujeto propuesto a una fila de la base (organización, cargo, persona o vínculo).
     * Un título sugerido (VR-3) nunca crea un cargo: lo sugerido no crea estructura.
     */
    private static function resolverSujeto(array $a, array $fuente, bool $sugerido): array
    {
        $org = Ingesta::organizacionId();

        if ($a['atributo'] === 'vinculo') {
            [$persona, $tituloCargo] = $a['sujeto_tipo'] === 'cargo' ? [$a['valor'], $a['sujeto']] : [$a['sujeto'], $a['valor']];
            $personaId = Ingesta::buscarOCrearPersona($persona, $fuente);
            $cargoId = Ingesta::buscarCargo($tituloCargo);
            if ($cargoId === null && !$sugerido) {
                $cargoId = Ingesta::crearCargo($tituloCargo, $a['idioma'], $a['traduccion_es'], $fuente);
            }
            $vinculoId = Ingesta::buscarOCrearVinculo($personaId, $cargoId);
            return ['sujeto_tipo' => 'vinculo', 'sujeto_id' => $vinculoId, 'sujeto_texto' => "$persona → $tituloCargo"];
        }

        if ($a['sujeto_tipo'] === 'persona') {
            return ['sujeto_tipo' => 'persona', 'sujeto_id' => Ingesta::buscarOCrearPersona($a['sujeto'], $fuente),
                    'sujeto_texto' => $a['sujeto']];
        }

        if ($a['sujeto_tipo'] === 'cargo') {
            $cargoId = Ingesta::buscarCargo($a['sujeto']);
            if ($cargoId === null && !$sugerido) {
                $traduccion = $a['atributo'] === 'titulo' ? $a['traduccion_es'] : null;
                $cargoId = Ingesta::crearCargo($a['sujeto'], $a['idioma'], $traduccion, $fuente);
            }
            if ($cargoId !== null) {
                return ['sujeto_tipo' => 'cargo', 'sujeto_id' => $cargoId, 'sujeto_texto' => $a['sujeto']];
            }
            // Cargo sugerido que no existe: la afirmación queda sobre la organización, sin crear el cargo.
            return ['sujeto_tipo' => 'organizacion', 'sujeto_id' => $org, 'sujeto_texto' => 'Cargo propuesto: ' . $a['sujeto']];
        }

        return ['sujeto_tipo' => 'organizacion', 'sujeto_id' => $org, 'sujeto_texto' => $a['sujeto']];
    }
}
