<?php
/**
 * Arranque común (web, cron e instalador): constantes, helpers y autocarga de clases.
 */
if (!defined('ROOT')) {
    define('ROOT', dirname(__DIR__));
}

require_once ROOT . '/core/helpers.php';

spl_autoload_register(static function (string $clase): void {
    if (!preg_match('/^[A-Za-z]+$/', $clase)) {
        return;
    }
    if ($clase === 'Database') {
        require_once ROOT . '/config/database.php';
        return;
    }
    $core = ROOT . '/core/' . $clase . '.php';
    if (is_file($core)) {
        require_once $core;
        return;
    }
    // Feature-First: features/<modulo>/<clase_en_snake_case>.php
    $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $clase));
    foreach (glob(ROOT . '/features/*/' . $snake . '.php') ?: [] as $archivo) {
        require_once $archivo;
        return;
    }
});

date_default_timezone_set((string)config('app.zona_horaria', 'America/Caracas'));
mb_internal_encoding('UTF-8');

$debug = (bool)config('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
