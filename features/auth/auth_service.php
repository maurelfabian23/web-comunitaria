<?php
/**
 * Servicio de autenticación: sesión, registro, inicio de sesión con bloqueo
 * por intentos fallidos y recuperación de clave con pregunta de seguridad.
 */
final class AuthService
{
    public const PREGUNTAS = [
        '¿Cómo se llamaba tu primera mascota?',
        '¿En qué pueblo o ciudad nació tu mamá?',
        '¿Cuál es tu comida favorita?',
        '¿Cómo se llama tu mejor amigo o amiga de la infancia?',
        '¿Cuál fue el nombre de tu primera escuela?',
    ];

    /** Hash de relleno: iguala el tiempo de respuesta cuando el usuario no existe. */
    private const HASH_FALSO = '$2y$10$fU8ucBprNXV.TNwTdK5.kudj9MZcd1g.fYE/Keq5KM8Gor/LunzrS';
    private const CLAVES_COMUNES = ['12345678', '123456789', '1234567890', '87654321', '11111111', '00000000',
        'password', 'contrasena', 'contraseña', 'qwertyui', 'abcdefgh', 'venezuela', 'anzoategui'];

    private static ?Usuario $actual = null;
    private UsuarioModel $usuarios;

    public function __construct(?UsuarioModel $usuarios = null)
    {
        $this->usuarios = $usuarios ?? new UsuarioModel();
    }

    // ---- Usuario de la sesión ----------------------------------------------

    public static function usuarioActual(): Usuario
    {
        if (self::$actual !== null) {
            return self::$actual;
        }
        $uid = (int)($_SESSION['uid'] ?? 0);
        if ($uid > 0) {
            $fila = (new UsuarioModel())->buscar($uid);
            if ($fila !== null && (int)$fila['activo'] === 1) {
                return self::$actual = Usuario::desdeFila($fila);
            }
            unset($_SESSION['uid']);   // cuenta eliminada o desactivada
        }
        return self::$actual = new Visitante();
    }

