<?php
/** Normalización de cédulas venezolanas (V-12345678 / E-12345678). */
final class Cedula
{
    /** Devuelve la cédula normalizada o null si no tiene un formato válido. */
    public static function normalizar(string $cedula): ?string
    {
        $c = strtoupper((string)preg_replace('/[\s.\-]/', '', $cedula));
        if (preg_match('/^(\d{5,9})$/', $c, $m)) {
            return 'V-' . $m[1];
        }
        if (preg_match('/^([VE])(\d{5,9})$/', $c, $m)) {
            return $m[1] . '-' . $m[2];
        }
        return null;
    }
}
