<?php
class EmprendimientoModel extends CrudModel
{
    protected string $tabla = 'emprendimiento';
    protected string $pk = 'idEmprendimiento';
    protected array $columnas = ['nombreNegocio', 'propietario', 'rubro', 'contacto', 'ubicacion', 'descripcion'];
    protected array $buscables = ['nombreNegocio', 'propietario', 'rubro', 'descripcion'];
    protected string $orden = 'nombreNegocio ASC';
}
