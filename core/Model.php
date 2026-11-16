<?php
/**
 * Modelo base. Recibe la conexión por constructor (Inversión de Dependencias);
 * si no se le pasa ninguna usa la conexión Singleton de config/database.php.
 */
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->conexion();
    }

    /** @return array<int, array<string, mixed>> */
    protected function filas(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    protected function fila(string $sql, array $params = []): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $fila = $st->fetch();
        return $fila === false ? null : $fila;
    }

    protected function valor(string $sql, array $params = [])
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    protected function ejecutar(string $sql, array $params = []): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public function ultimoId(): int
    {
        return (int)$this->db->lastInsertId();
    }
}
