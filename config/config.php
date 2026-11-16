<?php
/**
 * Configuración del sistema.
 *
 * NO edite este archivo en producción: copie config.sample.php como
 * config.local.php y sobrescriba allí solo lo que necesite (credenciales de BD, etc.).
 */

$base = [
    'app' => [
        'nombre'      => 'Urbanización José Antonio Anzoátegui',
        'ubicacion'   => 'Sector Mesones, Barcelona, Estado Anzoátegui',
        'zona_horaria' => 'America/Caracas',
        'url_base'    => '',      // vacío = se detecta solo (útil si el sitio está en una subcarpeta)
        'debug'       => false,   // true solo en desarrollo: muestra los errores en pantalla
    ],
    'db' => [
        'host'    => 'localhost',
        'puerto'  => '',
        'nombre'  => 'db_comunidad_jaaz',
        'usuario' => 'root',
        'clave'   => '',
        'charset' => 'utf8mb4',
        'zona'    => '-04:00',    // Venezuela no usa horario de verano
    ],
    // Módulos que cualquier visitante (sin iniciar sesión) puede consultar.
    // El censo NO está aquí: sus datos son privados; solo sus estadísticas son públicas.
    'publico' => [
        'inicio', 'historia', 'infraestructura', 'organizaciones',
        'emprendimientos', 'noticias', 'repositorio', 'busqueda',
    ],
    'sesion' => [
        'nombre'      => 'jaaz_sid',
        'inactividad' => 7200,    // segundos sin actividad antes de cerrar la sesión
    ],
    'seguridad' => [
        'max_intentos'    => 5,   // intentos fallidos antes de bloquear la cuenta
        'bloqueo_minutos' => 15,
        'clave_min'       => 8,
    ],
    'subidas' => [
        'max_documento' => 10 * 1024 * 1024,
        'max_imagen'    => 8 * 1024 * 1024,
        'max_video'     => 30 * 1024 * 1024,
    ],
    'respaldos' => [
        'dias'      => 7,         // frecuencia del respaldo automático (0 = desactivado)
        'conservar' => 8,         // cantidad de respaldos que se guardan
    ],
];

$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

$esLista = static function ($v): bool {
    return is_array($v) && ($v === [] || array_keys($v) === range(0, count($v) - 1));
};

foreach ($local as $clave => $valor) {
    if (is_array($valor) && isset($base[$clave]) && is_array($base[$clave]) && !$esLista($valor)) {
        $base[$clave] = array_merge($base[$clave], $valor);
    } else {
        $base[$clave] = $valor;
    }
}

return $base;
