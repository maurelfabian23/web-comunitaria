<?php
/** M01 — Reseña histórica: secciones ordenables que se leen como un solo relato. */
class HistoriaController extends CrudController
{
    protected int $porPagina = 100;

    protected function definicion(): array
    {
        return [
            'modelo'    => new HistoriaModel(),
            'singular'  => 'sección de la reseña',
            'plural'    => 'Reseña histórica',
            'femenino'  => true,
            'permiso'   => 'contenido.gestionar',
            'autor'     => true,
            'campos'    => [
                'titulo'    => ['etiqueta' => 'Título', 'tipo' => 'text', 'requerido' => true, 'max' => 150],
                'contenido' => ['etiqueta' => 'Contenido', 'tipo' => 'textarea', 'requerido' => true, 'filas' => 10,
                                'ayuda' => 'Deja una línea en blanco para separar párrafos.'],
                'orden'     => ['etiqueta' => 'Orden de aparición', 'tipo' => 'number', 'requerido' => true,
                                'defecto' => 0, 'min' => 0, 'max' => 999,
                                'ayuda' => 'Las secciones se muestran de menor a mayor.'],
            ],
            'tarjeta'   => ['titulo' => 'titulo', 'extracto' => 'contenido'],
        ];
    }
}
