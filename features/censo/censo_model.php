<?php
/** Familias del censo + estadísticas agregadas (las únicas que ve el público). */
class CensoModel extends CrudModel
{
    protected string $tabla = 'censo';
    protected string $pk = 'idCenso';
    protected array $columnas = [
        'nombreFamilia', 'tipoVivienda', 'edificio', 'apartamento', 'cantidadMiembros',
        'telefonoContacto', 'direccion', 'situacionDocumental', 'observaciones', 'creadoPor',
    ];
    protected array $buscables = ['nombreFamilia', 'edificio', 'apartamento', 'telefonoContacto', 'direccion'];
    protected array $filtrables = ['tipoVivienda', 'situacionDocumental'];
    protected string $orden = "tipoVivienda ASC, LPAD(edificio, 10, '0') ASC, LPAD(apartamento, 10, '0') ASC";

    /** Totales de familias y habitantes declarados. */
    public function totales(): array
    {
        return $this->fila(
            'SELECT COUNT(*) AS familias, COALESCE(SUM(cantidadMiembros), 0) AS habitantes FROM censo'
        ) ?? ['familias' => 0, 'habitantes' => 0];
    }

    /** @return array<int, array{tipoVivienda:string, familias:int|string, habitantes:int|string}> */
    public function porTipoVivienda(): array
    {
        return $this->filas(
            'SELECT tipoVivienda, COUNT(*) AS familias, SUM(cantidadMiembros) AS habitantes
             FROM censo GROUP BY tipoVivienda ORDER BY tipoVivienda'
        );
    }

    /** @return array<int, array{situacionDocumental:string, familias:int|string}> */
    public function porSituacionDocumental(): array
    {
        return $this->filas(
            'SELECT situacionDocumental, COUNT(*) AS familias FROM censo GROUP BY situacionDocumental'
        );
    }
}
