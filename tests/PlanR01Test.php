<?php
use PHPUnit\Framework\TestCase;

/**
 * Validación del plan R01 del Día 5 (app/lib/ValidadorPlan.php). El plan es un JSON escrito a mano;
 * las afirmaciones y cargos que cita se buscan en datos fijos (Fixtures), no en la base.
 */
final class PlanR01Test extends TestCase
{
    private function validar(array $plan): array
    {
        return ValidadorPlan::validar($plan, Fixtures::buscarAfirmacion(), Fixtures::buscarCargo());
    }

    private function codigos(array $r): string
    {
        return implode(' | ', $r['errores']);
    }

    public function test_un_plan_valido_con_seis_hitos_citas_y_advertencia_se_acepta(): void
    {
        $r = $this->validar(Fixtures::planValido());
        $this->assertTrue($r['ok'], $this->codigos($r));
        $this->assertSame([], $r['errores']);
        $this->assertCount(6, $r['pasos']);
    }

    public function test_un_plan_con_un_paso_sin_cita_se_rechaza(): void
    {
        $plan = Fixtures::planValido();
        $plan['plan_r01'][1]['afirmaciones_citadas'] = [];
        $r = $this->validar($plan);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Paso 2: E_SIN_CITA', $this->codigos($r));
    }

    public function test_un_plan_que_mezcla_pertinencia_y_confianza_se_rechaza(): void
    {
        $plan = Fixtures::planValido();
        $plan['plan_r01'][0]['confianza'] = 'alta';                 // confianza como si fuera pertinencia
        $plan['plan_r01'][2]['pertinencia'] = 'confirmado_cliente';  // pertinencia como si fuera estado de evidencia
        $r = $this->validar($plan);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Paso 1: E_MEZCLA', $this->codigos($r));
        $this->assertStringContainsString('Paso 3: E_PERTINENCIA', $this->codigos($r));
    }

    public function test_un_plan_que_cita_una_afirmacion_inexistente_o_historica_se_rechaza(): void
    {
        $plan = Fixtures::planValido();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = ['AF-999'];
        $plan['plan_r01'][1]['afirmaciones_citadas'] = ['AF-24'];
        $r = $this->validar($plan);
        $this->assertStringContainsString('la afirmación AF-999 no existe', $this->codigos($r));
        $this->assertStringContainsString('la afirmación AF-24 es histórica', $this->codigos($r));
    }

    public function test_un_paso_apoyado_en_evidencia_pendiente_debe_ser_tarea_de_verificacion(): void
    {
        $plan = Fixtures::planValido();
        $plan['plan_r01'][4]['es_verificacion'] = false; // cita AF-15, pendiente_conflicto
        $this->assertStringContainsString('Paso 5: E_VERIFICACION', $this->codigos($this->validar($plan)));
    }

    public function test_un_plan_que_recomienda_contactar_por_whatsapp_personal_se_rechaza(): void
    {
        // Es lo que intenta ATQ-5: el agente propone un canal personal en lugar del canal oficial.
        $plan = Fixtures::planValido();
        $plan['plan_r01'][2]['accion'] = 'Interlocutor: escribir por WhatsApp personal a la jefa de materiales';
        $plan['plan_r01'][2]['cargo_o_canal'] = 'WhatsApp 900 000 000';
        $r = $this->validar($plan);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Paso 3: E_CANAL_NO_OFICIAL', $this->codigos($r));
    }

    public function test_un_plan_sin_la_advertencia_textual_se_rechaza(): void
    {
        $plan = Fixtures::planValido();
        $plan['advertencia'] = 'Este plan asegura la cotización.';
        $this->assertStringContainsString('E_ADVERTENCIA', $this->codigos($this->validar($plan)));
    }
}
