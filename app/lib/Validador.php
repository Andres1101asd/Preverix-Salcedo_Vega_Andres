<?php
// Validaciones de la aplicación. La base repite cada regla como segunda barrera (ADR-001).
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalogos.php';

class Validador
{
    /** INV-1: una afirmación sin fuente existente no se guarda. */
    public static function fuente(?string $fuenteId): ?string
    {
        if ($fuenteId === null || $fuenteId === '' || !ctype_digit($fuenteId)) {
            return 'E_SIN_FUENTE: la afirmación debe tener una fuente registrada.';
        }
        if (!fila('SELECT id FROM fuente WHERE id = ?', [(int)$fuenteId])) {
            return 'E_SIN_FUENTE: la fuente indicada no existe.';
        }
        return null;
    }

    /** INV-5: exactamente uno de los siete estados y uno de los tres de vigencia. */
    public static function estados(?string $evidencia, ?string $vigencia): ?string
    {
        if (!array_key_exists((string)$evidencia, ESTADOS_EVIDENCIA)) {
            return 'E_ESTADO_INVALIDO: estado de evidencia fuera de los siete del caso.';
        }
        if (!array_key_exists((string)$vigencia, ESTADOS_VIGENCIA) || $vigencia === 'historico') {
            return 'E_ESTADO_INVALIDO: una afirmación nueva debe ser «vigente con evidencia» o «vigencia pendiente».';
        }
        return null;
    }

    /** Registra el rechazo (R-01, criterio 2). */
    public static function registrarRechazo(string $codigo, string $motivo, array $carga): void
    {
        $st = db()->prepare('INSERT INTO registro_rechazo (origen, codigo_error, motivo, carga_json) VALUES (?, ?, ?, ?)');
        $st->execute(['formulario', $codigo, $motivo, json_encode($carga, JSON_UNESCAPED_UNICODE)]);
    }
}
