<?php
/**
 * Enrutador básico: ?r=<modulo>/<accion>  →  <Modulo>Controller::<accion>Action().
 * Solo se pueden invocar métodos terminados en "Action" de clases que extienden Controller.
 */
final class Router
{
    public static function despachar(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($metodo, ['GET', 'POST', 'HEAD'], true)) {
            http_response_code(405);
            header('Allow: GET, POST, HEAD');
            exit('Método no permitido.');
        }

        try {
            $ruta = (string)($_GET['r'] ?? 'inicio/index');
            if (!preg_match('~^([a-z]+)/([A-Za-z]+)$~', $ruta, $m)) {
                (new InicioController())->noEncontrado();
                return;
            }
            [, $modulo, $accion] = $m;

            $clase = ucfirst($modulo) . 'Controller';
            if (!class_exists($clase) || !is_subclass_of($clase, Controller::class)) {
                (new InicioController())->noEncontrado();
                return;
            }

            $controlador = new $clase();
            $metodoAccion = $accion . 'Action';
            if (!is_callable([$controlador, $metodoAccion])) {
                $controlador->noEncontrado();
                return;
            }

            $controlador->antes($accion);
            $controlador->$metodoAccion();
        } catch (Throwable $e) {
            self::error($e);
        }
    }

    private static function error(Throwable $e): void
    {
        error_log(sprintf('[%s] %s en %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
        if (!headers_sent()) {
            http_response_code(500);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $detalle = config('app.debug') ? '<pre>' . e((string)$e) . '</pre>' : '';
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Error del sistema</title>'
            . '<link rel="stylesheet" href="' . e(asset('css/main.css')) . '"></head><body>'
            . '<main class="contenedor"><h1>Algo salió mal</h1>'
            . '<p>Ocurrió un problema en el sistema. Inténtalo de nuevo en unos minutos; '
            . 'si persiste, avisa a un administrador.</p>'
            . '<p><a class="btn" href="' . e(url('inicio/index')) . '">Volver al inicio</a></p>'
            . $detalle . '</main></body></html>';
    }
}
