<?php
/**
 * Formatos de campo reutilizables. Cada método recibe el valor ya limpio (Validador::limpiar) y devuelve
 * [valor normalizado, mensaje de error|null]. El servidor es quien manda; el navegador solo ayuda
 * (atributos HTML en core/views/crud/_campos.php y assets/js/app.js repiten estas reglas).
 */
final class Formato
{
    /** Partículas que se quedan en minúscula dentro de un nombre ("María de los Ángeles"). */
    private const PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'e'];

    /** Nombres de persona o familia: solo letras, espacios, apóstrofe y guion; cada palabra con mayúscula inicial. */
    public static function nombre(string $valor, string $etiqueta, int $palabras = 1): array
    {
        $valor = str_replace('’', "'", (string)preg_replace('/\s+/u', ' ', $valor));
        if (!preg_match("/^\\p{L}[\\p{L} '\\-]*$/u", $valor)) {
            return [$valor, "$etiqueta solo puede tener letras, sin números ni símbolos."];
        }
        if (count(explode(' ', $valor)) < $palabras) {
            return [$valor, $palabras === 2 ? "$etiqueta debe incluir nombre y apellido." : "$etiqueta está incompleto."];
        }
        return [self::capitalizar($valor, true), null];
    }

    /** Títulos y nombres de negocio u organización: primera letra de cada palabra en mayúscula (no toca siglas). */
    public static function titulo(string $valor): string
    {
        return self::capitalizar((string)preg_replace('/\s+/u', ' ', $valor), false);
    }

    /** Teléfono venezolano: 11 dígitos, 04XX/02XX; se guarda como 0414-1234567. */
    public static function telefono(string $valor, string $etiqueta): array
    {
        $d = (string)preg_replace('/[\s\-().]/', '', $valor);
        if (preg_match('/^(\+58|58)(\d{10})$/', $d, $m)) {
            $d = '0' . $m[2];
        }
        if (!preg_match('/^0(2\d{2}|4(12|14|16|24|26))\d{7}$/', $d)) {
            return [$valor, "$etiqueta no es válido. Escribe 11 dígitos, por ejemplo 0414-1234567."];
        }
        return [substr($d, 0, 4) . '-' . substr($d, 4), null];
    }

    /** Correo: siempre en minúsculas, sin espacios y con dominio completo (usuario@dominio.com). */
    public static function correo(string $valor, string $etiqueta): array
    {
        $valor = mb_strtolower($valor);
        if (!filter_var($valor, FILTER_VALIDATE_EMAIL) || !preg_match('/@[^@\s]+\.[a-z]{2,}$/', $valor)) {
            return [$valor, "$etiqueta debe ser un correo válido. Ejemplo: nombre@correo.com."];
        }
        return [$valor, null];
    }

    /** Edificio, apartamento, módulo: letras, números y guion ("3-B"). Los códigos cortos van en mayúsculas. */
    public static function codigo(string $valor, string $etiqueta): array
    {
        $valor = (string)preg_replace('/\s+/u', ' ', $valor);
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} \-\/.]*$/u', $valor)) {
            return [$valor, "$etiqueta solo puede tener letras, números y guiones."];
        }
        return [mb_strlen($valor) <= 6 ? mb_strtoupper($valor) : self::capitalizar($valor, false), null];
    }

    /**
     * Cédula a partir del par de campos "<nombre>_tipo" (V/E) + "<nombre>" (solo números).
     * Devuelve [cédula normalizada "V-12345678" | texto original si no es válida, error|null].
     */
    public static function cedula(array $entrada, string $nombre, string $etiqueta): array
    {
        $numero = Validador::limpiar($entrada[$nombre] ?? '');
        $letra = strtoupper(Validador::limpiar($entrada[$nombre . '_tipo'] ?? 'V'));
        if ($numero === '') {
            return ['', null];
        }
        // Compatibilidad: quien escriba "V-12345678" completo (p. ej. un CSV o una base anterior) también se acepta.
        if (!preg_match('/^\d+$/', $numero) && !preg_match('/^[VvEe][\s\-]?\d+$/', $numero)) {
            return [$numero, "$etiqueta debe tener solo números, por ejemplo 12345678."];
        }
        $cedula = Cedula::normalizar(ctype_digit($numero) ? (($letra === 'E' ? 'E' : 'V') . $numero) : $numero);
        return $cedula === null
            ? [$numero, "$etiqueta debe tener entre 5 y 9 números."]
            : [$cedula, null];
    }

    /** Mayúscula inicial por palabra (tras espacio, apóstrofe o guion). $minusculas: pasa antes el resto a minúscula. */
    private static function capitalizar(string $valor, bool $minusculas): string
    {
        if ($minusculas) {
            $valor = mb_strtolower($valor);
        }
        $valor = (string)preg_replace_callback(
            "/(^|[ '\\-])(\\p{L})/u",
            static fn(array $m): string => $m[1] . mb_strtoupper($m[2]),
            $valor
        );
        $palabras = explode(' ', $valor);
        foreach ($palabras as $i => $p) {
            if ($i > 0 && in_array(mb_strtolower($p), self::PARTICULAS, true)) {
                $palabras[$i] = mb_strtolower($p);
            }
        }
        return implode(' ', $palabras);
    }
}
