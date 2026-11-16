<?php
/** Administrador: todo lo del vocero, más usuarios, respaldos y bitácora. */
class Administrador extends VoceroComunal
{
    public function rol(): string
    {
        return 'Administrador';
    }

    public function etiquetaRol(): string
    {
        return 'Administrador';
    }

    public function permisos(): array
    {
        return array_merge(parent::permisos(), [
            'usuarios.gestionar',
            'respaldos.gestionar',
            'bitacora.ver',
        ]);
    }
}
