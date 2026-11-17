<?php
/** M04 (parte 1) — Directorio de organizaciones: consejo comunal, comités vecinales, etc. */
class OrganizacionesController extends CrudController
{
    protected function definicion(): array
    {
        return [
            'modelo'   => new OrganizacionModel(),
            'singular' => 'organización',
            'plural'   => 'Organizaciones comunitarias',
            'femenino' => true,
            'permiso'  => 'contenido.gestionar',
            'campos'   => [
                'nombre'      => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'formato' => 'titulo', 'requerido' => true, 'max' => 150],
                'tipo'        => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'requerido' => true, 'opciones' => [
                    'ConsejoComunal' => 'Consejo comunal', 'ComiteVecinal' => 'Comité vecinal', 'Educativa' => 'Educativa',
                    'Salud' => 'Salud', 'Cultural' => 'Cultural', 'Deportiva' => 'Deportiva', 'Otra' => 'Otra',
                ]],
                'responsable' => ['etiqueta' => 'Responsable o vocero', 'tipo' => 'text', 'formato' => 'nombre', 'palabras' => 2, 'max' => 100],
                'contacto'    => ['etiqueta' => 'Teléfono de contacto', 'tipo' => 'tel', 'max' => 20,
                                  'ayuda' => 'Se muestra públicamente. Escribe solo un número institucional o de la persona responsable.'],
                'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'textarea', 'max' => 2000, 'filas' => 5],
            ],
            'tarjeta'  => ['titulo' => 'nombre', 'insignias' => ['tipo'], 'lineas' => ['responsable', 'contacto'], 'extracto' => 'descripcion'],
            'filtros'  => ['tipo'],
        ];
    }
}
