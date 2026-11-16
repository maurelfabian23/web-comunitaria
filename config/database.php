<?php
/**
 * Conexión PDO a MySQL (patrón Singleton).
 * Los modelos reciben la conexión por constructor (ver core/Model.php),
 * de modo que pueden probarse con otra conexión (Inversión de Dependencias).
 */
final class Database
{
    private static ?Database $instancia = null;
    private PDO $pdo;

    private function __construct()
    {
        $c = config('db');
        $dsn = 'mysql:host=' . $c['host']
            . (!empty($c['puerto']) ? ';port=' . (int)$c['puerto'] : '')
            . ';dbname=' . $c['nombre']
            . ';charset=' . $c['charset'];

        try {
            $this->pdo = new PDO($dsn, $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            if (!empty($c['zona'])) {
                $this->pdo->exec('SET time_zone = ' . $this->pdo->quote($c['zona']));
            }
        } catch (PDOException $e) {
            // No propagamos el mensaje original: podría incluir usuario/host.
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            throw new RuntimeException('No se pudo conectar a la base de datos.');
        }
    }

    public static function getInstance(): Database
    {
        return self::$instancia ??= new self();
    }

    public function conexion(): PDO
    {
        return $this->pdo;
    }
}
