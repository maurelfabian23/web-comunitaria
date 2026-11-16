<?php
/** Noticias y comunicados de la comunidad (parte de M01 e inicio). */
class NoticiasController extends CrudController
{
    protected function definicion(): array
    {
        return [
            'modelo'   => new NoticiaModel(),
            'singular' => 'noticia o comunicado',
            'plural'   => 'Noticias y comunicados',
            'femenino' => true,
            'permiso'  => 'contenido.gestionar',
            'autor'    => true,
            'campos'   => [
                'titulo'    => ['etiqueta' => 'Título', 'tipo' => 'text', 'requerido' => true, 'max' => 150],
                'tipo'      => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'requerido' => true,
                                'opciones' => ['Noticia' => 'Noticia', 'Comunicado' => 'Comunicado']],
                'contenido' => ['etiqueta' => 'Contenido', 'tipo' => 'textarea', 'requerido' => true, 'filas' => 10,
                                'ayuda' => 'Deja una línea en blanco para separar párrafos.'],
            ],
            'tarjeta'  => ['titulo' => 'titulo', 'insignias' => ['tipo'], 'extracto' => 'contenido'],
            'filtros'  => ['tipo'],
            'acento'   => ['campo' => 'tipo', 'mapa' => ['Noticia' => 'info', 'Comunicado' => 'alerta']],
            'fecha'    => 'fechaPublicacion',
        ];
    }
}
