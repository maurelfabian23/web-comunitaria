<?php
class InfraestructuraModel extends CrudModel
{
    protected string $tabla = 'infraestructura';
    protected string $pk = 'idInfraestructura';
    protected array $columnas = ['nombre', 'tipo', 'ubicacion', 'estado', 'descripcion'];
    protected array $buscables = ['nombre', 'ubicacion', 'descripcion'];
    protected array $filtrables = ['tipo', 'estado'];
    protected string $orden = 'nombre ASC';
}
