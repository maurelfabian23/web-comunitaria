<?php
/**
 * M05 — Repositorio documental (actas, comunicados, informes) y galería audiovisual.
 * Lectura: pública (los documentos "solo registrados" exigen sesión). Carga/borrado: voceros y administradores.
 */
class RepositorioController extends Controller
{
    private const TIPOS_DOCUMENTO = [
        'Acta' => 'Acta', 'Comunicado' => 'Comunicado', 'Informe' => 'Informe',
        'Proyecto' => 'Proyecto', 'Plano' => 'Plano', 'Otro' => 'Otro',
    ];
    private const POR_PAGINA = 12;

    private DocumentoModel $documentos;
    private MultimediaModel $multimedia;

    public function __construct()
    {
        parent::__construct();
        $this->documentos = new DocumentoModel();
        $this->multimedia = new MultimediaModel();
    }

    // ---- Documentos ---------------------------------------------------------------

    public function indexAction(): void
    {
        $q = Validador::limpiar($_GET['q'] ?? '');
        $tipo = Validador::limpiar($_GET['tipoDocumento'] ?? '');
        $filtros = isset(self::TIPOS_DOCUMENTO[$tipo]) ? ['tipoDocumento' => $tipo] : [];
        if (!$this->usuario->puede('consultar.registrados')) {
            $filtros['publico'] = 1;   // el visitante solo ve lo público
        }
        $pagina = max(1, (int)($_GET['p'] ?? 1));

        $this->render('documentos', [
            'items'     => $this->documentos->listar($q, $filtros, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'total'     => $this->documentos->contar($q, $filtros),
            'q'         => $q,
            'tipo'      => $tipo,
            'tipos'     => self::TIPOS_DOCUMENTO,
            'pagina'    => $pagina,
            'porPagina' => self::POR_PAGINA,
            'puedeGestionar' => $this->usuario->puede('repositorio.gestionar'),
        ], 'Documentos');
    }

    public function documentoNuevoAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->formularioDocumento([], []);
    }

    public function documentoGuardarAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->exigirPost();

        [$datos, $errores] = Validador::validar($this->camposDocumento(), $_POST);
        $carga = null;
        if (!$errores) {
            $carga = ArchivoService::guardar(
                $_FILES['archivo'] ?? null, 'documentos', ArchivoService::DOCUMENTOS, (int)config('subidas.max_documento')
            );
            if (!$carga['ok']) {
                $errores['archivo'] = $carga['error'];
            }
        }
        if ($errores) {
            $this->formularioDocumento($_POST, $errores);
            return;
        }

