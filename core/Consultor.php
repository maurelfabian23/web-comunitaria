<?php
/** Habitante registrado: lectura de contenidos, incluidos los documentos "solo registrados". */
class Consultor extends Usuario
{
    public function rol(): string
    {
        return 'Consultor';
    }

    public function etiquetaRol(): string
    {
        return 'Consultor (habitante)';
    }

    public function permisos(): array
    {
        return ['consultar.registrados'];
    }
}
