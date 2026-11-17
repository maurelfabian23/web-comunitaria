<?php
/** Registro de actividad: quién hizo qué y cuándo. Registrar nunca debe romper la petición. */
class BitacoraModel extends Model
{
    public function registrar(?int $idUsuario, string $accion, ?string $entidad = null, ?int $idEntidad = null, ?string $detalle = null): void
    {
        try {
            $this->ejecutar(
                'INSERT INTO bitacora (idUsuario, accion, entidad, idEntidad, detalle, ip)
                 VALUES (:u, :a, :e, :i, :d, :ip)',
                [
                    'u'  => $idUsuario,
                    'a'  => mb_substr($accion, 0, 40),
                    'e'  => $entidad !== null ? mb_substr($entidad, 0, 50) : null,
                    'i'  => $idEntidad,
                    'd'  => $detalle !== null ? mb_substr($detalle, 0, 255) : null,
                    'ip' => ip_cliente(),
                ]
            );
        } catch (Throwable $e) {
            error_log('No se pudo registrar en la bitácora: ' . $e->getMessage());
        }
    }

    /** @param string[] $excluir acciones que no se listan (p. ej. ['login'] en el panel). */
    public function listar(string $q, int $limite, int $desplazamiento, array $excluir = []): array
    {
        $params = [];
        $where = $this->condicion($q, $params, $excluir);
        return $this->filas(
            'SELECT b.*, u.nombre AS usuario FROM bitacora b LEFT JOIN usuarios u ON u.idUsuario = b.idUsuario'
            . $where . ' ORDER BY b.idBitacora DESC LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $desplazamiento),
            $params
        );
    }

    public function contar(string $q): int
    {
        $params = [];
        $where = $this->condicion($q, $params);
        return (int)$this->valor(
            'SELECT COUNT(*) FROM bitacora b LEFT JOIN usuarios u ON u.idUsuario = b.idUsuario' . $where,
            $params
        );
    }

    private function condicion(string $q, array &$params, array $excluir = []): string
    {
        $cond = [];
        foreach (array_values($excluir) as $i => $accion) {
            $cond[] = 'b.accion <> :x' . $i;
            $params['x' . $i] = (string)$accion;
        }
        $q = trim($q);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $params += ['q0' => $like, 'q1' => $like, 'q2' => $like, 'q3' => $like];
            $cond[] = '(b.accion LIKE :q0 OR b.entidad LIKE :q1 OR b.detalle LIKE :q2 OR u.nombre LIKE :q3)';
        }
        return $cond ? ' WHERE ' . implode(' AND ', $cond) : '';
    }
}
