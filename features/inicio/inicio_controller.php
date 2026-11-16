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

    /** @return array<int, array{0:string,1:string,2:string}>  [ruta, título, descripción, icono] */
    private function accesos(callable $puedeVer): array
    {
        $todos = [
            ['historia', 'historia/index', 'Nuestra historia', 'Cómo nació la urbanización.', 'historia'],
            [null, 'censo/estadisticas', 'Estadísticas', 'Familias, habitantes y edades.', 'grafico'],
            ['infraestructura', 'infraestructura/index', 'Infraestructura', 'Edificios, escuela, posta de salud y servicios.', 'edificio'],
            ['organizaciones', 'organizaciones/index', 'Organizaciones', 'Consejo comunal y comités.', 'personas'],
            ['emprendimientos', 'emprendimientos/index', 'Emprendimientos', 'Comercios y servicios de los vecinos.', 'tienda'],
            ['noticias', 'noticias/index', 'Noticias y comunicados', 'Lo último de la comunidad.', 'megafono'],
            ['repositorio', 'repositorio/index', 'Documentos', 'Actas, comunicados e informes.', 'documento'],
            ['repositorio', 'repositorio/galeria', 'Galería', 'Fotos y videos.', 'foto'],
        ];
        $salida = [];
        foreach ($todos as [$modulo, $ruta, $titulo, $texto, $icono]) {
            if ($modulo === null || $puedeVer($modulo)) {
                $salida[] = [$ruta, $titulo, $texto, $icono];
            }
        }
        return $salida;
    }
}
