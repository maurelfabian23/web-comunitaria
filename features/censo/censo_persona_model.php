<?php
/** Personas que integran cada familia del censo. */
class CensoPersonaModel extends CrudModel
{
    protected string $tabla = 'censo_persona';
    protected string $pk = 'idPersona';
    protected array $columnas = ['idCenso', 'nombre', 'cedula', 'fechaNacimiento', 'sexo', 'parentesco', 'condicionEspecial'];
    protected string $orden = 'fechaNacimiento ASC';

    /** Personas de una familia, con su edad calculada. */
    public function porCenso(int $idCenso): array
    {
        return $this->filas(
            'SELECT *, TIMESTAMPDIFF(YEAR, fechaNacimiento, CURDATE()) AS edad
             FROM censo_persona WHERE idCenso = :id ORDER BY fechaNacimiento ASC, idPersona ASC',
            ['id' => $idCenso]
        );
    }

    public function total(): int
    {
        return (int)$this->valor('SELECT COUNT(*) FROM censo_persona');
    }

    /** @return array<string, int>  ninos, jovenes, adultos, mayores */
    public function gruposEtarios(): array
    {
        $filas = $this->filas(
            "SELECT CASE
                        WHEN TIMESTAMPDIFF(YEAR, fechaNacimiento, CURDATE()) < 15 THEN 'ninos'
                        WHEN TIMESTAMPDIFF(YEAR, fechaNacimiento, CURDATE()) < 26 THEN 'jovenes'
                        WHEN TIMESTAMPDIFF(YEAR, fechaNacimiento, CURDATE()) < 60 THEN 'adultos'
                        ELSE 'mayores'
                    END AS grupo, COUNT(*) AS n
             FROM censo_persona GROUP BY grupo"
        );
        $salida = ['ninos' => 0, 'jovenes' => 0, 'adultos' => 0, 'mayores' => 0];
        foreach ($filas as $f) {
            $salida[$f['grupo']] = (int)$f['n'];
        }
        return $salida;
    }

    /** @return array<string, int> */
    public function porSexo(): array
    {
        $filas = $this->filas('SELECT sexo, COUNT(*) AS n FROM censo_persona GROUP BY sexo');
        return array_map('intval', array_column($filas, 'n', 'sexo'));
    }

    /** Todas las personas con los datos de su familia (para exportar). */
    public function todasConFamilia(): array
    {
        return $this->filas(
            'SELECT c.nombreFamilia, c.tipoVivienda, c.edificio, c.apartamento,
                    p.nombre, p.cedula, p.fechaNacimiento, TIMESTAMPDIFF(YEAR, p.fechaNacimiento, CURDATE()) AS edad,
                    p.sexo, p.parentesco, p.condicionEspecial
             FROM censo_persona p JOIN censo c ON c.idCenso = p.idCenso
             ORDER BY c.tipoVivienda, LPAD(c.edificio, 10, \'0\'), LPAD(c.apartamento, 10, \'0\'), p.fechaNacimiento'
        );
    }
}
