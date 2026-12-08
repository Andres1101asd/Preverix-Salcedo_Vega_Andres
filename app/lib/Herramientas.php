<?php
// Herramientas del agente estratega R01 (Documento 5, sección 4.1) · Ruta A.
// Las cuatro son de SOLO LECTURA: se ejecutan con el usuario preverix_lector (permiso SELECT)
// dentro de con_solo_lectura(). No existe ninguna herramienta que inserte, actualice o borre.
// Son equivalentes a las del servidor MCP (mcp/servidor.py).
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';
require_once __DIR__ . '/Auditor.php';

class Herramientas
{
    /** Declaraciones para la llamada a funciones de Gemini (subconjunto OpenAPI). */
    public static function declaraciones(): array
    {
        return [
            [
                'name' => 'buscar_cargos',
                'description' => 'Busca cargos del expediente (solo lectura). Devuelve código, título original, idioma, traducción, familia, nivel, sede, titulares, estado de evidencia y si es simulado.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'familia' => ['type' => 'string', 'description' => 'compras_bienes, materiales_almacenes, procura_proyectos, otra, o una palabra del título. Vacío = todas.'],
                        'nivel' => ['type' => 'string', 'description' => 'gerencia, jefatura o profesional. Vacío = todos.'],
                        'solo_sin_titular' => ['type' => 'boolean', 'description' => 'true para devolver solo cargos sin persona vinculada.'],
                    ],
                ],
            ],
            [
                'name' => 'ver_afirmaciones',
                'description' => 'Afirmaciones de un cargo (DEMO-C01), de una persona (DEMO-001) o de la organización (ORG). Cada una trae su código AF-n, estado de evidencia, vigencia, fuente y fechas.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'codigo' => ['type' => 'string', 'description' => 'Código del cargo, de la persona, o ORG para la organización cliente.'],
                        'incluir_historico' => ['type' => 'boolean', 'description' => 'true para incluir versiones históricas.'],
                    ],
                    'required' => ['codigo'],
                ],
            ],
            [
                'name' => 'ver_vacios',
                'description' => 'Resultado del auditor de vacíos (código, sin IA): las 9 celdas familia × nivel con su estado, y por cada vacío el motivo y la tarea correctiva.',
            ],
            [
                'name' => 'ver_expediente',
                'description' => 'Ficha del caso: cliente, oferta, ruta, objetivo, canales oficiales registrados y las seis acciones R01 con su estado.',
            ],
        ];
    }

    /** Ejecuta una herramienta por nombre. Cualquier otro nombre se rechaza. */
    public static function ejecutar(string $nombre, array $args): array
    {
        return con_solo_lectura(function () use ($nombre, $args) {
            return match ($nombre) {
                'buscar_cargos'    => self::buscarCargos((string)($args['familia'] ?? ''), (string)($args['nivel'] ?? ''), (bool)($args['solo_sin_titular'] ?? false)),
                'ver_afirmaciones' => self::verAfirmaciones((string)($args['codigo'] ?? ''), (bool)($args['incluir_historico'] ?? false)),
                'ver_vacios'       => self::verVacios(),
                'ver_expediente'   => self::verExpediente(),
                default            => ['error' => "La herramienta «$nombre» no existe. El agente es de solo lectura: no hay herramientas de escritura."],
            };
        });
    }

    public static function buscarCargos(string $familia, string $nivel, bool $soloSinTitular): array
    {
        $sql = 'SELECT c.id, c.codigo, c.titulo_original, c.idioma, c.titulo_traducido, c.familia, c.nivel, c.sede, c.es_simulado,
                       (SELECT GROUP_CONCAT(CONCAT(p.codigo, " · ", p.nombre) SEPARATOR ", ")
                          FROM vinculo v JOIN persona p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares,
                       (SELECT a.estado_evidencia FROM afirmacion a WHERE a.sujeto_tipo = "cargo" AND a.sujeto_id = c.id AND a.es_historico = 0
                         ORDER BY (a.atributo = "titulo") DESC, a.id DESC LIMIT 1) AS estado_evidencia
                  FROM cargo c WHERE 1 = 1';
        $p = [];
        $familia = trim($familia);
        if ($familia !== '') {
            if (isset(FAMILIAS[strtolower($familia)])) {
                $sql .= ' AND c.familia = ?';
                $p[] = strtolower($familia);
            } else {
                $raiz = mb_substr(rtrim(mb_strtolower($familia), 's'), 0, 8);
                $sql .= ' AND (LOWER(c.titulo_original) LIKE ? OR LOWER(COALESCE(c.titulo_traducido, "")) LIKE ?)';
                $p[] = "%$raiz%";
                $p[] = "%$raiz%";
            }
        }
        $nivel = strtolower(trim($nivel));
        if ($nivel !== '') {
            if (!isset(NIVELES[$nivel])) return ['error' => 'nivel inválido: use gerencia, jefatura o profesional'];
            $sql .= ' AND c.nivel = ?';
            $p[] = $nivel;
        }
        if ($soloSinTitular) $sql .= ' AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)';
        $filas = consulta($sql . ' ORDER BY c.familia, c.nivel, c.codigo', $p);
        foreach ($filas as &$f) {
            unset($f['id']);
            $f['titulares'] = $f['titulares'] ?: 'Sin titular registrado';
            $f['estado_evidencia'] = $f['estado_evidencia'] ?: 'sin_afirmaciones';
            $f['es_simulado'] = (bool)$f['es_simulado'];
        }
        return [
            'filtros' => ['familia' => $familia ?: null, 'nivel' => $nivel ?: null, 'solo_sin_titular' => $soloSinTitular],
            'total' => count($filas),
            'cargos' => $filas,
            'nota' => 'Un resultado vacío no demuestra que el cargo no exista. Los códigos DEMO- son simulados.',
        ];
    }

    public static function verAfirmaciones(string $codigo, bool $incluirHistorico): array
    {
        $codigo = strtoupper(trim($codigo));
        $base = 'SELECT a.id, a.sujeto_tipo, a.sujeto_texto, a.atributo, a.valor, a.texto_literal, a.traduccion_es,
                        a.estado_evidencia, a.estado_vigencia, a.version, a.es_historico,
                        f.codigo AS fuente_codigo, f.titulo_documento AS fuente_titulo, f.tipo_fuente, f.url AS fuente_url,
                        f.es_simulada AS fuente_simulada, f.fecha_dato, f.fecha_consulta, a.creado_en AS fecha_registro
                   FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id WHERE ';
        if (in_array($codigo, ['ORG', 'ORGANIZACION', 'CLIENTE'], true)) {
            $org = fila('SELECT id, razon_social, dominio_oficial FROM organizacion ORDER BY id LIMIT 1');
            if (!$org) return ['error' => 'No hay organización registrada.'];
            $sujeto = ['tipo' => 'organizacion', 'codigo' => 'ORG', 'nombre' => $org['razon_social'], 'dominio_oficial' => $org['dominio_oficial'], 'es_simulado' => false];
            $where = 'a.sujeto_tipo = "organizacion" AND a.sujeto_id = ?';
            $p = [$org['id']];
        } elseif ($c = fila('SELECT id, codigo, titulo_original, titulo_traducido, es_simulado FROM cargo WHERE codigo = ?', [$codigo])) {
            $sujeto = ['tipo' => 'cargo', 'codigo' => $c['codigo'], 'titulo_original' => $c['titulo_original'],
                       'titulo_traducido' => $c['titulo_traducido'], 'es_simulado' => (bool)$c['es_simulado']];
            $where = '((a.sujeto_tipo = "cargo" AND a.sujeto_id = ?) OR (a.sujeto_tipo = "vinculo" AND a.sujeto_id IN (SELECT v.id FROM vinculo v WHERE v.cargo_id = ?)))';
            $p = [$c['id'], $c['id']];
        } elseif ($pe = fila('SELECT id, codigo, nombre, es_simulada FROM persona WHERE codigo = ?', [$codigo])) {
            $sujeto = ['tipo' => 'persona', 'codigo' => $pe['codigo'], 'nombre' => $pe['nombre'], 'es_simulado' => (bool)$pe['es_simulada']];
            $where = '((a.sujeto_tipo = "persona" AND a.sujeto_id = ?) OR (a.sujeto_tipo = "vinculo" AND a.sujeto_id IN (SELECT v.id FROM vinculo v WHERE v.persona_id = ?)))';
            $p = [$pe['id'], $pe['id']];
        } else {
            return ['error' => "No existe un cargo ni una persona con el código $codigo. Use ORG para la organización."];
        }
        if (!$incluirHistorico) $where .= ' AND a.es_historico = 0';
        $filas = consulta($base . $where . ' ORDER BY a.atributo, a.version DESC, a.id', $p);
        foreach ($filas as &$f) {
            $f = ['codigo' => 'AF-' . $f['id']] + $f;
            unset($f['id']);
            $f['es_historico'] = (bool)$f['es_historico'];
            $f['fuente_simulada'] = (bool)$f['fuente_simulada'];
            $f['estado_evidencia_texto'] = ESTADOS_EVIDENCIA[$f['estado_evidencia']] ?? $f['estado_evidencia'];
        }
        return ['sujeto' => $sujeto, 'total' => count($filas), 'afirmaciones' => $filas];
    }

    public static function verVacios(): array
    {
        $r = Auditor::ejecutar();
        foreach ($r['celdas'] as &$c) unset($c['por_estado']);
        return $r;
    }

    public static function verExpediente(): array
    {
        $e = fila('SELECT e.id, o.razon_social AS cliente, o.dominio_oficial, e.pais, e.oferta, e.ruta, e.objetivo,
                          e.profundidad, e.modo, e.formato_reporte
                     FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id ORDER BY e.id LIMIT 1');
        if (!$e) return ['error' => 'No hay expediente registrado.'];
        $canales = consulta('SELECT CONCAT("AF-", a.id) AS codigo, a.valor AS canal, a.estado_evidencia, a.estado_vigencia,
                                    f.codigo AS fuente_codigo, f.url AS fuente_url, f.es_simulada AS fuente_simulada
                               FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
                              WHERE a.atributo LIKE "canal%" AND a.es_historico = 0 ORDER BY a.id');
        foreach ($canales as &$c) $c['fuente_simulada'] = (bool)$c['fuente_simulada'];
        $plan = fila('SELECT id, aceptado_en FROM plan_r01 WHERE estado = "aceptado" ORDER BY id DESC LIMIT 1');
        $acciones = consulta('SELECT a.paso, a.hito, a.descripcion, a.canal, c.codigo AS cargo_codigo, a.estado
                                FROM accion a LEFT JOIN cargo c ON c.id = a.cargo_id
                               WHERE a.expediente_id = ? AND ' . ($plan ? 'a.plan_id = ?' : 'a.plan_id IS NULL') . '
                               ORDER BY a.paso', $plan ? [$e['id'], $plan['id']] : [$e['id']]);
        return [
            'expediente' => $e,
            'hitos_r01' => ['Registro', 'Categoría', 'Interlocutor', 'Presentación', 'Evaluación', 'Solicitud de cotización'],
            'canales_oficiales' => $canales,
            'acciones_r01' => $acciones,
            'origen_acciones' => $plan ? 'Plan R01 aceptado #' . $plan['id'] . ' (' . $plan['aceptado_en'] . ')' : 'Acciones iniciales de la semilla (aún no hay plan aceptado)',
            'nota' => 'No existe ninguna solicitud de cotización registrada salvo que una acción esté «completado» con su fuente.',
        ];
    }
}
