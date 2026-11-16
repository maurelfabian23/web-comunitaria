<?php
/**
 * M06 (parte) — Buscador general. Solo busca en módulos que el usuario puede ver;
 * el censo nominal NUNCA se incluye (datos personales).
 */
class BusquedaController extends Controller
{
    private const POR_GRUPO = 6;

    public function indexAction(): void
    {
        $q = Validador::limpiar($_GET['q'] ?? '');
        $grupos = [];

        if (mb_strlen($q) >= 2) {
            $publicos = (array)config('publico', []);
            $visible = fn(string $m): bool => in_array($m, $publicos, true) || !$this->usuario->esVisitante();

            if ($visible('historia')) {
                $grupos[] = $this->grupo('Reseña histórica', (new HistoriaModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['titulo'], url('historia/index'), $f['contenido']]);
            }
            if ($visible('noticias')) {
                $grupos[] = $this->grupo('Noticias y comunicados', (new NoticiaModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['titulo'], url('noticias/ver', ['id' => $f['idNoticia']]), $f['contenido']]);
            }
            if ($visible('infraestructura')) {
                $grupos[] = $this->grupo('Infraestructura', (new InfraestructuraModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['nombre'], url('infraestructura/ver', ['id' => $f['idInfraestructura']]), $f['ubicacion']]);
            }
            if ($visible('organizaciones')) {
                $grupos[] = $this->grupo('Organizaciones', (new OrganizacionModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['nombre'], url('organizaciones/ver', ['id' => $f['idOrganizacion']]), (string)$f['descripcion']]);
            }
            if ($visible('emprendimientos')) {
                $grupos[] = $this->grupo('Emprendimientos y comercios', (new EmprendimientoModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['nombreNegocio'], url('emprendimientos/ver', ['id' => $f['idEmprendimiento']]), $f['rubro'] . ' · ' . $f['propietario']]);
            }
            if ($visible('repositorio')) {
                $filtros = $this->usuario->puede('consultar.registrados') ? [] : ['publico' => 1];
                $grupos[] = $this->grupo('Documentos', (new DocumentoModel())->listar($q, $filtros, self::POR_GRUPO, 0),
                    fn($f) => [$f['titulo'], url('repositorio/documentoArchivo', ['id' => $f['idDocumento']]), (string)$f['descripcion']]);
                $grupos[] = $this->grupo('Galería', (new MultimediaModel())->listar($q, [], self::POR_GRUPO, 0),
                    fn($f) => [$f['titulo'], url('repositorio/galeria', ['q' => $q]), (string)$f['descripcion']]);
            }
            $grupos = array_values(array_filter($grupos, fn($g) => $g['items'] !== []));
        }

        $this->render('index', [
            'q'      => $q,
            'grupos' => $grupos,
            'total'  => array_sum(array_map(fn($g) => count($g['items']), $grupos)),
        ], 'Buscar');
    }

    /**
     * @param callable $mapa fn(array $fila): array{0:string,1:string,2:string}  [título, enlace, extracto]
     * @return array{titulo:string, items: array<int, array{titulo:string, url:string, extracto:string}>}
     */
    private function grupo(string $titulo, array $filas, callable $mapa): array
    {
        $items = [];
        foreach ($filas as $fila) {
            [$t, $u, $x] = $mapa($fila);
            $items[] = ['titulo' => $t, 'url' => $u, 'extracto' => texto_corto($x, 110)];
        }
        return ['titulo' => $titulo, 'items' => $items];
    }
}
