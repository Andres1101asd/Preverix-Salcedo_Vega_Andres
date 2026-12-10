<?php
// Auditor de vacíos (Documento 5, sección 3). CÓDIGO SIN IA: cuenta afirmaciones y estados.
// Ningún modelo decide el estado de una celda. La IA solo recibe esta salida (agente y n8n).
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';

class Auditor
{
    /** Frase obligatoria y textual cuando no queda ningún vacío (sección 3, regla de cierre). */
    public const FRASE_CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

    /** Los cinco estados de celda (sección 3). */
    public const ESTADOS = [
        'no_aplica'             => 'No aplica',
        'sin_evidencia'         => 'Sin evidencia',
        'solo_sugerida'         => 'Solo sugerida',
        'evidencia_parcial'     => 'Evidencia parcial',
        'con_evidencia_cliente' => 'Con evidencia del cliente',
    ];

    /** Estados de celda que cuentan como vacío. */
    public const ESTADOS_VACIO = ['sin_evidencia', 'solo_sugerida', 'evidencia_parcial'];

    private const SOLO_SUGERIDA   = ['sugerido_preverix', 'pendiente_conflicto'];
    private const DEL_CLIENTE     = ['confirmado_cliente', 'corroborado_independiente'];

    /** Ejecuta el auditor sobre la base actual del expediente. */
    public static function ejecutar(int $expedienteId = 1): array
    {
        return self::evaluar($expedienteId, self::cargarCeldas($expedienteId), self::cargarAfirmaciones());
    }

    /**
     * A2: «simular que todas las celdas tienen evidencia». Mismas reglas, mismos datos de celdas,
     * pero se agrega EN MEMORIA una afirmación confirmada por el cliente y vigente en cada celda.
     * No escribe nada en la base.
     */
    public static function simularTodoCubierto(int $expedienteId = 1): array
    {
        $celdas = self::cargarCeldas($expedienteId);
        $afs = self::cargarAfirmaciones();
        foreach ($celdas as $c) {
            $afs[] = ['codigo' => 'SIM-' . $c['celda_id'], 'cargo_codigo' => 'SIMULACION', 'familia' => $c['familia'],
                      'nivel' => $c['nivel'], 'estado_evidencia' => 'confirmado_cliente',
                      'estado_vigencia' => 'vigente_con_evidencia', 'es_simulado' => 1];
        }
        $r = self::evaluar($expedienteId, $celdas, $afs);
        $r['simulacion'] = 'Simulación en memoria (prueba A2): se agregó una afirmación confirmada por el cliente en cada celda. No se escribió nada en la base.';
        return $r;
    }

