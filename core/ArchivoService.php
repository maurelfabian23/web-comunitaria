<?php
/**
 * Subida y entrega segura de archivos.
 *
 *  - El tipo se determina por el CONTENIDO (finfo), nunca por el nombre ni por lo que dice el navegador.
 *  - Los archivos se guardan con nombre aleatorio fuera del alcance directo del servidor web
 *    (storage/ está protegido) y se entregan siempre a través de PHP.
 *  - Las imágenes se reducen y se re-codifican (ahorra datos móviles y elimina el EXIF/GPS);
 *    para la galería se genera además una miniatura.
 */
final class ArchivoService
{
    public const DOCUMENTOS = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public const MULTIMEDIA = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
    ];

    /** Tipos genéricos que finfo devuelve a veces para archivos de Office; se resuelven por extensión. */
    private const GENERICOS = ['application/zip', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2', 'application/x-cfb'];
    private const POR_EXTENSION = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'doc'  => 'application/msword',
        'xls'  => 'application/vnd.ms-excel',
    ];
    private const CARPETAS = ['documentos', 'multimedia'];
    private const LADO_MAXIMO = 1600;
    private const LADO_MINIATURA = 480;

    public static function ruta(string $carpeta, string $nombre = ''): string
    {
        if (!in_array($carpeta, self::CARPETAS, true)) {
            throw new InvalidArgumentException('Carpeta no permitida.');
        }
        return ROOT . '/storage/uploads/' . $carpeta . ($nombre !== '' ? '/' . basename($nombre) : '');
    }

    /** Tamaño máximo que realmente acepta este servidor (php.ini). */
    public static function limiteServidor(): int
    {
        $subida = self::aBytes((string)ini_get('upload_max_filesize'));
        $post = self::aBytes((string)ini_get('post_max_size'));
        $limites = array_filter([$subida, $post], static fn($n) => $n > 0);
        return $limites ? min($limites) : PHP_INT_MAX;
    }

    /**
     * @param array<string,string> $permitidos mapa mime => extensión
     * @return array{ok: bool, error: ?string, nombre?: string, mime?: string, tamano?: int, original?: string}
     */
    public static function guardar(?array $archivo, string $carpeta, array $permitidos, int $maxBytes): array
    {
        $fallo = static fn(string $m): array => ['ok' => false, 'error' => $m];
        $limite = min($maxBytes, self::limiteServidor());

        if ($archivo === null || !isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return $fallo('Selecciona un archivo.');
        }
        if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            return $fallo('El archivo supera el tamaño máximo permitido (' . bytes_legibles($limite) . ').');
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return $fallo('La carga del archivo se interrumpió. Inténtalo de nuevo.');
        }
        $tmp = (string)$archivo['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            return $fallo('El archivo no se recibió correctamente.');
        }
        if ((int)$archivo['size'] > $limite || (int)$archivo['size'] <= 0) {
            return $fallo('El archivo debe pesar menos de ' . bytes_legibles($limite) . '.');
        }

        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $original = Validador::limpiar((string)($archivo['name'] ?? 'archivo'));
        if (in_array($mime, self::GENERICOS, true)) {
            $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $mime = self::POR_EXTENSION[$extension] ?? $mime;
        }
        if (!isset($permitidos[$mime])) {
            return $fallo('Tipo de archivo no permitido. Formatos aceptados: ' . implode(', ', array_unique($permitidos)) . '.');
        }

        $esImagen = str_starts_with($mime, 'image/');
        if ($esImagen) {
            $info = @getimagesize($tmp);
            if ($info === false || $info['mime'] !== $mime) {
                return $fallo('La imagen está dañada o no es válida.');
            }
        }

        $directorio = self::ruta($carpeta);
        if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
            return $fallo('No se pudo preparar la carpeta de archivos en el servidor.');
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
        $destino = $directorio . '/' . $nombre;
        if (!move_uploaded_file($tmp, $destino)) {
            return $fallo('No se pudo guardar el archivo en el servidor.');
        }
        @chmod($destino, 0640);

        if ($esImagen) {
            self::reducirImagen($destino, $mime, self::LADO_MAXIMO, 82, null);
            if ($carpeta === 'multimedia') {
                self::reducirImagen($destino, $mime, self::LADO_MINIATURA, 72, $directorio . '/m_' . $nombre);
            }
            clearstatcache(true, $destino);
        }

        return [
            'ok' => true, 'error' => null, 'nombre' => $nombre, 'mime' => $mime,
            'tamano' => (int)filesize($destino), 'original' => mb_substr($original, 0, 255),
        ];
    }

    public static function eliminar(string $carpeta, string $nombre): void
    {
        foreach ([$nombre, 'm_' . $nombre] as $archivo) {
            $ruta = self::ruta($carpeta, $archivo);
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    /** Entrega un archivo con soporte de Range (necesario para reproducir video en iOS/Android). */
    public static function enviar(string $ruta, string $mime, string $nombreDescarga, bool $enLinea, bool $cachePublico): void
    {
        if (!is_file($ruta)) {
            http_response_code(404);
            exit('El archivo no está disponible.');
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $tam = (int)filesize($ruta);
        $ini = 0;
        $fin = max(0, $tam - 1);

        $ascii = str_replace(['"', '\\'], '_', (string)preg_replace('/[^\x20-\x7E]/', '_', $nombreDescarga));
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment')
            . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nombreDescarga));
        header('Cache-Control: ' . ($cachePublico ? 'public' : 'private') . ', max-age=86400');

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'], $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                $ini = max(0, $tam - (int)$m[2]);
            } else {
                $ini = (int)$m[1];
                if ($m[2] !== '') {
                    $fin = min($fin, (int)$m[2]);
                }
            }
            if ($ini > $fin || $ini >= $tam) {
                http_response_code(416);
                header("Content-Range: bytes */$tam");
                exit;
            }
            http_response_code(206);
            header("Content-Range: bytes $ini-$fin/$tam");
        }

        header('Content-Length: ' . ($tam === 0 ? 0 : $fin - $ini + 1));
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD' || $tam === 0) {
            exit;
        }

        $f = fopen($ruta, 'rb');
        fseek($f, $ini);
        $restante = $fin - $ini + 1;
        while ($restante > 0 && !feof($f)) {
            $trozo = fread($f, min(131072, $restante));
            if ($trozo === false) {
                break;
            }
            echo $trozo;
            $restante -= strlen($trozo);
            flush();
        }
        fclose($f);
        exit;
    }

    // ---- Imágenes ------------------------------------------------------------------

    /** Reduce y re-codifica una imagen (si GD está disponible). Devuelve false si no pudo. */
    private static function reducirImagen(string $origen, string $mime, int $maxLado, int $calidad, ?string $destino): bool
    {
        $crear = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime] ?? null;
        if ($crear === null || !function_exists($crear) || !function_exists('imagecreatetruecolor')) {
            return false;
        }
        $info = @getimagesize($origen);
        if ($info === false || ($info[0] * $info[1]) > 40000000) {   // más de 40 MP agotaría la memoria
            return false;
        }
        $img = @$crear($origen);
        if (!$img) {
            return false;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
            $exif = @exif_read_data($origen);
            $angulo = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($angulo !== 0 && ($rotada = imagerotate($img, $angulo, 0))) {
                imagedestroy($img);
                $img = $rotada;
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $escala = min(1, $maxLado / max($w, $h));
        if ($escala < 1) {
            $nw = max(1, (int)round($w * $escala));
            $nh = max(1, (int)round($h * $escala));
            $nuevo = imagecreatetruecolor($nw, $nh);
            if ($mime !== 'image/jpeg') {
                imagealphablending($nuevo, false);
                imagesavealpha($nuevo, true);
                imagefill($nuevo, 0, 0, imagecolorallocatealpha($nuevo, 0, 0, 0, 127));
            }
            imagecopyresampled($nuevo, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $nuevo;
        }

        $destino ??= $origen;
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $destino, $calidad),
            'image/png'  => imagepng($img, $destino, 6),
            default      => function_exists('imagewebp') ? imagewebp($img, $destino, $calidad) : false,
        };
        imagedestroy($img);
        if ($ok && $destino !== $origen) {
            @chmod($destino, 0640);
        }
        return (bool)$ok;
    }

    private static function aBytes(string $valor): int
    {
        $valor = trim($valor);
        if ($valor === '') {
            return 0;
        }
        $n = (int)$valor;
        switch (strtolower(substr($valor, -1))) {
            case 'g': $n *= 1024;
            // no break
            case 'm': $n *= 1024;
            // no break
            case 'k': $n *= 1024;
        }
        return $n;
    }
}
