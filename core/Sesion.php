<?php
/**
 * Manejo de sesión con parámetros seguros y mensajes "flash".
 */
final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $inactividad = (int)config('sesion.inactividad', 7200);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        // Sin esto PHP añade "Expires: 1981" y "Pragma: no-cache" y anula el caché de fotos/documentos.
        // Las cabeceras de caché las define index.php (páginas) y ArchivoService (archivos).
        session_cache_limiter('');
        ini_set('session.gc_maxlifetime', (string)$inactividad);

        session_name((string)config('sesion.nombre', 'jaaz_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => base_url() !== '' ? base_url() . '/' : '/',
            'secure'   => es_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $ahora = time();
        if (isset($_SESSION['ultima_actividad']) && ($ahora - $_SESSION['ultima_actividad']) > $inactividad) {
            $teniaUsuario = isset($_SESSION['uid']);
            $_SESSION = [];
            session_regenerate_id(true);
            if ($teniaUsuario) {
                self::flash('info', 'Tu sesión se cerró por inactividad. Ingresa de nuevo.');
            }
        }
        $_SESSION['ultima_actividad'] = $ahora;
    }

    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    /** @return array<int, array{tipo:string, mensaje:string}> */
    public static function consumirFlash(): array
    {
        $mensajes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $mensajes;
    }

    /** Cierra la sesión actual y destruye la cookie. */
    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }
}
