<?php
/**
 * Perfil de usuario base. Los perfiles concretos (Consultor, VoceroComunal,
 * Administrador) extienden esta clase manteniendo el contrato de permisos
 * (Principio de Sustitución de Liskov): cualquier perfil puede usarse donde se
 * espera un Usuario, y cada perfil superior solo AMPLÍA los permisos del inferior.
 */
abstract class Usuario
{
    public function __construct(protected array $datos = [])
    {
    }

    abstract public function rol(): string;

    abstract public function etiquetaRol(): string;

    /** @return string[] */
    public function permisos(): array
    {
        return [];
    }

    public function puede(string $permiso): bool
    {
        return in_array($permiso, $this->permisos(), true);
    }

    public function esVisitante(): bool
    {
        return false;
    }

    public function id(): int
    {
        return (int)($this->datos['idUsuario'] ?? 0);
    }

    public function nombre(): string
    {
        return (string)($this->datos['nombre'] ?? '');
    }

    public function correo(): string
    {
        return (string)($this->datos['correo'] ?? '');
    }

    /** Crea el perfil adecuado a partir de una fila de la tabla usuarios. */
    public static function desdeFila(array $fila): Usuario
    {
        $mapa = [
            'Administrador' => Administrador::class,
            'VoceroComunal' => VoceroComunal::class,
            'Consultor'     => Consultor::class,
        ];
        $clase = $mapa[$fila['rol'] ?? ''] ?? Consultor::class;
        return new $clase($fila);
    }
}
