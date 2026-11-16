<?php
class MultimediaModel extends CrudModel
{
    protected string $tabla = 'multimedia';
    protected string $pk = 'idMultimedia';
    protected array $columnas = ['titulo', 'descripcion', 'tipoArchivo', 'urlArchivo', 'mime', 'tamano', 'creadoPor'];
    protected array $buscables = ['titulo', 'descripcion'];
    protected array $filtrables = ['tipoArchivo'];
    protected string $orden = 'fechaCarga DESC, idMultimedia DESC';
}
