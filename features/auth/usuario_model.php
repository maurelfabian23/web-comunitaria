<?php
/** Acceso a datos de la tabla usuarios. */
class UsuarioModel extends CrudModel
{
    protected string $tabla = 'usuarios';
    protected string $pk = 'idUsuario';
    protected array $columnas = [
        'nombre', 'cedula', 'correo', 'contrasena', 'preguntaSeguridad', 'respuestaSeguridad',
        'rol', 'activo', 'intentosFallidos', 'bloqueadoHasta',
    ];
    protected array $buscables = ['nombre', 'cedula', 'correo'];
    protected array $filtrables = ['rol', 'activo'];
    protected string $orden = 'fechaRegistro DESC, idUsuario DESC';

    /** Busca por cédula (normalizada) o por correo. Incluye los segundos de bloqueo restantes. */
    public function porIdentificador(string $identificador): ?array
    {
        $identificador = trim($identificador);
        if (str_contains($identificador, '@')) {
            $col = 'correo';
            $valor = mb_strtolower($identificador);
        } else {
            $col = 'cedula';
            $valor = AuthService::normalizarCedula($identificador) ?? '';
        }
        if ($valor === '') {
            return null;
        }
        return $this->fila(
            "SELECT *, COALESCE(GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), bloqueadoHasta)), 0) AS segundosBloqueo
             FROM usuarios WHERE `$col` = :v",
            ['v' => $valor]
        );
    }

    public function existe(string $columna, string $valor): bool
    {
        if (!in_array($columna, ['cedula', 'correo'], true)) {
            throw new InvalidArgumentException('Columna no permitida.');
        }
        return (bool)$this->valor("SELECT 1 FROM usuarios WHERE `$columna` = :v LIMIT 1", ['v' => $valor]);
    }

    public function segundosBloqueo(int $id): int
    {
        return (int)$this->valor(
            'SELECT COALESCE(GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), bloqueadoHasta)), 0) FROM usuarios WHERE idUsuario = :id',
            ['id' => $id]
        );
    }

    /** Suma un fallo y, al llegar al máximo, bloquea la cuenta por unos minutos. */
    public function registrarFallo(int $id, int $maxIntentos, int $minutosBloqueo): void
    {
        $min = max(1, $minutosBloqueo);
        $this->ejecutar(
            "UPDATE usuarios SET
                bloqueadoHasta   = IF(intentosFallidos + 1 >= :max1, DATE_ADD(NOW(), INTERVAL $min MINUTE), bloqueadoHasta),
                intentosFallidos = IF(intentosFallidos + 1 >= :max2, 0, intentosFallidos + 1)
             WHERE idUsuario = :id",
            ['max1' => $maxIntentos, 'max2' => $maxIntentos, 'id' => $id]
        );
    }

    public function reiniciarFallos(int $id): void
    {
        $this->ejecutar('UPDATE usuarios SET intentosFallidos = 0, bloqueadoHasta = NULL WHERE idUsuario = :id', ['id' => $id]);
    }

    public function contarPorRol(): array
    {
        $filas = $this->filas('SELECT rol, COUNT(*) AS n FROM usuarios GROUP BY rol');
        return array_column($filas, 'n', 'rol');
    }
}
