<?php
// Plantilla de configuración de la base de datos
return [
    'db' => [
        'host' => '127.0.0.1',
        // Puerto de MariaDB publicado por compose.yaml en el servidor Debian.
        'port' => 3307,
        'user' => 'tienda_app',
        'pass' => 'CAMBIAR_EN_LOCAL',
        'name' => 'tienda_lab',
        'charset' => 'utf8mb4'
    ]
];
