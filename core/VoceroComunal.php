<?php
/** Vocero comunal: además de consultar, carga y mantiene la información comunitaria. */
class VoceroComunal extends Consultor
{
    public function rol(): string
    {
        return 'VoceroComunal';
    }

    public function etiquetaRol(): string
    {
        return 'Vocero comunal';
    }

    public function permisos(): array
    {
        return array_merge(parent::permisos(), [
            'contenido.gestionar',     // historia, noticias, infraestructura, organizaciones, emprendimientos
            'censo.gestionar',
            'repositorio.gestionar',
        ]);
    }
}
