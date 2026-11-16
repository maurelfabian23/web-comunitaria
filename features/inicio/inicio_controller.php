<?php
/** Página de inicio: resumen de la comunidad, accesos rápidos y últimas noticias. */
class InicioController extends Controller
{
    public function indexAction(): void
    {
        $publicos = (array)config('publico', []);
        $puedeVer = fn(string $modulo): bool => in_array($modulo, $publicos, true) || !$this->usuario->esVisitante();

        $this->render('index', [
            'totales'  => (new CensoModel())->totales(),
            'noticias' => $puedeVer('noticias') ? (new NoticiaModel())->listar('', [], 3, 0) : [],
            'accesos'  => $this->accesos($puedeVer),
        ], null);
    }

    /** @return array<int, array{0:string,1:string,2:string}>  [ruta, título, descripción] */
    private function accesos(callable $puedeVer): array
    {
        $todos = [
            ['historia', 'historia/index', 'Nuestra historia', 'Cómo nació la urbanización.'],
            [null, 'censo/estadisticas', 'Estadísticas', 'Familias, habitantes y edades.'],
            ['infraestructura', 'infraestructura/index', 'Infraestructura', 'Edificios, escuela, posta de salud y servicios.'],
            ['organizaciones', 'organizaciones/index', 'Organizaciones', 'Consejo comunal y comités.'],
            ['emprendimientos', 'emprendimientos/index', 'Emprendimientos', 'Comercios y servicios de los vecinos.'],
            ['noticias', 'noticias/index', 'Noticias y comunicados', 'Lo último de la comunidad.'],
            ['repositorio', 'repositorio/index', 'Documentos', 'Actas, comunicados e informes.'],
            ['repositorio', 'repositorio/galeria', 'Galería', 'Fotos y videos.'],
        ];
        $salida = [];
        foreach ($todos as [$modulo, $ruta, $titulo, $texto]) {
            if ($modulo === null || $puedeVer($modulo)) {
                $salida[] = [$ruta, $titulo, $texto];
            }
        }
        return $salida;
    }
}
