<?php
/**
 * Validación y saneamiento de formularios a partir de una definición de campos:
 *
 *   'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'requerido' => true, 'max' => 100]
 *
 * Tipos: text, textarea, tel, email, cedula, number, date, select (requiere 'opciones').
 * 'formato' (opcional, en tipo text): nombre (con 'palabras' => n), titulo, codigo. Ver core/Formato.php.
 * tel valida teléfonos venezolanos; email exige dominio completo; cedula une "<campo>_tipo" (V/E) + "<campo>" (números).
 */
final class Validador
{
    private const MAX_POR_DEFECTO = ['text' => 255, 'textarea' => 20000, 'tel' => 20, 'email' => 100];

    /**
     * @return array{0: array<string, mixed>, 1: array<string, string>}  [datos limpios, errores]
     */
    public static function validar(array $campos, array $entrada): array
    {
        $datos = [];
        $errores = [];

        foreach ($campos as $nombre => $c) {
            $tipo = $c['tipo'] ?? 'text';
            $etiqueta = $c['etiqueta'] ?? $nombre;
            $valor = self::limpiar($entrada[$nombre] ?? '', $tipo === 'textarea');
            if ($tipo === 'cedula') {
                [$valor, $error] = Formato::cedula($entrada, $nombre, $etiqueta);
                if ($error !== null) {
                    $errores[$nombre] = $error;
                    $datos[$nombre] = null;
                    continue;
                }
            }

            if ($valor === '') {
                if (!empty($c['requerido'])) {
                    $errores[$nombre] = "$etiqueta es obligatorio.";
                }
                $datos[$nombre] = null;
                continue;
            }

            $max = $c['max'] ?? (self::MAX_POR_DEFECTO[$tipo] ?? 255);
            if (in_array($tipo, ['text', 'textarea', 'tel', 'email', 'cedula'], true) && mb_strlen($valor) > $max) {
                $errores[$nombre] = "$etiqueta no puede superar $max caracteres.";
                continue;
            }
            if (isset($c['largoMin']) && mb_strlen($valor) < $c['largoMin']) {
                $errores[$nombre] = "$etiqueta debe tener al menos {$c['largoMin']} caracteres.";
                continue;
            }

            switch ($tipo) {
                case 'tel':
                    [$valor, $error] = Formato::telefono($valor, $etiqueta);
                    if ($error !== null) {
                        $errores[$nombre] = $error;
                        continue 2;
                    }
                    break;

                case 'email':
                    [$valor, $error] = Formato::correo($valor, $etiqueta);
                    if ($error !== null) {
                        $errores[$nombre] = $error;
                        continue 2;
                    }
                    break;

                case 'text':
                    switch ($c['formato'] ?? null) {
                        case 'nombre':
                            [$valor, $error] = Formato::nombre($valor, $etiqueta, (int)($c['palabras'] ?? 1));
                            break;
                        case 'codigo':
                            [$valor, $error] = Formato::codigo($valor, $etiqueta);
                            break;
                        case 'titulo':
                            $valor = Formato::titulo($valor);
                            $error = null;
                            break;
                        default:
                            $error = null;
                    }
                    if ($error !== null) {
                        $errores[$nombre] = $error;
                        continue 2;
                    }
                    break;

                case 'number':
                    $opciones = ['options' => [
                        'min_range' => $c['min'] ?? PHP_INT_MIN,
                        'max_range' => $c['max'] ?? PHP_INT_MAX,
                    ]];
                    $n = filter_var($valor, FILTER_VALIDATE_INT, $opciones);
                    if ($n === false) {
                        $rango = (isset($c['min'], $c['max'])) ? " entre {$c['min']} y {$c['max']}" : '';
                        $errores[$nombre] = "$etiqueta debe ser un número entero$rango.";
                        continue 2;
                    }
                    $valor = $n;
                    break;

                case 'date':
                    $f = DateTime::createFromFormat('!Y-m-d', $valor);
                    if (!$f || $f->format('Y-m-d') !== $valor) {
                        $errores[$nombre] = "$etiqueta no es una fecha válida.";
                        continue 2;
                    }
                    if (!empty($c['noFuturo']) && $valor > date('Y-m-d')) {
                        $errores[$nombre] = "$etiqueta no puede ser una fecha futura.";
                        continue 2;
                    }
                    if ($valor < ($c['desde'] ?? '1900-01-01')) {
                        $errores[$nombre] = "$etiqueta no es una fecha válida.";
                        continue 2;
                    }
                    break;

                case 'select':
                    if (!isset($c['opciones'][$valor])) {
                        $errores[$nombre] = "Seleccione una opción válida para $etiqueta.";
                        continue 2;
                    }
                    break;
            }

            $datos[$nombre] = $valor;
        }

        return [$datos, $errores];
    }

    /** Elimina caracteres de control y espacios sobrantes; descarta UTF-8 inválido. */
    public static function limpiar($valor, bool $multilinea = false): string
    {
        if (!is_string($valor)) {
            return '';
        }
        $valor = str_replace("\0", '', $valor);
        if (!mb_check_encoding($valor, 'UTF-8')) {
            return '';
        }
        $valor = str_replace(["\r\n", "\r"], "\n", $valor);
        $valor = (string)preg_replace('/[^\P{C}\n\t]/u', '', $valor);
        if (!$multilinea) {
            $valor = str_replace(["\n", "\t"], ' ', $valor);
        }
        return trim($valor);
    }
}