    public function abrirSesion(int $idUsuario): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf'], $_SESSION['recuperacion']);
        $_SESSION['uid'] = $idUsuario;
        self::$actual = null;
    }

    public function cerrarSesion(): void
    {
        Sesion::destruir();
        self::$actual = null;
        Sesion::iniciar();
    }

    // ---- Inicio de sesión ----------------------------------------------------

    /** @return array{0: bool, 1: ?string, 2: ?int}  [ok, mensaje de error, idUsuario] */
    public function iniciarSesion(string $identificador, string $clave): array
    {
        $fila = $this->usuarios->porIdentificador($identificador);
        if ($fila === null) {
            password_verify($clave, self::HASH_FALSO);
            return [false, 'La cédula/correo o la clave no son correctos.', null];
        }

        $id = (int)$fila['idUsuario'];
        if ((int)$fila['segundosBloqueo'] > 0) {
            return [false, $this->mensajeBloqueo((int)$fila['segundosBloqueo']), null];
        }
        if (!password_verify($clave, $fila['contrasena'])) {
            $this->registrarFallo($id);
            return [false, 'La cédula/correo o la clave no son correctos.', null];
        }
        if ((int)$fila['activo'] !== 1) {
            return [false, 'Tu cuenta está desactivada. Comunícate con un administrador.', null];
        }

        if (password_needs_rehash($fila['contrasena'], PASSWORD_DEFAULT)) {
            $this->usuarios->actualizar($id, ['contrasena' => password_hash($clave, PASSWORD_DEFAULT)]);
        }
        $this->usuarios->reiniciarFallos($id);
        $this->abrirSesion($id);
        return [true, null, $id];
    }

    // ---- Registro --------------------------------------------------------------

    /** @return array{ok: bool, errores: array<string,string>, id: ?int} */
    public function registrar(array $entrada): array
    {
        $campos = [
            'nombre'             => ['etiqueta' => 'El nombre completo', 'tipo' => 'text', 'formato' => 'nombre', 'palabras' => 2, 'requerido' => true, 'max' => 100, 'largoMin' => 3],
            'cedula'             => ['etiqueta' => 'La cédula', 'tipo' => 'cedula', 'requerido' => true, 'max' => 15],
            'correo'             => ['etiqueta' => 'El correo', 'tipo' => 'email', 'requerido' => true],
            'preguntaSeguridad'  => ['etiqueta' => 'La pregunta de seguridad', 'tipo' => 'select', 'requerido' => true,
                                     'opciones' => array_combine(self::PREGUNTAS, self::PREGUNTAS)],
            'respuestaSeguridad' => ['etiqueta' => 'La respuesta de seguridad', 'tipo' => 'text', 'requerido' => true, 'max' => 100, 'largoMin' => 2],
        ];
        [$datos, $errores] = Validador::validar($campos, $entrada);

        if (!isset($errores['cedula']) && $datos['cedula'] !== null) {
            $cedula = self::normalizarCedula($datos['cedula']);
            if ($cedula === null) {
                $errores['cedula'] = 'Escribe la cédula con números, por ejemplo V-12345678.';
            } elseif ($this->usuarios->existe('cedula', $cedula)) {
                $errores['cedula'] = 'Ya existe una cuenta con esa cédula.';
            } else {
                $datos['cedula'] = $cedula;
            }
        }
        if (!isset($errores['correo']) && $datos['correo'] !== null && $this->usuarios->existe('correo', $datos['correo'])) {
            $errores['correo'] = 'Ya existe una cuenta con ese correo.';
        }

        $clave = (string)($entrada['clave'] ?? '');
        $error = $this->validarClave($clave, (string)($entrada['clave2'] ?? ''), [$datos['cedula'] ?? '', $datos['correo'] ?? '']);
        if ($error !== null) {
            $errores['clave'] = $error;
        }
        if ($errores) {
            return ['ok' => false, 'errores' => $errores, 'id' => null];
        }

        try {
            $id = $this->usuarios->crear([
                'nombre'             => $datos['nombre'],
                'cedula'             => $datos['cedula'],
                'correo'             => $datos['correo'],
                'contrasena'         => password_hash($clave, PASSWORD_DEFAULT),
                'preguntaSeguridad'  => $datos['preguntaSeguridad'],
                'respuestaSeguridad' => password_hash(self::normalizarRespuesta($datos['respuestaSeguridad']), PASSWORD_DEFAULT),
                'rol'                => 'Consultor',   // el registro abierto SIEMPRE crea consultores
                'activo'             => 1,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // carrera: otro registro idéntico entró primero
                return ['ok' => false, 'errores' => ['cedula' => 'Ya existe una cuenta con esa cédula o correo.'], 'id' => null];
            }
            throw $e;
        }
        return ['ok' => true, 'errores' => [], 'id' => $id];
    }

    // ---- Recuperación de clave (pregunta de seguridad) ------------------------

    /** Paso 1: la cédula y el correo deben coincidir. Guarda el intento en sesión. */
    public function iniciarRecuperacion(string $cedula, string $correo): array
    {
        $fila = $this->usuarios->porIdentificador($cedula);
        $correo = mb_strtolower(trim($correo));
        $mensaje = 'Los datos no coinciden con ninguna cuenta.';

        if ($fila === null || !hash_equals(mb_strtolower($fila['correo']), $correo) || (int)$fila['activo'] !== 1) {
            if ($fila !== null) {
                $this->registrarFallo((int)$fila['idUsuario']);
            }
            return [false, $mensaje];
        }
        if ((int)$fila['segundosBloqueo'] > 0) {
            return [false, $this->mensajeBloqueo((int)$fila['segundosBloqueo'])];
        }
        $_SESSION['recuperacion'] = ['id' => (int)$fila['idUsuario'], 'hasta' => time() + 600];
        return [true, null];
    }

    /** Devuelve la pregunta del intento de recuperación en curso, o null si expiró. */
    public function preguntaDeRecuperacion(): ?string
    {
        $id = $this->idRecuperacion();
        $fila = $id ? $this->usuarios->buscar($id) : null;
        return $fila['preguntaSeguridad'] ?? null;
    }

    /** Paso 2: responde la pregunta y define la nueva clave. @return array{0: bool, 1: ?string, 2: ?int} */
    public function restablecerClave(string $respuesta, string $nueva, string $confirmacion): array
    {
        $id = $this->idRecuperacion();
        $fila = $id ? $this->usuarios->buscar($id) : null;
        if ($fila === null) {
            return [false, 'El proceso expiró. Vuelve a comenzar.', null];
        }
        if (($seg = $this->usuarios->segundosBloqueo($id)) > 0) {
            return [false, $this->mensajeBloqueo($seg), null];
        }
        if (!password_verify(self::normalizarRespuesta($respuesta), $fila['respuestaSeguridad'])) {
            $this->registrarFallo($id);
            return [false, 'La respuesta no es correcta.', null];
        }
        $error = $this->validarClave($nueva, $confirmacion, [$fila['cedula'], $fila['correo']]);
        if ($error !== null) {
            return [false, $error, null];
        }
        $this->usuarios->actualizar($id, ['contrasena' => password_hash($nueva, PASSWORD_DEFAULT)]);
        $this->usuarios->reiniciarFallos($id);
        unset($_SESSION['recuperacion']);
        return [true, null, $id];
    }

    public function cambiarClave(int $id, string $actual, string $nueva, string $confirmacion): ?string
    {
        $fila = $this->usuarios->buscar($id);
        if ($fila === null || !password_verify($actual, $fila['contrasena'])) {
            return 'La clave actual no es correcta.';
        }
        $error = $this->validarClave($nueva, $confirmacion, [$fila['cedula'], $fila['correo']]);
        if ($error !== null) {
            return $error;
        }
        $this->usuarios->actualizar($id, ['contrasena' => password_hash($nueva, PASSWORD_DEFAULT)]);
        return null;
    }

    // ---- Utilidades ---------------------------------------------------------------

    /** Devuelve la cédula como V-12345678 / E-12345678, o null si no es válida. */
    public static function normalizarCedula(string $cedula): ?string
    {
        return Cedula::normalizar($cedula);
    }

    /** Ignora mayúsculas, acentos y espacios repetidos para que "María" y "maria" coincidan. */
    public static function normalizarRespuesta(string $respuesta): string
    {
        $r = mb_strtolower(trim($respuesta));
        $r = strtr($r, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return (string)preg_replace('/\s+/', ' ', $r);
    }

    public function validarClave(string $clave, string $confirmacion, array $prohibidas = []): ?string
    {
        $min = (int)config('seguridad.clave_min', 8);
        if (strlen($clave) < $min) {
            return "La clave debe tener al menos $min caracteres.";
        }
        if (strlen($clave) > 72) {
            return 'La clave no puede superar los 72 caracteres.';
        }
        if ($clave !== $confirmacion) {
            return 'Las claves no coinciden.';
        }
        $minuscula = mb_strtolower($clave);
        if (in_array($minuscula, self::CLAVES_COMUNES, true) || count(array_unique(mb_str_split($clave))) < 3) {
            return 'Esa clave es demasiado fácil de adivinar. Elige otra.';
        }
        foreach ($prohibidas as $p) {
            if ($p !== '' && $minuscula === mb_strtolower((string)$p)) {
                return 'La clave no puede ser igual a tu cédula o correo.';
            }
        }
        return null;
    }

    private function idRecuperacion(): ?int
    {
        $r = $_SESSION['recuperacion'] ?? null;
        if (!is_array($r) || ($r['hasta'] ?? 0) < time()) {
            unset($_SESSION['recuperacion']);
            return null;
        }
        return (int)$r['id'];
    }

    private function registrarFallo(int $id): void
    {
        $this->usuarios->registrarFallo(
            $id,
            (int)config('seguridad.max_intentos', 5),
            (int)config('seguridad.bloqueo_minutos', 15)
        );
    }

    private function mensajeBloqueo(int $segundos): string
    {
        $min = max(1, (int)ceil($segundos / 60));
        return "Demasiados intentos fallidos. Por seguridad, intenta de nuevo en $min minuto" . ($min === 1 ? '' : 's') . '.';
    }
}
