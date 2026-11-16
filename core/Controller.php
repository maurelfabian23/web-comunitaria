<?php
/**
 * Controlador base: usuario actual, control de acceso, render con plantilla,
 * redirecciones, protección CSRF y registro en bitácora.
 */
abstract class Controller
{
    protected Usuario $usuario;
    /** Nombre del módulo (carpeta en features/). Se deduce del nombre de la clase. */
    protected string $feature = '';
    /** Acciones accesibles sin iniciar sesión aunque el módulo no sea público. */
    protected array $accionesPublicas = [];

    public function __construct()
    {
        $this->usuario = AuthService::usuarioActual();
        if ($this->feature === '') {
            $nombre = (string)preg_replace('/Controller$/', '', static::class);
            $this->feature = strtolower((string)preg_replace('/(?<!^)[A-Z]/', '_$0', $nombre));
        }
    }

    /** Se ejecuta antes de cada acción: aplica la política de acceso del módulo. */
    public function antes(string $accion): void
    {
        if (in_array($accion, $this->accionesPublicas, true)) {
            return;
        }
        if (in_array($this->feature, (array)config('publico', []), true)) {
            return;
        }
        $this->exigirLogin();
    }

    // ---- Control de acceso -------------------------------------------------

    protected function exigirLogin(): void
    {
        if ($this->usuario->esVisitante()) {
            $ruta = (string)($_GET['r'] ?? '');
            if (preg_match('~^[a-z]+/[A-Za-z]+$~', $ruta) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
                $_SESSION['despues_de_login'] = $ruta;
            }
            Sesion::flash('info', 'Para ver esta sección debes iniciar sesión.');
            $this->redirigir('auth/login');
        }
    }

    protected function exigirPermiso(string $permiso): void
    {
        $this->exigirLogin();
        if (!$this->usuario->puede($permiso)) {
            $this->prohibido();
        }
    }

    protected function exigirPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }
        // Si el cuerpo excede post_max_size PHP vacía $_POST: lo explicamos en vez de "token inválido".
        if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            Sesion::flash('error', 'El archivo es demasiado grande para este servidor. Prueba con uno más pequeño.');
            $this->redirigir($this->feature . '/index');
        }
        if (!Csrf::validar()) {
            Sesion::flash('error', 'El formulario expiró. Por favor inténtalo de nuevo.');
            $this->redirigir($this->feature . '/index');
        }
    }

    // ---- Respuestas --------------------------------------------------------

    protected function redirigir(string $ruta, array $params = []): void
    {
        header('Location: ' . url($ruta, $params));
        exit;
    }

    protected function render(string $vista, array $datos = [], ?string $titulo = null): void
    {
        $contenido = $this->capturar($vista, $datos);
        $this->plantilla($contenido, $titulo);
    }

    public function noEncontrado(): void
    {
        http_response_code(404);
        $this->render('errores/404', [], 'Página no encontrada');
        exit;
    }

    protected function prohibido(): void
    {
        http_response_code(403);
        $this->render('errores/403', [], 'Acceso restringido');
        exit;
    }

    private function capturar(string $vista, array $datos): string
    {
        if (!preg_match('~^[a-z0-9_/]+$~', $vista)) {
            throw new InvalidArgumentException('Nombre de vista inválido.');
        }
        $archivo = ROOT . "/features/{$this->feature}/views/$vista.php";
        if (!is_file($archivo)) {
            $archivo = ROOT . "/core/views/$vista.php";
        }
        if (!is_file($archivo)) {
            throw new RuntimeException("Vista no encontrada: $vista");
        }
        $datos['usuario'] = $this->usuario;
        $datos['feature'] = $this->feature;
        extract($datos, EXTR_SKIP);
        ob_start();
        include $archivo;
        return (string)ob_get_clean();
    }

    private function plantilla(string $contenido, ?string $titulo): void
    {
        $usuario = $this->usuario;
        $feature = $this->feature;
        $flashes = Sesion::consumirFlash();
        $tituloPagina = $titulo;
        include ROOT . '/core/views/layout.php';
    }

    // ---- Auditoría ---------------------------------------------------------

    protected function bitacora(string $accion, ?string $entidad = null, ?int $id = null, ?string $detalle = null): void
    {
        (new BitacoraModel())->registrar($this->usuario->id() ?: null, $accion, $entidad, $id, $detalle);
    }
}
