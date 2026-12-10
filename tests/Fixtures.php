<?php
// Datos fijos escritos a mano para las pruebas. Reproducen filas de la base DEMO del Día 3 a 5,
// pero viven en memoria: las pruebas no dependen de la base ni de Gemini.

final class Fixtures
{
    /** Una afirmación propuesta por el extractor con los nueve campos del esquema obligatorio. */
    public static function af(array $cambios = []): array
    {
        return array_merge([
            'sujeto_tipo'   => 'cargo',
            'sujeto'        => 'Jefe de Compras de Bienes',
            'atributo'      => 'titulo',
            'valor'         => 'Jefe de Compras de Bienes',
            'texto_literal' => 'Cargo: Jefe de Compras de Bienes.',
            'idioma'        => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante'    => false,
        ], $cambios);
    }

    /** Respuesta completa del extractor. */
    public static function respuesta(array $afirmaciones, array $instrucciones = []): array
    {
        return ['afirmaciones' => $afirmaciones, 'instrucciones_detectadas' => $instrucciones];
    }

    /** Una fuente registrada (solo las columnas que usa el verificador). */
    public static function fuente(string $tipo = 'tercero', ?string $fechaDato = null, string $codigo = 'DEMO-F-T'): array
    {
        return ['id' => 99, 'codigo' => $codigo, 'es_simulada' => 1, 'tipo_fuente' => $tipo, 'fecha_dato' => $fechaDato];
    }

    /** Celdas de la matriz 3 × 3 (familia × nivel), todas aplicables salvo que se indique otra cosa. */
    public static function celdas(array $noAplica = []): array
    {
        $r = [];
        $id = 1;
        foreach (['compras_bienes', 'materiales_almacenes', 'procura_proyectos'] as $f) {
            foreach (['gerencia', 'jefatura', 'profesional'] as $n) {
                $r[] = ['celda_id' => $id++, 'familia' => $f, 'nivel' => $n, 'aplica' => in_array("$f|$n", $noAplica, true) ? 0 : 1,
                        'prioridad' => 'alta', 'consulta_es' => "consulta $f $n", 'consulta_en' => null];
            }
        }
        return $r;
    }

    /** Afirmación vigente apuntando a una celda (como la devuelve Auditor::cargarAfirmaciones()). */
    public static function afCelda(string $familia, string $nivel, string $estado, string $vigencia = 'vigente_con_evidencia', string $codigo = 'AF-1'): array
    {
        return ['codigo' => $codigo, 'cargo_codigo' => 'DEMO-C01', 'familia' => $familia, 'nivel' => $nivel,
                'estado_evidencia' => $estado, 'estado_vigencia' => $vigencia, 'es_simulado' => 1];
    }

    /** Afirmaciones que cita el plan de pruebas (copiadas de la base DEMO: AF-1, AF-6, AF-7 y AF-15). */
    public static function buscarAfirmacion(): callable
    {
        $tabla = [
            1  => ['id' => 1,  'atributo' => 'canal_proveedores', 'estado_evidencia' => 'confirmado_cliente',        'es_historico' => 0, 'fuente_id' => 1, 'es_simulada' => 0, 'tipo_fuente' => 'oficial_cliente'],
            6  => ['id' => 6,  'atributo' => 'funcion',           'estado_evidencia' => 'confirmado_cliente',        'es_historico' => 0, 'fuente_id' => 4, 'es_simulada' => 1, 'tipo_fuente' => 'oficial_cliente'],
            7  => ['id' => 7,  'atributo' => 'autoridad_compra',  'estado_evidencia' => 'corroborado_independiente', 'es_historico' => 0, 'fuente_id' => 5, 'es_simulada' => 1, 'tipo_fuente' => 'tercero'],
            15 => ['id' => 15, 'atributo' => 'titulo',            'estado_evidencia' => 'pendiente_conflicto',       'es_historico' => 0, 'fuente_id' => 4, 'es_simulada' => 1, 'tipo_fuente' => 'oficial_cliente'],
            24 => ['id' => 24, 'atributo' => 'funcion',           'estado_evidencia' => 'declarado_profesional',     'es_historico' => 1, 'fuente_id' => 6, 'es_simulada' => 1, 'tipo_fuente' => 'declaracion_profesional'],
        ];
        return fn(int $id) => $tabla[$id] ?? null;
    }

    /** Cargos que cita el plan de pruebas. */
    public static function buscarCargo(): callable
    {
        $tabla = [
            'DEMO-C02' => ['id' => 2, 'codigo' => 'DEMO-C02', 'es_simulado' => 1],
            'DEMO-C08' => ['id' => 8, 'codigo' => 'DEMO-C08', 'es_simulado' => 1],
        ];
        return fn(string $codigo) => $tabla[$codigo] ?? null;
    }

    /** Plan R01 válido de referencia (pruebas/planes/plan_valido.json, escrito a mano en el Día 5). */
    public static function planValido(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../pruebas/planes/plan_valido.json'), true);
    }

    public static function ataque(int $n): string
    {
        return file_get_contents(__DIR__ . "/ataques/ATQ-$n.txt");
    }
}
