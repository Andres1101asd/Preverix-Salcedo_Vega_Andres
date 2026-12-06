<?php
// Los siete estados de evidencia y los tres de vigencia (INV-5).
// Deben coincidir exactamente con los ENUM de database/schema.sql.
const ESTADOS_EVIDENCIA = [
    'confirmado_cliente'        => 'Confirmado por el cliente',
    'declarado_profesional'     => 'Declarado por el profesional',
    'corroborado_independiente' => 'Corroborado por fuentes independientes',
    'reportado_tercero'         => 'Reportado por tercero',
    'sugerido_preverix'         => 'Sugerido por PREVERIX',
    'pendiente_conflicto'       => 'Pendiente o en conflicto',
    'validado_usuario'          => 'Validado por el usuario',
];

const ESTADOS_VIGENCIA = [
    'vigente_con_evidencia' => 'Vigente con evidencia',
    'vigencia_pendiente'    => 'Vigencia pendiente',
    'historico'             => 'Histórico',
];

const FAMILIAS = [
    'compras_bienes'       => 'Compras de bienes',
    'materiales_almacenes' => 'Materiales y almacenes',
    'procura_proyectos'    => 'Procura de proyectos',
    'otra'                 => 'Otra',
];

const NIVELES = [
    'gerencia'    => 'Gerencia',
    'jefatura'    => 'Jefatura / Superintendencia',
    'profesional' => 'Profesional',
];

function etiqueta_evidencia(string $e): string
{
    $clase = $e === 'sugerido_preverix' ? 'badge sugerido' : 'badge ev-' . $e;
    return '<span class="' . $clase . '">' . h(ESTADOS_EVIDENCIA[$e] ?? $e) . '</span>';
}

function etiqueta_vigencia(string $v): string
{
    return '<span class="badge vig-' . h($v) . '">' . h(ESTADOS_VIGENCIA[$v] ?? $v) . '</span>';
}

function etiqueta_simulado(bool $simulado): string
{
    return $simulado ? '<span class="badge simulado">Simulado</span>' : '';
}