        try {
            $id = $this->documentos->crear([
                'titulo'         => $datos['titulo'],
                'tipoDocumento'  => $datos['tipoDocumento'],
                'descripcion'    => $datos['descripcion'],
                'archivoRuta'    => $carga['nombre'],
                'nombreOriginal' => $carga['original'],
                'mime'           => $carga['mime'],
                'tamano'         => $carga['tamano'],
                'publico'        => isset($_POST['publico']) ? 1 : 0,
                'creadoPor'      => $this->usuario->id(),
            ]);
        } catch (Throwable $e) {
            ArchivoService::eliminar('documentos', $carga['nombre']);   // no dejar archivos huérfanos
            throw $e;
        }
        $this->bitacora('crear', 'documento', $id, $datos['titulo']);
        Sesion::flash('exito', 'El documento se subió correctamente.');
        $this->redirigir('repositorio/index');
    }

    public function documentoEliminarAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->exigirPost();

        $doc = $this->documentos->buscar((int)($_POST['id'] ?? 0));
        if ($doc === null) {
            $this->noEncontrado();
        }
        $this->documentos->eliminar((int)$doc['idDocumento']);
        ArchivoService::eliminar('documentos', $doc['archivoRuta']);
        $this->bitacora('eliminar', 'documento', (int)$doc['idDocumento'], $doc['titulo']);
        Sesion::flash('exito', 'El documento fue eliminado.');
        $this->redirigir('repositorio/index');
    }

    /** Ver (PDF/imagen) o descargar un documento: ?id=..&descargar=1 */
    public function documentoArchivoAction(): void
    {
        $doc = $this->documentos->buscar((int)($_GET['id'] ?? 0));
        if ($doc === null) {
            $this->noEncontrado();
        }
        if ((int)$doc['publico'] !== 1 && !$this->usuario->puede('consultar.registrados')) {
            $this->exigirLogin();
            $this->prohibido();
        }
        $enLinea = empty($_GET['descargar']) && in_array($doc['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
        ArchivoService::enviar(
            ArchivoService::ruta('documentos', $doc['archivoRuta']),
            $doc['mime'], $doc['nombreOriginal'], $enLinea, (int)$doc['publico'] === 1
        );
    }

    // ---- Galería ---------------------------------------------------------------------

    public function galeriaAction(): void
    {
        $q = Validador::limpiar($_GET['q'] ?? '');
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $porPagina = 12;

        $this->render('galeria', [
            'items'     => $this->multimedia->listar($q, [], $porPagina, ($pagina - 1) * $porPagina),
            'total'     => $this->multimedia->contar($q),
            'q'         => $q,
            'pagina'    => $pagina,
            'porPagina' => $porPagina,
            'puedeGestionar' => $this->usuario->puede('repositorio.gestionar'),
        ], 'Galería');
    }

    public function multimediaNuevoAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->formularioMultimedia([], []);
    }

    public function multimediaGuardarAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->exigirPost();

        [$datos, $errores] = Validador::validar($this->camposMultimedia(), $_POST);
        $carga = null;
        if (!$errores) {
            // El límite depende del tipo real del archivo: se valida con el más permisivo y luego se ajusta.
            $carga = ArchivoService::guardar(
                $_FILES['archivo'] ?? null, 'multimedia', ArchivoService::MULTIMEDIA, (int)config('subidas.max_video')
            );
            if ($carga['ok'] && str_starts_with($carga['mime'], 'image/') && $carga['tamano'] > (int)config('subidas.max_imagen')) {
                ArchivoService::eliminar('multimedia', $carga['nombre']);
                $carga = ['ok' => false, 'error' => 'La imagen debe pesar menos de ' . bytes_legibles((int)config('subidas.max_imagen')) . '.'];
            }
            if (!$carga['ok']) {
                $errores['archivo'] = $carga['error'];
            }
        }
        if ($errores) {
            $this->formularioMultimedia($_POST, $errores);
            return;
        }

        try {
            $id = $this->multimedia->crear([
                'titulo'      => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'tipoArchivo' => str_starts_with($carga['mime'], 'video/') ? 'Video' : 'Imagen',
                'urlArchivo'  => $carga['nombre'],
                'mime'        => $carga['mime'],
                'tamano'      => $carga['tamano'],
                'creadoPor'   => $this->usuario->id(),
            ]);
        } catch (Throwable $e) {
            ArchivoService::eliminar('multimedia', $carga['nombre']);
            throw $e;
        }
        $this->bitacora('crear', 'multimedia', $id, $datos['titulo']);
        Sesion::flash('exito', 'El archivo se agregó a la galería.');
        $this->redirigir('repositorio/galeria');
    }

    public function multimediaEliminarAction(): void
    {
        $this->exigirPermiso('repositorio.gestionar');
        $this->exigirPost();

        $item = $this->multimedia->buscar((int)($_POST['id'] ?? 0));
        if ($item === null) {
            $this->noEncontrado();
        }
        $this->multimedia->eliminar((int)$item['idMultimedia']);
        ArchivoService::eliminar('multimedia', $item['urlArchivo']);
        $this->bitacora('eliminar', 'multimedia', (int)$item['idMultimedia'], $item['titulo']);
        Sesion::flash('exito', 'El archivo fue eliminado de la galería.');
        $this->redirigir('repositorio/galeria');
    }

    /** Imagen/video de la galería: ?id=..  (&mini=1 para la miniatura de las imágenes) */
    public function multimediaArchivoAction(): void
    {
        $item = $this->multimedia->buscar((int)($_GET['id'] ?? 0));
        if ($item === null) {
            $this->noEncontrado();
        }
        $nombre = $item['urlArchivo'];
        if (!empty($_GET['mini']) && $item['tipoArchivo'] === 'Imagen'
            && is_file(ArchivoService::ruta('multimedia', 'm_' . $nombre))) {
            $nombre = 'm_' . $nombre;
        }
        ArchivoService::enviar(
            ArchivoService::ruta('multimedia', $nombre), $item['mime'], $item['titulo'] . '.' . pathinfo($item['urlArchivo'], PATHINFO_EXTENSION),
            true, true
        );
    }

    // ---- Formularios ---------------------------------------------------------------------

    private function camposDocumento(): array
    {
        return [
            'titulo'        => ['etiqueta' => 'Título', 'tipo' => 'text', 'requerido' => true, 'max' => 150],
            'tipoDocumento' => ['etiqueta' => 'Tipo de documento', 'tipo' => 'select', 'requerido' => true, 'opciones' => self::TIPOS_DOCUMENTO],
            'descripcion'   => ['etiqueta' => 'Descripción', 'tipo' => 'text', 'max' => 500],
        ];
    }

    private function camposMultimedia(): array
    {
        return [
            'titulo'      => ['etiqueta' => 'Título', 'tipo' => 'text', 'requerido' => true, 'max' => 150],
            'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'text', 'max' => 500],
        ];
    }

    private function formularioDocumento(array $valores, array $errores): void
    {
        $this->render('documento_form', [
            'campos' => $this->camposDocumento(), 'valores' => $valores, 'errores' => $errores,
            'limite' => min((int)config('subidas.max_documento'), ArchivoService::limiteServidor()),
        ], 'Subir documento');
    }

    private function formularioMultimedia(array $valores, array $errores): void
    {
        $this->render('multimedia_form', [
            'campos' => $this->camposMultimedia(), 'valores' => $valores, 'errores' => $errores,
            'limiteImagen' => min((int)config('subidas.max_imagen'), ArchivoService::limiteServidor()),
            'limiteVideo' => min((int)config('subidas.max_video'), ArchivoService::limiteServidor()),
        ], 'Agregar a la galería');
    }
}
