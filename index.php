<?php
/**
 * Punto de entrada único (front controller).
 * Rutas: index.php?r=<modulo>/<accion>   (ver core/Router.php)
 */
define('ROOT', __DIR__);
require ROOT . '/core/bootstrap.php';

// Cabeceras de seguridad. El CSP no permite scripts ni estilos en línea: todo vive en assets/.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('Cache-Control: private, no-cache');
if (es_https()) {
    header('Strict-Transport-Security: max-age=15552000');
}

Sesion::iniciar();

// Respaldo automático semanal sin necesidad de cron (se ejecuta al terminar la respuesta).
register_shutdown_function(['RespaldoService', 'revisarProgramado']);

Router::despachar();