    /** Celdas de la matriz 3×3 (sección F del D0) con sus consultas previstas. */
    public static function cargarCeldas(int $expedienteId): array
    {
        return consulta('SELECT id AS celda_id, familia, nivel, aplica, prioridad, consulta_es, consulta_en
                           FROM celda_matriz WHERE expediente_id = ?
                          ORDER BY FIELD(familia, "compras_bienes", "materiales_almacenes", "procura_proyectos"),
                                   FIELD(nivel, "gerencia", "jefatura", "profesional")', [$expedienteId]);
    }

    /**
     * Afirmaciones vigentes (no históricas) que apuntan a un cargo, directamente o por un vínculo
     * persona–cargo. La celda del cargo se decide por su familia y su nivel.
     */
    public static function cargarAfirmaciones(): array
    {
        return consulta('SELECT CONCAT("AF-", a.id) AS codigo, c.codigo AS cargo_codigo, c.familia, c.nivel,
                                a.estado_evidencia, a.estado_vigencia, c.es_simulado
                           FROM afirmacion a
                           JOIN cargo c ON (a.sujeto_tipo = "cargo" AND c.id = a.sujeto_id)
                                        OR (a.sujeto_tipo = "vinculo" AND c.id = (SELECT v.cargo_id FROM vinculo v WHERE v.id = a.sujeto_id))
                          WHERE a.es_historico = 0
                          ORDER BY a.id');
    }

    /** Cargos por celda (para contar en el mapa), incluidos los que aún no tienen afirmaciones. */
    public static function cargosPorCelda(): array
    {
        $r = [];
        foreach (consulta('SELECT codigo, familia, nivel FROM cargo ORDER BY codigo') as $c) {
            $r[$c['familia'] . '|' . $c['nivel']][] = $c['codigo'];
        }
        return $r;
    }

    /**
     * Función pura: decide el estado de cada celda con las reglas de la sección 3.
     * Devuelve el contrato del design.md (sección 3.2): celdas, vacíos con motivo y tarea, y declaración.
     * $cargosCelda permite evaluar sin base (Día 6, enmienda D6-02); si es null se leen de la base.
     */
    public static function evaluar(int $expedienteId, array $celdas, array $afirmaciones, ?array $cargosCelda = null): array
    {
        $cargosCelda ??= self::cargosPorCelda();
        $salidaCeldas = [];
        $vacios = [];
        foreach ($celdas as $c) {
            $clave = $c['familia'] . '|' . $c['nivel'];
            $afs = array_values(array_filter($afirmaciones,
                fn($a) => $a['familia'] === $c['familia'] && $a['nivel'] === $c['nivel']));
            $estado = self::estadoCelda((bool)$c['aplica'], $afs);
            $conteo = [];
            foreach ($afs as $a) $conteo[$a['estado_evidencia']] = ($conteo[$a['estado_evidencia']] ?? 0) + 1;
            $cargos = $cargosCelda[$clave] ?? [];
            $fila = [
                'celda_id'          => (int)$c['celda_id'],
                'familia'           => $c['familia'],
                'nivel'             => $c['nivel'],
                'celda'             => FAMILIAS[$c['familia']] . ' · ' . NIVELES[$c['nivel']],
                'prioridad'         => $c['prioridad'],
                'estado'            => $estado,
                'estado_texto'      => self::ESTADOS[$estado],
                'es_vacio'          => in_array($estado, self::ESTADOS_VACIO, true),
                'total_cargos'      => count($cargos),
                'cargos'            => $cargos,
                'total_afirmaciones'=> count($afs),
                'afirmaciones'      => array_column($afs, 'codigo'),
                'por_estado'        => $conteo,
            ];
            $salidaCeldas[] = $fila;
            if ($fila['es_vacio']) {
                $vacios[] = [
                    'celda_id'         => $fila['celda_id'],
                    'celda'            => $fila['celda'],
                    'estado'           => $estado,
                    'prioridad'        => $c['prioridad'],
                    'motivo'           => self::motivo($estado, $afs, $cargos),
                    'tarea_correctiva' => self::tarea($estado, $c, $afs, $cargos),
                ];
            }
        }
        $hoy = date('Y-m-d');
        return [
            'expediente_id'         => $expedienteId,
            'fecha'                 => $hoy,
            'total_celdas'          => count($salidaCeldas),
            'total_vacios'          => count($vacios),
            // Regla de cierre: nunca se declara cobertura total.
            'declaracion_cobertura' => $vacios
                ? 'Cobertura parcial de la matriz planificada al ' . $hoy . ': ' . count($vacios) . ' celda(s) con vacío. Esta auditoría no es exhaustiva.'
                : self::FRASE_CIERRE,
            'frase_cierre'          => self::FRASE_CIERRE,
            'celdas'                => $salidaCeldas,
            'vacios'                => $vacios,
        ];
    }

    /** Las cinco reglas en código, en orden. */
    public static function estadoCelda(bool $aplica, array $afs): string
    {
        if (!$aplica) return 'no_aplica';
        if (!$afs) return 'sin_evidencia';
        foreach ($afs as $a) {
            if (in_array($a['estado_evidencia'], self::DEL_CLIENTE, true) && $a['estado_vigencia'] === 'vigente_con_evidencia') {
                return 'con_evidencia_cliente';
            }
        }
        $todasSugeridas = true;
        foreach ($afs as $a) {
            if (!in_array($a['estado_evidencia'], self::SOLO_SUGERIDA, true)) { $todasSugeridas = false; break; }
        }
        if ($todasSugeridas) return 'solo_sugerida';
        // Hay al menos una de tercero, declarada por el profesional (o validada por el usuario,
        // o del cliente sin vigencia confirmada), pero ninguna del cliente vigente con evidencia.
        return 'evidencia_parcial';
    }

    private static function motivo(string $estado, array $afs, array $cargos): string
    {
        $cods = $afs ? ' (' . implode(', ', array_column($afs, 'codigo')) . ')' : '';
        return match ($estado) {
            'sin_evidencia' => $cargos
                ? 'Hay cargos registrados (' . implode(', ', $cargos) . ') pero ninguna afirmación vigente los respalda. Un resultado vacío no demuestra que el cargo no exista.'
                : 'Ninguna afirmación vigente apunta a un cargo de esta familia y este nivel. Un resultado vacío no demuestra que el cargo no exista.',
            'solo_sugerida' => 'Todas las afirmaciones de la celda están en «Sugerido por PREVERIX» o «Pendiente o en conflicto»' . $cods . '; no cuentan como evidencia.',
            'evidencia_parcial' => 'Hay afirmaciones de tercero o declaradas por el profesional' . $cods . ', pero ninguna confirmada por el cliente ni corroborada con vigencia «vigente con evidencia».',
            default => '',
        };
    }

    private static function tarea(string $estado, array $celda, array $afs, array $cargos): string
    {
        $celdaTxt = FAMILIAS[$celda['familia']] . ' · ' . NIVELES[$celda['nivel']];
        $cargosTxt = $cargos ? implode(', ', $cargos) : 'los cargos de ' . $celdaTxt;
        $t = match ($estado) {
            'sin_evidencia' => 'Buscar en las fuentes oficiales del cliente (portal de proveedores lasbambas.com, memoria anual o reporte de MMG) un cargo o área de ' . $celdaTxt . ' y registrarlo con su fuente y fecha de consulta.',
            'solo_sugerida' => 'Verificar ' . $cargosTxt . ' en una fuente oficial del cliente (por ejemplo, el portal de proveedores) antes de usarlos en el plan; hasta entonces cada uno es una tarea de verificación, no contactos.',
            'evidencia_parcial' => 'Confirmar con una fuente oficial del cliente lo que hoy solo declara el profesional o reporta un tercero sobre ' . $cargosTxt . ' (por ejemplo, buscar en el portal de proveedores el área que evalúa homologaciones) y registrar la nueva afirmación con su fecha.',
            default => '',
        };
        // Las consultas previstas en la matriz del D0 se incluyen en la tarea.
        $consultas = array_filter([$celda['consulta_es'] ?? null, $celda['consulta_en'] ?? null]);
        if ($consultas) {
            $t .= ' Consultas previstas en la matriz del D0: ' . implode(' / ', array_map(fn($q) => '«' . $q . '»', $consultas)) . '.';
        } else {
            $t .= ' La matriz del D0 no prevé consultas para esta celda: definir una en español y otra en inglés.';
        }
        return $t;
    }
}
