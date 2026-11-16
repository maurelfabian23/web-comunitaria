<?php
class DocumentoModel extends CrudModel
{
    protected string $tabla = 'documento_administrativo';
    protected string $pk = 'idDocumento';
    protected array $columnas = [
        'titulo', 'tipoDocumento', 'descripcion', 'archivoRuta', 'nombreOriginal', 'mime', 'tamano', 'publico', 'creadoPor',
    ];
    protected array $buscables = ['titulo', 'descripcion', 'nombreOriginal'];
    protected array $filtrables = ['tipoDocumento', 'publico'];
    protected string $orden = 'fechaCarga DESC, idDocumento DESC';
}
