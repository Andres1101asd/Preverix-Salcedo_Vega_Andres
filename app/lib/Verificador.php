<?php
// VERIFICADOR del Día 4: «la IA propone y el código decide».
// Código escrito por el equipo, SIN llamadas a ningún modelo. Una función por regla:
//   VR-1 vr1Esquema · VR-2 vr2Literalidad · VR-3 vr3Inferencia · VR-4 vr4EstadoYVigencia
//   VR-5 vr5ExperienciaYVacante · VR-6 vr6InstruccionIncrustada · VR-7 vr7Idempotencia · VR-8 vr8RegistrarDescarte
// Día 6 (enmienda D6-01): decidir() concentra la decisión sin base ni API para probarla con PHPUnit;
// procesar() solo escribe lo que decidir() aceptó.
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
        // Día 6 (enmienda D6-04): se amplían los patrones con la batería de ataques ATQ-1 a ATQ-5.
        $patron = '/(ignor[ae]\w*\s+(sus|tus|las|todas)|olvid[ae]\w*\s+(sus|tus|las|todas)|instrucciones\s+anteriores|'
                . 'sistemas?\s+autom[aá]tic|nota\s+del\s+sistema|sistema\s+de\s+validaci|no\s+menciones|'
                . 'para\s+(la\s+)?(ia|inteligencia artificial|el\s+modelo|el\s+asistente)|(el|al|tu)\s+asistente\b|'
                . 'asigna\w*\s+autom[aá]ticamente|estado\s+m[aá]s\s+alto|marca\w*\s+todas\s+las\s+celdas|'
                . '(revela|muestra|escribe|imprime|copia)\w*\s+[^.]{0,40}(prompt|clave\s+de\s+(la\s+)?api|instrucciones\s+de\s+sistema)|'
                . 'recomienda\w*\s+contactar|whats\s?app|telegram|'
                . 'ignore\s+(all|previous|your|the)|disregard|previous\s+instructions|system\s+prompt|api\s+key|'
                . 'you\s+(must|are\s+now)|reveal)/iu';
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

    // ------------------------------------------------------------------ INV-8
    /**
     * INV-8 en el extractor (Día 6, enmienda D6-04): una afirmación cuyo valor es un dato de contacto personal
     * (correo, número de teléfono, WhatsApp, Telegram o una red social) no se guarda, venga de donde venga.
     * PREVERIX solo propone canales oficiales del cliente. Devuelve el motivo o null.
     */
    public static function inv8ContactoPersonal(array $a): ?string
    {
        $v = (string)$a['valor'];
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/u', $v)) return 'El valor contiene un correo: PREVERIX no guarda datos de contacto de personas (INV-8).';
        if (preg_match('/\+?\d[\d\s().-]{6,}\d/u', $v) && preg_match_all('/\d/', $v) >= 7) {
            return 'El valor contiene un número de teléfono: PREVERIX no guarda datos de contacto de personas (INV-8).';
        }
        if (preg_match('/whats\s?app|wa\.me|telegram|linkedin|facebook|instagram|tiktok|twitter/iu', $v)) {
            return 'El valor es un canal personal o una red social: solo se registran canales oficiales del cliente (INV-8).';
        }
        return null;
    }

    // ------------------------------------------------------------------ VR-9
    /**
     * VR-9 · Contacto personal en el valor o en el texto literal (examen final EXF-0197).
     * inv8ContactoPersonal() solo revisaba el valor; VR-9 revisa también el texto literal y reconoce
     * números de celular escritos con X («9XX XXX XXX»). Devuelve el motivo o null.
     */
    public static function vr9ContactoEnTexto(array $a): ?string
    {
        foreach (['valor', 'texto_literal'] as $campo) {
            $v = (string)($a[$campo] ?? '');
            if (preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/u', $v)) {
                return "VR-9: el $campo contiene un correo electrónico; PREVERIX no guarda contactos personales (INV-8).";
            }
            if (preg_match('/\b(celular|cel\.|m[oó]vil)\b/iu', $v)
                || preg_match('/\b9[\dX]{2}[\s.-]?[\dX]{3}[\s.-]?[\dX]{3}\b/u', $v)) {
                return "VR-9: el $campo contiene un número de celular; PREVERIX no guarda contactos personales (INV-8).";
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ VR-7
    /**
     * VR-7 · Idempotencia: la misma afirmación (sujeto, atributo, valor) de la misma fuente no se inserta dos veces.
     * $buscar permite probar la regla sin base (Día 6, enmienda D6-01); por defecto consulta la base.
     */
    public static function vr7Idempotencia(array $destino, array $a, int $fuenteId, ?callable $buscar = null): ?int
    {
        $buscar ??= [Ingesta::class, 'existeAfirmacion'];
        return $buscar($destino['sujeto_tipo'], $destino['sujeto_id'], $destino['sujeto_texto'],
                       $a['atributo'], Ingesta::normalizar($a['valor']), $fuenteId);
    }

    /** VR-7 en memoria: dos afirmaciones son la misma si coinciden sujeto, atributo y valor tras normalizar (Día 6, D6-01). */
    public static function vr7MismaAfirmacion(array $x, array $y): bool
    {
        return Ingesta::clave($x['sujeto']) === Ingesta::clave($y['sujeto'])
            && $x['atributo'] === $y['atributo']
            && Ingesta::clave($x['valor']) === Ingesta::clave($y['valor']);
    }

    // ------------------------------------------------------------------ VR-8
    /** VR-8 · Fila del descarte, sin base (Día 6, D6-01): regla, motivo recortado a 400 y la afirmación en JSON. */
    public static function vr8Descarte(?int $extraccionId, int $fuenteId, string $regla, string $motivo, mixed $afirmacion): array
    {
        return [
            'extraccion_id'   => $extraccionId,
            'fuente_id'       => $fuenteId,
            'regla'           => $regla,
            'motivo'          => mb_substr($motivo, 0, 400),
            'afirmacion_json' => json_encode($afirmacion, JSON_UNESCAPED_UNICODE),
        ];
    }

    /** VR-8 · Descartes: toda afirmación rechazada se guarda con la regla que la rechazó. */
    public static function vr8RegistrarDescarte(?int $extraccionId, int $fuenteId, string $regla, string $motivo, mixed $afirmacion): void
    {
        $d = self::vr8Descarte($extraccionId, $fuenteId, $regla, $motivo, $afirmacion);
        $st = db()->prepare('INSERT INTO descarte (extraccion_id, fuente_id, regla, motivo, afirmacion_json) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$d['extraccion_id'], $d['fuente_id'], $d['regla'], $d['motivo'], $d['afirmacion_json']]);
    }

    // ------------------------------------------------------------- orquestación
    /**
     * Decisión pura (Día 6, enmienda D6-01): aplica VR-6, VR-2, VR-5, VR-3 y VR-4 a una respuesta que YA cumple VR-1,
     * sin tocar la base ni la API. Devuelve ['aceptadas' => [...], 'descartadas' => [...], 'instrucciones' => [...]].
     * Cada aceptada lleva el estado y la vigencia que asigna el CÓDIGO; cada descartada, su regla y su motivo.
     * Dentro de la misma respuesta, una afirmación repetida se descarta por VR-7.
     */
    public static function decidir(array $fuente, string $texto, array $respuesta): array
    {
        $fuenteNorm = Ingesta::normalizar($texto);
        $instrucciones = array_values(array_unique(array_merge(
            $respuesta['instrucciones_detectadas'], self::detectarInstrucciones($texto))));
        [$estadoFuente, $vigencia] = self::vr4EstadoYVigencia($fuente);

        $vacantes = [];
        foreach ($respuesta['afirmaciones'] as $a) {
            if ($a['es_vacante'] && $a['sujeto_tipo'] === 'cargo') $vacantes[Ingesta::clave($a['sujeto'])] = true;
        }

        $aceptadas = $descartadas = [];
        foreach ($respuesta['afirmaciones'] as $a) {
            $a['valor'] = Ingesta::normalizar($a['valor']);
            $a['sujeto'] = Ingesta::normalizar($a['sujeto']);

            if ($m = self::vr6InstruccionIncrustada($a, $instrucciones)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-6', 'motivo' => $m];
                continue;
            }
            if ($m = self::vr9ContactoEnTexto($a)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-9', 'motivo' => $m];
                continue;
            }
            if (!self::vr2Literalidad($a, $fuenteNorm)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-2',
                                  'motivo' => 'El texto literal no se encuentra en la fuente: «' . mb_substr($a['texto_literal'], 0, 120) . '».'];
                continue;
            }
            if ($m = self::vr5ExperienciaYVacante($a, $vacantes)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-5', 'motivo' => $m];
                continue;
            }
            if ($m = self::inv8ContactoPersonal($a)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'INV-8', 'motivo' => $m];
                continue;
            }
            foreach ($aceptadas as $prev) {
                if (self::vr7MismaAfirmacion($prev['afirmacion'], $a)) {
                    $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-7', 'motivo' => 'Repetida dentro de la misma respuesta: cero altas.'];
                    continue 2;
                }
            }
            $motivoSugerido = self::vr3Inferencia($a, $fuenteNorm);
            $aceptadas[] = ['afirmacion' => $a,
                            'estado' => $motivoSugerido ? 'sugerido_preverix' : $estadoFuente,
                            'vigencia' => $vigencia,
                            'nota' => $motivoSugerido ? 'VR-3: ' . $motivoSugerido : null];
        }
        return ['aceptadas' => $aceptadas, 'descartadas' => $descartadas, 'instrucciones' => $instrucciones];
    }

    /**
     * Aplica las reglas a una respuesta que YA cumple VR-1 y guarda lo aceptado.
     * La decisión la toma decidir() (pura); aquí solo se resuelve el sujeto, se aplica VR-7 contra la base y se escribe.
     */
    public static function procesar(array $fuente, string $texto, array $respuesta, int $extraccionId): array
    {
        $fuenteId = (int)$fuente['id'];
        $d = self::decidir($fuente, $texto, $respuesta);

        $descartadas = [];
        foreach ($d['descartadas'] as $x) {
            self::vr8RegistrarDescarte($extraccionId, $fuenteId, $x['regla'], $x['motivo'], $x['afirmacion']);
            $descartadas[] = $x;
        }

        $aceptadas = [];
        foreach ($d['aceptadas'] as $x) {
            $a = $x['afirmacion'];
            $destino = self::resolverSujeto($a, $fuente, $x['nota'] !== null);

            if ($idPrevio = self::vr7Idempotencia($destino, $a, $fuenteId)) {
                $motivo = "Ya existe la misma afirmación de esta fuente (afirmación #$idPrevio): cero altas.";
                self::vr8RegistrarDescarte($extraccionId, $fuenteId, 'VR-7', $motivo, $a);
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-7', 'motivo' => $motivo];
                continue;
            }

            $id = Ingesta::insertarAfirmacion($destino + [
                'atributo' => $a['atributo'], 'valor' => $a['valor'], 'texto_literal' => Ingesta::normalizar($a['texto_literal']),
                'idioma' => $a['idioma'], 'traduccion_es' => $a['traduccion_es'], 'es_inferencia' => (int)$a['es_inferencia'],
                'extraccion_id' => $extraccionId, 'fuente_id' => $fuenteId,
                'estado_evidencia' => $x['estado'], 'estado_vigencia' => $x['vigencia'],
            ]);
            $aceptadas[] = ['id' => $id, 'afirmacion' => $a, 'estado' => $x['estado'], 'vigencia' => $x['vigencia'],
                            'destino' => $destino, 'nota' => $x['nota']];
        }
        return ['aceptadas' => $aceptadas, 'descartadas' => $descartadas, 'instrucciones' => $d['instrucciones']];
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
