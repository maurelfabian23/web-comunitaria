<?php
/** M04 (parte 2) — Vitrina digital de comercios y emprendimientos locales. */
class EmprendimientosController extends CrudController
{
    protected function definicion(): array
    {
        return [
            'modelo'   => new EmprendimientoModel(),
            'singular' => 'emprendimiento',
            'plural'   => 'Emprendimientos y comercios',
            'femenino' => false,
            'permiso'  => 'contenido.gestionar',
            'campos'   => [
                'nombreNegocio' => ['etiqueta' => 'Nombre del negocio', 'tipo' => 'text', 'formato' => 'titulo', 'requerido' => true, 'max' => 150],
                'propietario'   => ['etiqueta' => 'Propietario(a)', 'tipo' => 'text', 'formato' => 'nombre', 'palabras' => 2, 'requerido' => true, 'max' => 100],
                'rubro'         => ['etiqueta' => 'Rubro', 'tipo' => 'text', 'formato' => 'titulo', 'requerido' => true, 'max' => 100,
                                    'ayuda' => 'Ejemplo: panadería, bodega, peluquería, reparación de celulares.'],
                'contacto'      => ['etiqueta' => 'Teléfono de contacto', 'tipo' => 'tel', 'requerido' => true, 'max' => 20,
                                    'ayuda' => 'Se muestra públicamente. Pide autorización al propietario antes de publicarlo.'],
                'ubicacion'     => ['etiqueta' => 'Ubicación', 'tipo' => 'text', 'max' => 255],
                'descripcion'   => ['etiqueta' => 'Descripción', 'tipo' => 'textarea', 'max' => 2000, 'filas' => 5],
            ],
            'tarjeta'  => ['titulo' => 'nombreNegocio', 'lineas' => ['rubro', 'propietario', 'contacto'], 'extracto' => 'descripcion'],
        ];
    }
}
