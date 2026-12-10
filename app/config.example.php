<?php
// Copia este archivo como config.php y ajusta los valores de tu XAMPP.
// config.php está en .gitignore: nunca se sube al repositorio.
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'preverix',
    'db_user' => 'root',
    'db_pass' => '',          // XAMPP trae root sin contraseña por defecto
    // 'local' en XAMPP. En el despliegue: 'produccion' y un usuario distinto de root (database/usuario-app.sql).
    'entorno' => 'local',
];
