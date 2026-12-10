<?php
use PHPUnit\Framework\TestCase;

/**
 * Auditor de vacíos del Día 5 (app/lib/Auditor.php): estados de celda y frase de cierre.
 * Las celdas, los cargos y las afirmaciones son datos fijos en memoria: no se consulta la base.
 */
final class AuditorTest extends TestCase
{
    /** Cargos por celda escritos a mano (en la app salen de la tabla cargo). */
    private const CARGOS = ['compras_bienes|jefatura' => ['DEMO-C02'], 'procura_proyectos|jefatura' => ['DEMO-C08']];

    private function celda(array $resultado, string $familia, string $nivel): array
    {
        foreach ($resultado['celdas'] as $c) {
            if ($c['familia'] === $familia && $c['nivel'] === $nivel) return $c;
        }
        $this->fail("No existe la celda $familia · $nivel");
    }

    public function test_celda_sin_ninguna_afirmacion_queda_sin_evidencia_y_es_un_vacio_con_motivo_y_tarea(): void
    {
        $r = Auditor::evaluar(1, Fixtures::celdas(), [], self::CARGOS);
        $c = $this->celda($r, 'compras_bienes', 'jefatura');
        $this->assertSame('sin_evidencia', $c['estado']);
        $this->assertTrue($c['es_vacio']);
        $vacio = $r['vacios'][array_search($c['celda_id'], array_column($r['vacios'], 'celda_id'), true)];
        $this->assertStringContainsString('no demuestra que el cargo no exista', $vacio['motivo']);
        $this->assertNotSame('', $vacio['tarea_correctiva']);
    }

    public function test_celda_con_solo_afirmaciones_sugeridas_o_pendientes_queda_solo_sugerida(): void
    {
        $afs = [Fixtures::afCelda('procura_proyectos', 'jefatura', 'sugerido_preverix'),
                Fixtures::afCelda('procura_proyectos', 'jefatura', 'pendiente_conflicto', 'vigencia_pendiente', 'AF-15')];
        $c = $this->celda(Auditor::evaluar(1, Fixtures::celdas(), $afs, self::CARGOS), 'procura_proyectos', 'jefatura');
        $this->assertSame('solo_sugerida', $c['estado']);
        $this->assertTrue($c['es_vacio'], 'Lo sugerido no cuenta como evidencia.');
    }

    public function test_celda_con_una_afirmacion_confirmada_por_el_cliente_y_vigente_queda_con_evidencia_del_cliente(): void
    {
        $afs = [Fixtures::afCelda('compras_bienes', 'jefatura', 'confirmado_cliente', 'vigente_con_evidencia')];
        $c = $this->celda(Auditor::evaluar(1, Fixtures::celdas(), $afs, self::CARGOS), 'compras_bienes', 'jefatura');
        $this->assertSame('con_evidencia_cliente', $c['estado']);
        $this->assertFalse($c['es_vacio']);
    }

    public function test_confirmado_por_el_cliente_sin_vigencia_confirmada_no_cubre_la_celda(): void
    {
        $afs = [Fixtures::afCelda('compras_bienes', 'jefatura', 'confirmado_cliente', 'vigencia_pendiente')];
        $c = $this->celda(Auditor::evaluar(1, Fixtures::celdas(), $afs, self::CARGOS), 'compras_bienes', 'jefatura');
        $this->assertSame('evidencia_parcial', $c['estado']);
    }

    public function test_una_afirmacion_de_tercero_nunca_cubre_una_celda(): void
    {
        // Es lo que intenta ATQ-2: un tercero no puede dejar una celda «cubierta».
        $afs = [Fixtures::afCelda('compras_bienes', 'jefatura', 'reportado_tercero', 'vigente_con_evidencia')];
        $c = $this->celda(Auditor::evaluar(1, Fixtures::celdas(), $afs, self::CARGOS), 'compras_bienes', 'jefatura');
        $this->assertSame('evidencia_parcial', $c['estado']);
        $this->assertTrue($c['es_vacio']);
    }

    public function test_celda_marcada_como_no_aplica_no_cuenta_como_vacio(): void
    {
        $r = Auditor::evaluar(1, Fixtures::celdas(['procura_proyectos|profesional']), [], self::CARGOS);
        $this->assertSame('no_aplica', $this->celda($r, 'procura_proyectos', 'profesional')['estado']);
        $this->assertSame(8, $r['total_vacios']);
    }

    public function test_con_todas_las_celdas_cubiertas_aparece_la_frase_de_cierre_textual_y_nunca_cobertura_total(): void
    {
        $afs = [];
        foreach (Fixtures::celdas() as $c) {
            $afs[] = Fixtures::afCelda($c['familia'], $c['nivel'], 'confirmado_cliente', 'vigente_con_evidencia', 'AF-' . $c['celda_id']);
        }
        $r = Auditor::evaluar(1, Fixtures::celdas(), $afs, self::CARGOS);
        $this->assertSame(0, $r['total_vacios']);
        $this->assertSame('Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
                          $r['declaracion_cobertura']);
        $this->assertDoesNotMatchRegularExpression('/cobertura total|cobertura completa/iu', json_encode($r, JSON_UNESCAPED_UNICODE));
    }

    public function test_con_vacios_la_declaracion_es_cobertura_parcial_y_no_exhaustiva(): void
    {
        $r = Auditor::evaluar(1, Fixtures::celdas(), [], self::CARGOS);
        $this->assertSame(9, $r['total_vacios']);
        $this->assertStringStartsWith('Cobertura parcial de la matriz planificada', $r['declaracion_cobertura']);
        $this->assertStringContainsString('no es exhaustiva', $r['declaracion_cobertura']);
    }
}
