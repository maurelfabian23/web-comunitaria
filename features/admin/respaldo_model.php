<?php
class RespaldoModel extends CrudModel
{
    protected string $tabla = 'respaldo';
    protected string $pk = 'idRespaldo';
    protected array $columnas = ['tipoRespaldo', 'estado', 'archivo', 'tamano', 'mensaje', 'creadoPor'];
    protected string $orden = 'fecha DESC, idRespaldo DESC';

    public function ultimoExitoso(): ?array
    {
        return $this->fila("SELECT * FROM respaldo WHERE estado = 'Exitoso' ORDER BY fecha DESC, idRespaldo DESC LIMIT 1");
    }

    public function ultimo(): ?array
    {
        return $this->fila('SELECT * FROM respaldo ORDER BY fecha DESC, idRespaldo DESC LIMIT 1');
    }
}
