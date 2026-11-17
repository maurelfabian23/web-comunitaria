<?php
/**
 * Inicio de sesión, registro abierto, recuperación de clave y cuenta propia.
 * Todas las acciones son accesibles sin sesión salvo "cuenta", "cambiarClave" y "salir".
 */
class AuthController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        parent::__construct();
        $this->auth = new AuthService();
    }

    /** Este módulo es siempre accesible: cada acción que lo necesita exige sesión. */
    public function antes(string $accion): void
    {
    }

    public function indexAction(): void
    {
        $this->redirigir($this->usuario->esVisitante() ? 'auth/login' : 'auth/cuenta');
    }

    // ---- Login -----------------------------------------------------------------

    public function loginAction(): void
    {
        $this->soloVisitantes();
        $this->render('login', ['identificador' => '', 'error' => null], 'Ingresar');
    }

    public function entrarAction(): void
    {
        $this->exigirPost();
        $identificador = Validador::limpiar($_POST['identificador'] ?? '');
        $clave = (string)($_POST['clave'] ?? '');

        [$ok, $error, $id] = $this->auth->iniciarSesion($identificador, $clave);
        if (!$ok) {
            $this->usuario = new Visitante();
            (new BitacoraModel())->registrar(null, 'login_fallido', 'usuarios', null, texto_corto($identificador, 60));
            $this->render('login', ['identificador' => $identificador, 'error' => $error], 'Ingresar');
            return;
        }

        (new BitacoraModel())->registrar($id, 'login', 'usuarios', $id, null);
        $destino = $_SESSION['despues_de_login'] ?? '';
        unset($_SESSION['despues_de_login']);
        Sesion::flash('exito', 'Bienvenido(a). Ingresaste correctamente.');
        $this->redirigir(preg_match('~^[a-z]+/[A-Za-z]+$~', (string)$destino) ? $destino : 'inicio/index');
    }

    public function salirAction(): void
    {
        $this->exigirPost();
        $this->auth->cerrarSesion();
        Sesion::flash('info', 'Cerraste la sesión.');
        $this->redirigir('inicio/index');
    }

    // ---- Registro abierto --------------------------------------------------------

    public function registroAction(): void
    {
        $this->soloVisitantes();
        $this->mostrarRegistro([], []);
    }

    public function registrarAction(): void
    {
        $this->exigirPost();
        // Campo trampa para bots: un humano nunca lo ve ni lo llena.
        if (trim((string)($_POST['sitio_web'] ?? '')) !== '') {
            $this->redirigir('inicio/index');
        }

        $resultado = $this->auth->registrar($_POST);
        if (!$resultado['ok']) {
            $valores = $_POST;
            unset($valores['clave'], $valores['clave2']);
            $this->mostrarRegistro($valores, $resultado['errores']);
            return;
        }

        $id = (int)$resultado['id'];
        (new BitacoraModel())->registrar($id, 'registro', 'usuarios', $id, null);
        $this->auth->abrirSesion($id);
        Sesion::flash('exito', '¡Tu cuenta fue creada! Guarda bien tu respuesta de seguridad: la necesitarás si olvidas tu clave.');
        $this->redirigir('inicio/index');
    }

    // ---- Recuperación de clave -----------------------------------------------------

    public function recuperarAction(): void
    {
        $this->soloVisitantes();
        $this->render('recuperar_paso1', ['error' => null, 'valores' => []], 'Recuperar clave');
    }

    public function recuperarVerificarAction(): void
    {
        $this->exigirPost();
        [$cedula] = Formato::cedula($_POST, 'cedula', 'La cédula');
        $correo = mb_strtolower(Validador::limpiar($_POST['correo'] ?? ''));

        [$ok, $error] = $this->auth->iniciarRecuperacion($cedula, $correo);
        if (!$ok) {
            $this->render('recuperar_paso1', ['error' => $error, 'valores' => ['cedula' => $cedula, 'correo' => $correo]], 'Recuperar clave');
            return;
        }
        $this->redirigir('auth/recuperarRespuesta');
    }

    public function recuperarRespuestaAction(): void
    {
        $pregunta = $this->auth->preguntaDeRecuperacion();
        if ($pregunta === null) {
            Sesion::flash('info', 'El proceso expiró. Vuelve a comenzar.');
            $this->redirigir('auth/recuperar');
        }
        $this->render('recuperar_paso2', ['pregunta' => $pregunta, 'error' => null], 'Recuperar clave');
    }

    public function recuperarRestablecerAction(): void
    {
        $this->exigirPost();
        [$ok, $error, $id] = $this->auth->restablecerClave(
            Validador::limpiar($_POST['respuesta'] ?? ''),
            (string)($_POST['clave'] ?? ''),
            (string)($_POST['clave2'] ?? '')
        );
        if (!$ok) {
            $pregunta = $this->auth->preguntaDeRecuperacion();
            if ($pregunta === null) {
                Sesion::flash('error', (string)$error);
                $this->redirigir('auth/recuperar');
            }
            $this->render('recuperar_paso2', ['pregunta' => $pregunta, 'error' => $error], 'Recuperar clave');
            return;
        }
        (new BitacoraModel())->registrar($id, 'clave_restablecida', 'usuarios', $id, null);
        Sesion::flash('exito', 'Tu clave fue cambiada. Ya puedes ingresar.');
        $this->redirigir('auth/login');
    }

    // ---- Mi cuenta ------------------------------------------------------------------

    public function cuentaAction(): void
    {
        $this->exigirLogin();
        $this->render('cuenta', ['error' => null], 'Mi cuenta');
    }

    public function cambiarClaveAction(): void
    {
        $this->exigirLogin();
        $this->exigirPost();
        $error = $this->auth->cambiarClave(
            $this->usuario->id(),
            (string)($_POST['actual'] ?? ''),
            (string)($_POST['clave'] ?? ''),
            (string)($_POST['clave2'] ?? '')
        );
        if ($error !== null) {
            $this->render('cuenta', ['error' => $error], 'Mi cuenta');
            return;
        }
        $this->bitacora('clave_cambiada', 'usuarios', $this->usuario->id());
        Sesion::flash('exito', 'Tu clave fue actualizada.');
        $this->redirigir('auth/cuenta');
    }

    // ---- Internos ---------------------------------------------------------------------

    private function soloVisitantes(): void
    {
        if (!$this->usuario->esVisitante()) {
            $this->redirigir('inicio/index');
        }
    }

    private function mostrarRegistro(array $valores, array $errores): void
    {
        $this->render('registro', ['valores' => $valores, 'errores' => $errores], 'Crear cuenta');
    }
}
