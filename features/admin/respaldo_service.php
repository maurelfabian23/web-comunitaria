<?php
/**
 * Respaldos de la base de datos y de los archivos subidos.
 *
 *  - El volcado SQL se genera en PHP puro (no depende de mysqldump, que los hostings compartidos suelen bloquear).
 *  - Se empaqueta en un .zip junto con storage/uploads (o .sql.gz si no hay ZipArchive).
 *  - Respaldo automático cada N días (por defecto 7):
 *      · recomendado: tarea programada (cron) → php cron/respaldo.php
 *      · alternativa sin cron: "pseudo-cron", se dispara con la primera visita después de vencido el plazo.
 */
final class RespaldoService
{
    private PDO $pdo;
    private RespaldoModel $respaldos;

    public function __construct(?PDO $pdo = null, ?RespaldoModel $respaldos = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->conexion();
        $this->respaldos = $respaldos ?? new RespaldoModel($this->pdo);
    }

    public static function directorio(): string
    {
        return ROOT . '/storage/backups';
    }

    /** Nombre de archivo de respaldo válido (evita descargar cualquier otra cosa). */
    public static function nombreValido(string $nombre): bool
    {
        return (bool)preg_match('/^respaldo_\d{8}_\d{6}_(manual|auto)\.(zip|sql\.gz|sql)$/', $nombre);
    }

    /** @return array{ok: bool, archivo: ?string, tamano: int, mensaje: ?string} */
    public function generar(string $tipo = 'Manual', ?int $idUsuario = null): array
    {
        $dir = self::directorio();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @set_time_limit(300);

        $marca = date('Ymd_His');
        $sql = "$dir/tmp_$marca.sql";
        $tipo = $tipo === 'Automatico' ? 'Automatico' : 'Manual';

        try {
            $this->volcarSql($sql);
            $archivo = $this->empaquetar($sql, $dir, "respaldo_{$marca}_" . ($tipo === 'Manual' ? 'manual' : 'auto'));
            $tamano = (int)filesize("$dir/$archivo");
            $this->respaldos->crear([
                'tipoRespaldo' => $tipo, 'estado' => 'Exitoso', 'archivo' => $archivo,
                'tamano' => $tamano, 'creadoPor' => $idUsuario,
            ]);
            $this->limpiarAntiguos($dir);
            self::guardarEstado(['ok' => time(), 'intento' => time()]);
            $this->anotar($tipo, $archivo);
            return ['ok' => true, 'archivo' => $archivo, 'tamano' => $tamano, 'mensaje' => null];
        } catch (Throwable $e) {
            error_log('Fallo al generar el respaldo: ' . $e->getMessage());
            try {
                $this->respaldos->crear([
                    'tipoRespaldo' => $tipo, 'estado' => 'Fallido', 'archivo' => null, 'tamano' => 0,
                    'mensaje' => mb_substr($e->getMessage(), 0, 255), 'creadoPor' => $idUsuario,
                ]);
            } catch (Throwable $ignorar) {
            }
            $estado = self::leerEstado();
            $estado['intento'] = time();
            self::guardarEstado($estado);
            $this->anotar($tipo, 'FALLIDO');
            return ['ok' => false, 'archivo' => null, 'tamano' => 0, 'mensaje' => 'No se pudo generar el respaldo. Revisa el registro de errores del servidor.'];
        } finally {
            if (is_file($sql)) {
                @unlink($sql);
            }
        }
    }

    /** El respaldo manual lo anota el controlador (con el usuario); el automático, aquí. */
    private function anotar(string $tipo, string $detalle): void
    {
        if ($tipo === 'Automatico') {
            (new BitacoraModel())->registrar(null, 'respaldo', 'respaldo', null, 'Automático: ' . $detalle);
        }
    }

    // ---- Programación --------------------------------------------------------------

    /** ¿Toca un respaldo automático? Devuelve la fecha (timestamp) del último exitoso en $ultimo. */
    public static function estaVencido(?int &$ultimo = null): bool
    {
        $dias = (int)config('respaldos.dias', 7);
        $estado = self::leerEstado();
        $ultimo = (int)($estado['ok'] ?? 0) ?: null;
        return $dias > 0 && $ultimo !== null && (time() - $ultimo) >= $dias * 86400;
    }

    public static function proximoAutomatico(): ?int
    {
        $dias = (int)config('respaldos.dias', 7);
        $estado = self::leerEstado();
        return ($dias > 0 && !empty($estado['ok'])) ? (int)$estado['ok'] + $dias * 86400 : null;
    }

    /** Se registra como shutdown function: ejecuta el respaldo automático si ya venció. */
    public static function revisarProgramado(): void
    {
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || (int)config('respaldos.dias', 7) <= 0) {
                return;
            }
            $dir = self::directorio();
            if (!is_dir($dir) || !is_writable($dir)) {
                return;
            }
            if (!is_file("$dir/.estado.json")) {
                // Instalación nueva: el primer respaldo automático será dentro de N días.
                self::guardarEstado(['ok' => time(), 'intento' => time()]);
                return;
            }

