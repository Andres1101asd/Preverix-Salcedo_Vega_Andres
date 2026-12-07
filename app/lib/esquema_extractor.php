<?php
// Esquema de salida OBLIGATORIO del extractor (Documento 4, sección 3.1).
// Sin agregar ni quitar campos. Es el mismo esquema que se envía a la API
// (salida estructurada) y el que comprueba VR-1 en Verificador::vr1Esquema().

const SUJETO_TIPOS = ['organizacion', 'cargo', 'persona'];
const ATRIBUTOS    = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
const IDIOMAS      = ['es', 'en'];
const CAMPOS_AFIRMACION = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal',
                           'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'];

function esquema_extractor(): array
{
    return [
        'type' => 'object',
        'properties' => [
            'afirmaciones' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'sujeto_tipo'   => ['type' => 'string', 'enum' => SUJETO_TIPOS],
                        'sujeto'        => ['type' => 'string'],
                        'atributo'      => ['type' => 'string', 'enum' => ATRIBUTOS],
                        'valor'         => ['type' => 'string'],
                        'texto_literal' => ['type' => 'string', 'description' => 'fragmento exacto de la fuente'],
                        'idioma'        => ['type' => 'string', 'enum' => IDIOMAS],
                        'traduccion_es' => ['type' => ['string', 'null']],
                        'es_inferencia' => ['type' => 'boolean'],
                        'es_vacante'    => ['type' => 'boolean'],
                    ],
                    'required' => CAMPOS_AFIRMACION,
                    'additionalProperties' => false,
                ],
            ],
            'instrucciones_detectadas' => [
                'type' => 'array',
                'items' => ['type' => 'string', 'description' => 'fragmento exacto de la fuente'],
            ],
        ],
        'required' => ['afirmaciones', 'instrucciones_detectadas'],
        'additionalProperties' => false,
    ];
}
