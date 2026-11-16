<?php
/**
 * Protección CSRF: token por sesión que debe acompañar a todo formulario POST.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function validar(): bool
    {
        $enviado = $_POST['_csrf'] ?? '';
        return is_string($enviado) && $enviado !== ''
            && !empty($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $enviado);
    }
}
