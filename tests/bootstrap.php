<?php
// Carga el código que DECIDE (verificador, auditor, validador del plan). Ninguna prueba abre la base ni llama a la API:
// si alguna lo intentara, db() fallaría porque esta bandera apunta a una configuración inexistente.
define('PREVERIX_PRUEBAS', true);
require_once __DIR__ . '/../app/lib/Verificador.php';
require_once __DIR__ . '/../app/lib/Auditor.php';
require_once __DIR__ . '/../app/lib/ValidadorPlan.php';
require_once __DIR__ . '/../app/lib/ClienteIA.php';
require_once __DIR__ . '/Fixtures.php';
