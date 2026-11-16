<?php
class HistoriaModel extends CrudModel
{
    protected string $tabla = 'resena_historica';
    protected string $pk = 'idResena';
    protected array $columnas = ['titulo', 'contenido', 'orden', 'creadoPor'];
    protected array $buscables = ['titulo', 'contenido'];
    protected string $orden = '`orden` ASC, idResena ASC';
}
