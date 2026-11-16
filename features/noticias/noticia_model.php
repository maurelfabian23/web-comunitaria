<?php
class NoticiaModel extends CrudModel
{
    protected string $tabla = 'noticia';
    protected string $pk = 'idNoticia';
    protected array $columnas = ['titulo', 'contenido', 'tipo', 'creadoPor'];
    protected array $buscables = ['titulo', 'contenido'];
    protected array $filtrables = ['tipo'];
    protected string $orden = 'fechaPublicacion DESC, idNoticia DESC';
}
