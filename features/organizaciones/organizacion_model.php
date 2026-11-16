<?php
class OrganizacionModel extends CrudModel
{
    protected string $tabla = 'organizacion';
    protected string $pk = 'idOrganizacion';
    protected array $columnas = ['nombre', 'tipo', 'responsable', 'contacto', 'descripcion'];
    protected array $buscables = ['nombre', 'responsable', 'descripcion'];
    protected array $filtrables = ['tipo'];
    protected string $orden = 'nombre ASC';
}