            $bloqueo = fopen("$dir/.estado.lock", 'c');
            if (!$bloqueo || !flock($bloqueo, LOCK_EX | LOCK_NB)) {
                return;   // otra petición ya lo está haciendo
            }
            $estado = self::leerEstado();
            $vencido = (time() - (int)($estado['ok'] ?? 0)) >= (int)config('respaldos.dias', 7) * 86400;
            $reintento = (time() - (int)($estado['intento'] ?? 0)) >= 6 * 3600;   // si falla, reintenta cada 6 h
            if ($vencido && $reintento) {
                ignore_user_abort(true);
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();   // el visitante no espera
                }
                (new self())->generar('Automatico');
            }
            flock($bloqueo, LOCK_UN);
            fclose($bloqueo);
        } catch (Throwable $e) {
            error_log('Respaldo programado: ' . $e->getMessage());
        }
    }

    public static function leerEstado(): array
    {
        $archivo = self::directorio() . '/.estado.json';
        $datos = is_file($archivo) ? json_decode((string)file_get_contents($archivo), true) : null;
        return is_array($datos) ? $datos : [];
    }

    public static function guardarEstado(array $estado): void
    {
        $dir = self::directorio();
        if (is_dir($dir)) {
            @file_put_contents("$dir/.estado.json", json_encode($estado), LOCK_EX);
        }
    }

    // ---- Internos --------------------------------------------------------------------

    private function volcarSql(string $ruta): void
    {
        $f = fopen($ruta, 'wb');
        if (!$f) {
            throw new RuntimeException('No se puede escribir en la carpeta de respaldos.');
        }
        fwrite($f, "-- Respaldo del sistema comunitario · " . date('Y-m-d H:i:s') . "\n");
        fwrite($f, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $tablas = [];
        foreach ($this->pdo->query('SHOW FULL TABLES') as $fila) {
            $valores = array_values($fila);
            if (strtoupper((string)$valores[1]) === 'BASE TABLE') {
                $tablas[] = (string)$valores[0];
            }
        }

        foreach ($tablas as $tabla) {
            $crear = $this->pdo->query("SHOW CREATE TABLE `$tabla`")->fetch(PDO::FETCH_NUM);
            fwrite($f, "DROP TABLE IF EXISTS `$tabla`;\n" . $crear[1] . ";\n\n");

            $columnas = null;
            $lote = [];
            $consulta = $this->pdo->query("SELECT * FROM `$tabla`");
            while ($fila = $consulta->fetch(PDO::FETCH_ASSOC)) {
                $columnas ??= '`' . implode('`, `', array_keys($fila)) . '`';
                $lote[] = '(' . implode(', ', array_map(
                    fn($v) => $v === null ? 'NULL' : $this->pdo->quote((string)$v),
                    $fila
                )) . ')';
                if (count($lote) >= 100) {
                    fwrite($f, "INSERT INTO `$tabla` ($columnas) VALUES\n" . implode(",\n", $lote) . ";\n");
                    $lote = [];
                }
            }
            if ($lote) {
                fwrite($f, "INSERT INTO `$tabla` ($columnas) VALUES\n" . implode(",\n", $lote) . ";\n");
            }
            fwrite($f, "\n");
        }
        fwrite($f, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($f);
    }

    private function empaquetar(string $sql, string $dir, string $base): string
    {
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            $ruta = "$dir/$base.zip";
            if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo zip.');
            }
            $zip->addFile($sql, 'base_de_datos.sql');
            $subidas = ROOT . '/storage/uploads';
            if (is_dir($subidas)) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($subidas, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $archivo) {
                    if ($archivo->isFile() && $archivo->getFilename() !== '.gitkeep') {
                        $zip->addFile($archivo->getPathname(), 'archivos/' . substr($archivo->getPathname(), strlen($subidas) + 1));
                    }
                }
            }
            $zip->addFromString('LEEME.txt',
                "Respaldo del sistema comunitario (" . date('d/m/Y H:i') . ")\n\n"
                . "base_de_datos.sql : importar desde phpMyAdmin en una base de datos vacía.\n"
                . "archivos/         : copiar su contenido a storage/uploads/ del sitio.\n");
            if (!$zip->close() || !is_file($ruta)) {
                throw new RuntimeException('No se pudo terminar el archivo zip.');
            }
            return "$base.zip";
        }

        if (function_exists('gzopen')) {
            $ruta = "$dir/$base.sql.gz";
            $entrada = fopen($sql, 'rb');
            $salida = gzopen($ruta, 'wb9');
            while ($entrada && !feof($entrada)) {
                gzwrite($salida, (string)fread($entrada, 262144));
            }
            fclose($entrada);
            gzclose($salida);
            return "$base.sql.gz";
        }

        rename($sql, "$dir/$base.sql");
        return "$base.sql";
    }

    private function limpiarAntiguos(string $dir): void
    {
        $conservar = max(1, (int)config('respaldos.conservar', 8));
        $archivos = glob("$dir/respaldo_*") ?: [];
        rsort($archivos);   // el nombre lleva la fecha: los más nuevos primero
        foreach (array_slice($archivos, $conservar) as $viejo) {
            @unlink($viejo);
        }
    }
}
