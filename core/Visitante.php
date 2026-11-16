<?php
/** Usuario anónimo (sin sesión). Objeto nulo: nunca tiene permisos. */
final class Visitante extends Usuario
{
    public function rol(): string
    {
        return 'Visitante';
    }

    public function etiquetaRol(): string
    {
        return 'Visitante';
    }

    public function esVisitante(): bool
    {
        return true;
    }
}
