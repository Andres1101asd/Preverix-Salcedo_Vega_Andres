<?php
// Escrituras que hace el verificador en la base: buscar o crear cargo, persona y vínculo,
// e insertar afirmaciones. No contiene reglas de decisión: esas están en Verificador.php.
require_once __DIR__ . '/db.php';

class Ingesta
{
    public static function normalizar(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** Clave de comparación: espacios normalizados y minúsculas. */
    public static function clave(?string $s): string
    {
        return mb_strtolower(self::normalizar((string)$s), 'UTF-8');
    }

    public static function organizacionId(): int
    {
        return (int)fila('SELECT id FROM organizacion ORDER BY id LIMIT 1')['id'];
    }

    public static function buscarCargo(string $titulo): ?int
    {
        foreach (consulta('SELECT id, titulo_original, titulo_traducido FROM cargo') as $c) {
            if (self::clave($c['titulo_original']) === self::clave($titulo)) return (int)$c['id'];
        }
        return null;
    }

    /** Crea un cargo con el título tal como aparece en la fuente (INV-2). Simulado si la fuente lo es (DEMO-). */
    public static function crearCargo(string $titulo, string $idioma, ?string $traduccion, array $fuente): int
    {
        $simulado = (int)$fuente['es_simulada'];
        $prefijo = $simulado ? 'DEMO-C' : 'CAR-';
        [$familia, $nivel] = self::clasificarCargo($titulo . ' ' . $traduccion);
        $st = db()->prepare('INSERT INTO cargo (codigo, es_simulado, organizacion_id, titulo_original, idioma, titulo_traducido, familia, nivel)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([self::siguienteCodigo('cargo', $prefijo, 2), $simulado, self::organizacionId(),
                      self::normalizar($titulo), $idioma, $idioma === 'en' ? $traduccion : null, $familia, $nivel]);
        return (int)db()->lastInsertId();
    }

    /** Clasificación determinista (código, sin IA) por palabras clave del título. */
    public static function clasificarCargo(string $titulo): array
    {
        $t = self::clave($titulo);
        $familia = match (true) {
            (bool)preg_match('/almac|invent|material|warehouse/u', $t)        => 'materiales_almacenes',
            (bool)preg_match('/proyecto|project|procura/u', $t)               => 'procura_proyectos',
            (bool)preg_match('/compra|comprador|abastec|purchas|buyer|procurement/u', $t) => 'compras_bienes',
            default => 'otra',
        };
        $nivel = match (true) {
            (bool)preg_match('/gerente|gerencia|manager|director/u', $t)              => 'gerencia',
            (bool)preg_match('/jefe|jefatura|superintend|head|lead/u', $t)           => 'jefatura',
            default => 'profesional',
        };
        return [$familia, $nivel];
    }

    public static function buscarOCrearPersona(string $nombre, array $fuente): int
    {
        foreach (consulta('SELECT id, nombre FROM persona') as $p) {
            if (self::clave($p['nombre']) === self::clave($nombre)) return (int)$p['id'];
        }
        // Regla de datos: solo es real si la publica una fuente oficial real del cliente.
        $real = !$fuente['es_simulada'] && $fuente['tipo_fuente'] === 'oficial_cliente';
        $st = db()->prepare('INSERT INTO persona (codigo, nombre, es_simulada, fuente_publicacion_id) VALUES (?, ?, ?, ?)');
        $st->execute([self::siguienteCodigo('persona', $real ? 'PER-' : 'DEMO-', 3), self::normalizar($nombre),
                      $real ? 0 : 1, $real ? (int)$fuente['id'] : null]);
        return (int)db()->lastInsertId();
    }

    public static function buscarOCrearVinculo(int $personaId, ?int $cargoId): int
    {
        $v = fila('SELECT id FROM vinculo WHERE persona_id = ? AND cargo_id <=> ?', [$personaId, $cargoId]);
        if ($v) return (int)$v['id'];
        $st = db()->prepare('INSERT INTO vinculo (persona_id, organizacion_id, cargo_id) VALUES (?, ?, ?)');
        $st->execute([$personaId, self::organizacionId(), $cargoId]);
        return (int)db()->lastInsertId();
    }

    /** VR-7: ¿ya existe la misma afirmación (sujeto, atributo, valor) de la misma fuente? */
    public static function existeAfirmacion(string $tipo, int $sujetoId, ?string $sujetoTexto, string $atributo,
                                            string $valor, int $fuenteId): ?int
    {
        $filas = consulta('SELECT id, sujeto_texto, valor, texto_literal FROM afirmacion
                            WHERE sujeto_tipo = ? AND sujeto_id = ? AND atributo = ? AND fuente_id = ?',
                          [$tipo, $sujetoId, $atributo, $fuenteId]);
        foreach ($filas as $f) {
            $mismoSujeto = self::clave($f['sujeto_texto']) === self::clave($sujetoTexto);
            $mismoValor  = self::clave($f['valor']) === self::clave($valor);
            if ($mismoSujeto && $mismoValor) return (int)$f['id'];
        }
        return null;
    }

    public static function insertarAfirmacion(array $d): int
    {
        $st = db()->prepare('INSERT INTO afirmacion (sujeto_tipo, sujeto_id, sujeto_texto, atributo, valor, texto_literal,
                                    idioma, traduccion_es, es_inferencia, extraccion_id, fuente_id, estado_evidencia, estado_vigencia)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$d['sujeto_tipo'], $d['sujeto_id'], $d['sujeto_texto'], $d['atributo'], $d['valor'], $d['texto_literal'],
                      $d['idioma'], $d['traduccion_es'], $d['es_inferencia'], $d['extraccion_id'], $d['fuente_id'],
                      $d['estado_evidencia'], $d['estado_vigencia']]);
        return (int)db()->lastInsertId();
    }

    private static function siguienteCodigo(string $tabla, string $prefijo, int $digitos): string
    {
        $max = 0;
        foreach (consulta("SELECT codigo FROM $tabla WHERE codigo LIKE ?", [$prefijo . '%']) as $r) {
            $resto = substr($r['codigo'], strlen($prefijo));
            if (ctype_digit($resto)) $max = max($max, (int)$resto);
        }
        return $prefijo . str_pad((string)($max + 1), $digitos, '0', STR_PAD_LEFT);
    }
}
