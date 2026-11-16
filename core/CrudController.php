<?php
/**
 * Controlador CRUD genérico dirigido por una definición declarativa.
 *
 * Un módulo nuevo (p. ej. "alertas comunitarias") se agrega extendiendo esta
 * clase y devolviendo su definición, sin modificar el código existente
 * (Principio Abierto/Cerrado). Cada módulo puede reemplazar cualquier vista
 * creando features/<modulo>/views/<index|ver|form>.php.
 *
 * Claves de la definición():
 *   modelo, singular, plural, femenino, permiso, [permisoLectura], [autor],
 *   campos[], tarjeta[titulo, insignias[], lineas[], extracto], [filtros[]], [fecha]
 */
abstract class CrudController extends Controller
{
    protected array $def = [];
    protected CrudModel $modelo;
    protected int $porPagina = 12;

    abstract protected function definicion(): array;

    public function __construct()
    {
        parent::__construct();
        $this->def = $this->definicion();
        $this->modelo = $this->def['modelo'];
        $this->def['pk'] = $this->modelo->clavePrimaria();
        $genero = !empty($this->def['femenino']);
        $this->def['etiquetaNuevo'] = ($genero ? 'Nueva ' : 'Nuevo ') . $this->def['singular'];
        $this->def['etiquetaEditar'] = 'Editar ' . $this->def['singular'];
    }

    // ---- Lectura -----------------------------------------------------------

    public function indexAction(): void
    {
        $this->exigirLectura();

        $q = Validador::limpiar($_GET['q'] ?? '');
        $filtros = [];
        foreach ($this->def['filtros'] ?? [] as $campo) {
            $valor = Validador::limpiar($_GET[$campo] ?? '');
            if ($valor !== '' && isset($this->def['campos'][$campo]['opciones'][$valor])) {
                $filtros[$campo] = $valor;
            }
        }
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $total = $this->modelo->contar($q, $filtros);
        $items = $this->modelo->listar($q, $filtros, $this->porPagina, ($pagina - 1) * $this->porPagina);

        $this->render($this->vista('index'), [
            'def' => $this->def,
            'items' => $items,
            'q' => $q,
            'filtros' => $filtros,
            'pagina' => $pagina,
            'total' => $total,
            'porPagina' => $this->porPagina,
            'puedeGestionar' => $this->puedeGestionar(),
        ], $this->def['plural']);
    }

    public function verAction(): void
    {
        $this->exigirLectura();
        $item = $this->cargar((int)($_GET['id'] ?? 0));
        $this->render($this->vista('ver'), [
            'def' => $this->def,
            'item' => $item,
            'puedeGestionar' => $this->puedeGestionar(),
        ], $this->tituloDe($item));
    }

    // ---- Escritura ---------------------------------------------------------

    public function nuevoAction(): void
    {
        $this->exigirPermiso($this->def['permiso']);
        $this->mostrarFormulario(0, [], []);
    }

    public function editarAction(): void
    {
        $this->exigirPermiso($this->def['permiso']);
        $item = $this->cargar((int)($_GET['id'] ?? 0));
        $this->mostrarFormulario((int)$item[$this->def['pk']], $item, []);
    }

    public function guardarAction(): void
    {
        $this->exigirPermiso($this->def['permiso']);
        $this->exigirPost();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->cargar($id);
        }
        [$datos, $errores] = Validador::validar($this->def['campos'], $_POST);
        if ($errores) {
            $this->mostrarFormulario($id, $_POST, $errores);
            return;
        }

        $datos = $this->antesDeGuardar($datos, $id === 0);
        if ($id > 0) {
            $this->modelo->actualizar($id, $datos);
            $this->bitacora('editar', $this->feature, $id, $this->resumen($datos));
            Sesion::flash('exito', 'Los cambios se guardaron correctamente.');
        } else {
            if (!empty($this->def['autor'])) {
                $datos['creadoPor'] = $this->usuario->id();
            }
            $id = $this->modelo->crear($datos);
            $this->bitacora('crear', $this->feature, $id, $this->resumen($datos));
            Sesion::flash('exito', 'Se guardó correctamente.');
        }
        $this->redirigir($this->feature . '/ver', ['id' => $id]);
    }

    public function eliminarAction(): void
    {
        $this->exigirPermiso($this->def['permiso']);
        $this->exigirPost();

        $id = (int)($_POST['id'] ?? 0);
        $item = $this->cargar($id);
        $this->modelo->eliminar($id);
        $this->bitacora('eliminar', $this->feature, $id, $this->resumen($item));
        Sesion::flash('exito', 'El registro fue eliminado.');
        $this->redirigir($this->feature . '/index');
    }

    // ---- Ganchos para los módulos -------------------------------------------

    /** Permite ajustar los datos validados antes de guardarlos. */
    protected function antesDeGuardar(array $datos, bool $esNuevo): array
    {
        return $datos;
    }

    protected function exigirLectura(): void
    {
        if (!empty($this->def['permisoLectura'])) {
            $this->exigirPermiso($this->def['permisoLectura']);
        }
    }

    protected function tituloDe(array $item): string
    {
        $campo = $this->def['tarjeta']['titulo'] ?? '';
        return (string)($item[$campo] ?? $this->def['singular']);
    }

    // ---- Utilidades ----------------------------------------------------------

    protected function puedeGestionar(): bool
    {
        return $this->usuario->puede($this->def['permiso']);
    }

    protected function cargar(int $id): array
    {
        $item = $id > 0 ? $this->modelo->buscar($id) : null;
        if ($item === null) {
            $this->noEncontrado();
        }
        return $item;
    }

    protected function mostrarFormulario(int $id, array $valores, array $errores): void
    {
        $titulo = $id > 0 ? $this->def['etiquetaEditar'] : $this->def['etiquetaNuevo'];
        $this->render($this->vista('form'), [
            'def' => $this->def,
            'id' => $id,
            'campos' => $this->def['campos'],
            'valores' => $valores,
            'errores' => $errores,
            'tituloFormulario' => $titulo,
            'accion' => url($this->feature . '/guardar'),
            'cancelar' => $id > 0 ? url($this->feature . '/ver', ['id' => $id]) : url($this->feature . '/index'),
        ], $titulo);
    }

    /** Usa la vista del módulo si existe; si no, la genérica de core/views/crud. */
    protected function vista(string $nombre): string
    {
        return is_file(ROOT . "/features/{$this->feature}/views/$nombre.php") ? $nombre : "crud/$nombre";
    }

    private function resumen(array $datos): string
    {
        $campo = $this->def['tarjeta']['titulo'] ?? null;
        return texto_corto((string)($campo ? ($datos[$campo] ?? '') : ''), 120);
    }
}
