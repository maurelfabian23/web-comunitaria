<?php
/**
 * Modelo CRUD genérico. Cada modelo concreto solo declara tabla, clave primaria
 * y listas blancas de columnas (Abierto/Cerrado: se extiende sin tocar este código).
 *
 * Todas las columnas que llegan desde fuera pasan por las listas blancas
 * $columnas / $buscables / $filtrables; los valores siempre van como parámetros.
 */
abstract class CrudModel extends Model
{
    protected string $tabla;
    protected string $pk;
    /** Columnas que se pueden escribir en crear()/actualizar(). */
    protected array $columnas = [];
    /** Columnas donde busca el texto libre (LIKE). */
    protected array $buscables = [];
    /** Columnas por las que se puede filtrar con igualdad. */
    protected array $filtrables = [];
    protected string $orden = '1';

    public function clavePrimaria(): string
    {
        return $this->pk;
    }

    public function buscar(int $id): ?array
    {
        return $this->fila("SELECT * FROM `{$this->tabla}` WHERE `{$this->pk}` = :id", ['id' => $id]);
    }

    public function listar(string $q = '', array $filtros = [], int $limite = 20, int $desplazamiento = 0): array
    {
        $params = [];
        $where = $this->condiciones($q, $filtros, $params);
        $sql = "SELECT * FROM `{$this->tabla}`" . $where
            . " ORDER BY {$this->orden} LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $desplazamiento);
        return $this->filas($sql, $params);
    }

    public function contar(string $q = '', array $filtros = []): int
    {
        $params = [];
        $where = $this->condiciones($q, $filtros, $params);
        return (int)$this->valor("SELECT COUNT(*) FROM `{$this->tabla}`" . $where, $params);
    }

    public function crear(array $datos): int
    {
        $datos = $this->soloColumnas($datos);
        if ($datos === []) {
            throw new InvalidArgumentException('No hay datos para guardar.');
        }
        $cols = array_keys($datos);
        $sql = "INSERT INTO `{$this->tabla}` (`" . implode('`, `', $cols) . '`) VALUES (:' . implode(', :', $cols) . ')';
        $this->ejecutar($sql, $datos);
        return $this->ultimoId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $datos = $this->soloColumnas($datos);
        if ($datos === []) {
            return;
        }
        $set = [];
        foreach (array_keys($datos) as $col) {
            $set[] = "`$col` = :$col";
        }
        $datos['__id'] = $id;
        $this->ejecutar("UPDATE `{$this->tabla}` SET " . implode(', ', $set) . " WHERE `{$this->pk}` = :__id", $datos);
    }

    public function eliminar(int $id): bool
    {
        return $this->ejecutar("DELETE FROM `{$this->tabla}` WHERE `{$this->pk}` = :id", ['id' => $id]) > 0;
    }

    private function soloColumnas(array $datos): array
    {
        return array_intersect_key($datos, array_flip($this->columnas));
    }

    private function condiciones(string $q, array $filtros, array &$params): string
    {
        $cond = [];

        $q = trim($q);
        if ($q !== '' && $this->buscables !== []) {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $or = [];
            foreach ($this->buscables as $i => $col) {
                $or[] = "`$col` LIKE :q$i";
                $params["q$i"] = $like;
            }
            $cond[] = '(' . implode(' OR ', $or) . ')';
        }

        $i = 0;
        foreach ($filtros as $col => $valor) {
            if (in_array($col, $this->filtrables, true) && $valor !== '' && $valor !== null) {
                $cond[] = "`$col` = :f$i";
                $params["f$i"] = $valor;
                $i++;
            }
        }

        return $cond ? ' WHERE ' . implode(' AND ', $cond) : '';
    }
}
