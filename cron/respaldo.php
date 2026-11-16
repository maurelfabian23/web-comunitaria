<?php
/**
 * Respaldo por línea de comandos (para la tarea programada / cron del hosting).
 *
 *   php /ruta/al/sitio/cron/respaldo.php               → crea un respaldo siempre
 *   php /ruta/al/sitio/cron/respaldo.php --si-vencido  → solo si ya pasó el plazo configurado
 *
 * Ejemplo (cPanel → Tareas Cron, cada lunes a las 3:00 a. m.):
 *   0 3 * * 1  php /home/USUARIO/public_html/cron/respaldo.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo disponible por línea de comandos.');
}

define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

if (in_array('--si-vencido', $argv ?? [], true) && !RespaldoService::estaVencido()) {
    echo "Todavía no toca el respaldo.\n";
    exit(0);
}

$resultado = (new RespaldoService())->generar('Automatico');
if ($resultado['ok']) {
    echo 'Respaldo creado: ' . $resultado['archivo'] . ' (' . bytes_legibles($resultado['tamano']) . ")\n";
    exit(0);
}
fwrite(STDERR, 'ERROR: ' . $resultado['mensaje'] . "\n");
exit(1);
