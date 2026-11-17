<?php
/** M03 — Inventario de infraestructura comunitaria. */
class InfraestructuraController extends CrudController
{
    protected function definicion(): array
    {
        return [
            'modelo'   => new InfraestructuraModel(),
            'singular' => 'infraestructura',
            'plural'   => 'Infraestructura',
            'femenino' => true,
            'permiso'  => 'contenido.gestionar',
            'campos'   => [
                'nombre'      => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'formato' => 'titulo', 'requerido' => true, 'max' => 150],
                'ubicacion'   => ['etiqueta' => 'Ubicación', 'tipo' => 'text', 'formato' => 'titulo', 'requerido' => true, 'max' => 255],
                'tipo'        => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'requerido' => true, 'opciones' => [
                    'Edificio' => 'Edificio', 'Tetra' => 'Tetra', 'Escuela' => 'Escuela', 'PostaSalud' => 'Posta de salud',
                    'AreaVerde' => 'Área verde', 'Servicio' => 'Servicio', 'Otro' => 'Otro',
                ]],
                'estado'      => ['etiqueta' => 'Estado', 'tipo' => 'select', 'requerido' => true, 'defecto' => 'Bueno', 'opciones' => [
                    'Excelente' => 'Excelente', 'Bueno' => 'Bueno', 'Deteriorado' => 'Deteriorado', 'En Mantenimiento' => 'En mantenimiento',
                ]],
                'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'textarea', 'max' => 2000, 'filas' => 5],
            ],
            'tarjeta'  => ['titulo' => 'nombre', 'insignias' => ['tipo', 'estado'], 'lineas' => ['ubicacion']],
            'filtros'  => ['tipo', 'estado'],
            'acento'   => ['campo' => 'estado', 'mapa' => ['Excelente' => 'ok', 'Bueno' => 'ok', 'En Mantenimiento' => 'info', 'Deteriorado' => 'alerta']],
            'fecha'    => 'fechaActualizacion',
        ];
    }
}
