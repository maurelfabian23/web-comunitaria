<?php
/**
 * Administración: panel, usuarios y roles, respaldos y bitácora.
 * Política de "denegar por defecto": toda acción exige el permiso indicado aquí.
 */
class AdminController extends Controller
{
    private const PERMISOS = [
        'index'             => 'usuarios.gestionar',
        'usuarios'          => 'usuarios.gestionar',
        'usuarioRol'        => 'usuarios.gestionar',
        'usuarioEstado'     => 'usuarios.gestionar',
        'usuarioClave'      => 'usuarios.gestionar',
        'respaldos'         => 'respaldos.gestionar',
        'respaldoCrear'     => 'respaldos.gestionar',
        'respaldoDescargar' => 'respaldos.gestionar',
        'bitacora'          => 'bitacora.ver',
    ];
    private const ROLES = [
        'Administrador' => 'Administrador',
        'VoceroComunal' => 'Vocero comunal',
        'Consultor'     => 'Consultor (habitante)',
    ];

    public function antes(string $accion): void
    {
        $this->exigirPermiso(self::PERMISOS[$accion] ?? 'usuarios.gestionar');
    }

    // ---- Panel -----------------------------------------------------------------------

    public function indexAction(): void
    {
        $respaldos = new RespaldoModel();
        $ultimo = $respaldos->ultimoExitoso();
        $ultimoIntento = $respaldos->ultimo();
        $censo = (new CensoModel())->totales();

        $this->render('index', [
            'porRol'        => (new UsuarioModel())->contarPorRol(),
            'roles'         => self::ROLES,
            'familias'      => (int)$censo['familias'],
            'documentos'    => (new DocumentoModel())->contar(),
            'ultimoRespaldo' => $ultimo,
            'ultimoIntento' => $ultimoIntento,
            'vencido'       => RespaldoService::estaVencido(),
            'actividad'     => (new BitacoraModel())->listar('', 8, 0, ['login']),
        ], 'Administración');
    }

    // ---- Usuarios ---------------------------------------------------------------------

    public function usuariosAction(): void
    {
        $modelo = new UsuarioModel();
        $q = Validador::limpiar($_GET['q'] ?? '');
        $rol = Validador::limpiar($_GET['rol'] ?? '');
        $filtros = isset(self::ROLES[$rol]) ? ['rol' => $rol] : [];
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $porPagina = 20;

        $this->render('usuarios', [
            'items'     => $modelo->listar($q, $filtros, $porPagina, ($pagina - 1) * $porPagina),
            'total'     => $modelo->contar($q, $filtros),
            'q'         => $q,
            'rolFiltro' => $rol,
            'roles'     => self::ROLES,
            'pagina'    => $pagina,
            'porPagina' => $porPagina,
        ], 'Usuarios');
    }

    public function usuarioRolAction(): void
    {
        $this->exigirPost();
        $modelo = new UsuarioModel();
        $objetivo = $this->usuarioObjetivo($modelo);
        $rol = (string)($_POST['rol'] ?? '');
        if (!isset(self::ROLES[$rol])) {
            Sesion::flash('error', 'El perfil elegido no es válido.');
            $this->redirigir('admin/usuarios');
        }
        $modelo->actualizar((int)$objetivo['idUsuario'], ['rol' => $rol]);
        $this->bitacora('cambiar_rol', 'usuarios', (int)$objetivo['idUsuario'], $objetivo['nombre'] . ': ' . $objetivo['rol'] . ' → ' . $rol);
        Sesion::flash('exito', 'El perfil de ' . $objetivo['nombre'] . ' ahora es: ' . self::ROLES[$rol] . '.');
        $this->redirigir('admin/usuarios');
    }

    public function usuarioEstadoAction(): void
    {
        $this->exigirPost();
        $modelo = new UsuarioModel();
        $objetivo = $this->usuarioObjetivo($modelo);
        $nuevo = (int)$objetivo['activo'] === 1 ? 0 : 1;
        $modelo->actualizar((int)$objetivo['idUsuario'], ['activo' => $nuevo]);
        $this->bitacora($nuevo ? 'activar' : 'desactivar', 'usuarios', (int)$objetivo['idUsuario'], $objetivo['nombre']);
        Sesion::flash('exito', 'La cuenta de ' . $objetivo['nombre'] . ($nuevo ? ' fue activada.' : ' fue desactivada.'));
        $this->redirigir('admin/usuarios');
    }

