<?php
/**
 * Copie este archivo como config.local.php y complete los datos de su hosting.
 * config.local.php no se sube a git (contiene credenciales).
 */
return [
    'db' => [
        'host'    => 'localhost',
        'nombre'  => 'usuario_comunidad',   // en cPanel suele llevar el prefijo de su cuenta
        'usuario' => 'usuario_comunidad',
        'clave'   => 'CAMBIE_ESTA_CLAVE',
    ],
    'app' => [
        'debug' => false,
        // 'url_base' => '/comunidad',      // solo si la detección automática falla
    ],
    // 'publico' => ['inicio', 'historia', 'noticias'],   // restringir qué ve un visitante
];