    /** Genera una clave temporal (se muestra una sola vez) y desbloquea la cuenta. */
    public function usuarioClaveAction(): void
    {
        $this->exigirPost();
        $modelo = new UsuarioModel();
        $objetivo = $this->usuarioObjetivo($modelo);

        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';   // sin caracteres que se confunden
        $temporal = '';
        for ($i = 0; $i < 10; $i++) {
            $temporal .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        $modelo->actualizar((int)$objetivo['idUsuario'], ['contrasena' => password_hash($temporal, PASSWORD_DEFAULT)]);
        $modelo->reiniciarFallos((int)$objetivo['idUsuario']);
        $this->bitacora('restablecer_clave', 'usuarios', (int)$objetivo['idUsuario'], $objetivo['nombre']);
        Sesion::flash('info', 'Clave temporal de ' . $objetivo['nombre'] . ': ' . $temporal
            . ' — Entrégasela en persona y pídele que la cambie en "Mi cuenta". No se volverá a mostrar.');
        $this->redirigir('admin/usuarios');
    }

    // ---- Respaldos ----------------------------------------------------------------------

    public function respaldosAction(): void
    {
        $modelo = new RespaldoModel();
        $items = $modelo->listar('', [], 30, 0);
        foreach ($items as &$r) {
            $r['disponible'] = !empty($r['archivo'])
                && RespaldoService::nombreValido($r['archivo'])
                && is_file(RespaldoService::directorio() . '/' . $r['archivo']);
        }
        unset($r);

        $this->render('respaldos', [
            'items'    => $items,
            'proximo'  => RespaldoService::proximoAutomatico(),
            'vencido'  => RespaldoService::estaVencido(),
            'dias'     => (int)config('respaldos.dias', 7),
            'zip'      => class_exists('ZipArchive'),
        ], 'Respaldos');
    }

    public function respaldoCrearAction(): void
    {
        $this->exigirPost();
        $resultado = (new RespaldoService())->generar('Manual', $this->usuario->id());
        $this->bitacora('respaldo', 'respaldo', null, $resultado['ok'] ? $resultado['archivo'] : 'FALLIDO');
        if ($resultado['ok']) {
            Sesion::flash('exito', 'Respaldo creado (' . bytes_legibles($resultado['tamano']) . '). Descárgalo y guárdalo fuera del servidor.');
        } else {
            Sesion::flash('error', (string)$resultado['mensaje']);
        }
        $this->redirigir('admin/respaldos');
    }

    public function respaldoDescargarAction(): void
    {
        $fila = (new RespaldoModel())->buscar((int)($_GET['id'] ?? 0));
        $nombre = (string)($fila['archivo'] ?? '');
        $ruta = RespaldoService::directorio() . '/' . $nombre;
        if ($fila === null || !RespaldoService::nombreValido($nombre) || !is_file($ruta)) {
            $this->noEncontrado();
        }
        $this->bitacora('descargar_respaldo', 'respaldo', (int)$fila['idRespaldo'], $nombre);
        $mime = str_ends_with($nombre, '.zip') ? 'application/zip' : 'application/octet-stream';
        ArchivoService::enviar($ruta, $mime, $nombre, false, false);
    }

    // ---- Bitácora ------------------------------------------------------------------------

    public function bitacoraAction(): void
    {
        $modelo = new BitacoraModel();
        $q = Validador::limpiar($_GET['q'] ?? '');
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $porPagina = 30;

        $this->render('bitacora', [
            'items'     => $modelo->listar($q, $porPagina, ($pagina - 1) * $porPagina),
            'total'     => $modelo->contar($q),
            'q'         => $q,
            'pagina'    => $pagina,
            'porPagina' => $porPagina,
        ], 'Bitácora de actividad');
    }

    // ---- Internos ------------------------------------------------------------------------

    /** Carga el usuario del formulario; impide que el administrador se modifique a sí mismo. */
    private function usuarioObjetivo(UsuarioModel $modelo): array
    {
        $objetivo = $modelo->buscar((int)($_POST['id'] ?? 0));
        if ($objetivo === null) {
            $this->noEncontrado();
        }
        if ((int)$objetivo['idUsuario'] === $this->usuario->id()) {
            Sesion::flash('error', 'No puedes modificar tu propia cuenta desde aquí (para evitar quedarte sin acceso). Usa "Mi cuenta" para cambiar tu clave.');
            $this->redirigir('admin/usuarios');
        }
        return $objetivo;
    }
}
