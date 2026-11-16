<?php
/**
 * Instalador de una sola vez (pensado para hosting compartido sin consola).
 *
 *  1. Crea las tablas si no existen (database/schema.sql).
 *  2. Opcionalmente carga la reseña histórica de ejemplo (database/seed.sql).
 *  3. Crea la primera cuenta de Administrador.
 *  4. Intenta borrarse a sí mismo al terminar. Si no puede, BÓRRELO manualmente.
 *
 * Antes: copie config/config.sample.php como config/config.local.php con los datos de la base de datos.
 */
define('ROOT', __DIR__);
require ROOT . '/core/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
Sesion::iniciar();

function instalador_pagina(string $titulo, string $cuerpo, int $codigo = 200): void
{
    http_response_code($codigo);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>Instalación · ' . e($titulo) . '</title>'
        . '<link rel="stylesheet" href="' . e(asset('css/main.css')) . '"></head><body><main class="contenedor">'
        . '<h1>' . e($titulo) . '</h1>' . $cuerpo . '</main></body></html>';
    exit;
}

// ---- 1. Conexión ------------------------------------------------------------------------
try {
    $pdo = Database::getInstance()->conexion();
} catch (Throwable $e) {
    instalador_pagina('No hay conexión con la base de datos',
        '<div class="aviso aviso-error">No se pudo conectar. Copie <strong>config/config.sample.php</strong> como '
        . '<strong>config/config.local.php</strong>, complete el nombre de la base de datos, el usuario y la clave que creó en su hosting, '
        . 'y recargue esta página.</div>', 500);
}

$hayTablas = (bool)$pdo->query("SHOW TABLES LIKE 'usuarios'")->fetchColumn();
$hayAdmin = $hayTablas && (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'Administrador'")->fetchColumn() > 0;
if ($hayAdmin) {
    instalador_pagina('El sistema ya está instalado',
        '<p>Ya existe un administrador. <strong>Elimine el archivo install.php</strong> del servidor.</p>'
        . '<p><a class="btn" href="' . e(url('inicio/index')) . '">Ir al sitio</a></p>', 403);
}

// ---- 2. Formulario -------------------------------------------------------------------------
$claveInstalacion = (string)config('app.clave_instalacion', '');
$campos = [
    'nombre' => ['etiqueta' => 'Nombre y apellido', 'tipo' => 'text', 'requerido' => true, 'max' => 100],
    'cedula' => ['etiqueta' => 'Cédula de identidad', 'tipo' => 'text', 'requerido' => true, 'max' => 15],
    'correo' => ['etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'requerido' => true, 'max' => 100],
    'clave'  => ['etiqueta' => 'Clave', 'tipo' => 'password', 'requerido' => true, 'max' => 72, 'autocomplete' => 'new-password',
                 'ayuda' => 'Mínimo ' . (int)config('seguridad.clave_min', 8) . ' caracteres.'],
    'clave2' => ['etiqueta' => 'Repite la clave', 'tipo' => 'password', 'requerido' => true, 'max' => 72, 'autocomplete' => 'new-password'],
    'preguntaSeguridad' => ['etiqueta' => 'Pregunta de seguridad', 'tipo' => 'select', 'requerido' => true,
                            'opciones' => array_combine(AuthService::PREGUNTAS, AuthService::PREGUNTAS)],
    'respuestaSeguridad' => ['etiqueta' => 'Respuesta de seguridad', 'tipo' => 'text', 'requerido' => true, 'max' => 100],
];
if ($claveInstalacion !== '') {
    $campos = ['claveInstalacion' => ['etiqueta' => 'Clave de instalación (definida en config.local.php)', 'tipo' => 'password', 'requerido' => true, 'max' => 100]] + $campos;
}

$valores = [];
$errores = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $valores = $_POST;
    unset($valores['clave'], $valores['clave2'], $valores['claveInstalacion']);

    if (!Csrf::validar()) {
        $errores['nombre'] = 'El formulario expiró. Inténtalo de nuevo.';
    } elseif ($claveInstalacion !== '' && !hash_equals($claveInstalacion, (string)($_POST['claveInstalacion'] ?? ''))) {
        $errores['claveInstalacion'] = 'La clave de instalación no es correcta.';
    } else {
        try {
            if (!$hayTablas) {
                instalador_sql($pdo, ROOT . '/database/schema.sql');
            }

            $auth = new AuthService();
            $resultado = $auth->registrar($_POST);
            if (!$resultado['ok']) {
                $errores = $resultado['errores'];
            } else {
                $id = (int)$resultado['id'];
                (new UsuarioModel())->actualizar($id, ['rol' => 'Administrador']);
                (new BitacoraModel())->registrar($id, 'instalacion', 'usuarios', $id, 'Primer administrador');
                RespaldoService::guardarEstado(['ok' => time(), 'intento' => time()]);

                // Datos de ejemplo: solo si el usuario los pidió y las tablas están vacías (nunca duplica).
                $avisoEjemplo = '';
                if (!empty($_POST['ejemplo']) && (int)$pdo->query('SELECT COUNT(*) FROM resena_historica')->fetchColumn() === 0) {
                    try {
                        instalador_sql($pdo, ROOT . '/database/seed.sql');
                    } catch (Throwable $e) {
                        error_log('Instalación (datos de ejemplo): ' . $e->getMessage());
                        $avisoEjemplo = '<div class="aviso aviso-alerta">No se pudieron cargar los datos de ejemplo; puedes cargarlos luego desde el sitio.</div>';
                    }
                }

                $borrado = @unlink(__FILE__);
                instalador_pagina('¡Instalación completada!',
                    '<div class="aviso aviso-exito">El sistema quedó listo y tu cuenta de administrador fue creada.</div>'
                    . $avisoEjemplo
                    . ($borrado
                        ? '<p>El instalador se eliminó automáticamente.</p>'
                        : '<div class="aviso aviso-alerta"><strong>Importante:</strong> no se pudo borrar install.php. Elimínalo manualmente desde el administrador de archivos.</div>')
                    . '<p><a class="btn" href="' . e(url('auth/login')) . '">Ingresar al sistema</a></p>');
            }
        } catch (Throwable $e) {
            error_log('Instalación: ' . $e->getMessage());
            $errores['nombre'] = 'Ocurrió un error durante la instalación. Revisa el registro de errores del servidor.';
        }
    }
}

ob_start();
?>
<p>Este asistente prepara la base de datos y crea la <strong>primera cuenta de administrador</strong>.</p>
<?php if (!$hayTablas): ?><div class="aviso aviso-info">Se crearán las tablas del sistema en la base de datos configurada.</div><?php endif; ?>
<?php if ($errores): ?><div class="aviso aviso-error" role="alert">Revisa los campos marcados.</div><?php endif; ?>

<form method="post" class="formulario">
    <?= Csrf::campo() ?>
    <?php include ROOT . '/core/views/crud/_campos.php'; ?>
    <div class="campo campo-casilla">
        <input id="ejemplo" name="ejemplo" type="checkbox" value="1" <?= (!$valores || !empty($valores['ejemplo'])) ? 'checked' : '' ?>>
        <label for="ejemplo">Cargar la reseña histórica y los datos iniciales de ejemplo</label>
    </div>
    <button class="btn btn-bloque" type="submit">Instalar</button>
</form>
<?php
instalador_pagina('Instalación del sistema', (string)ob_get_clean());

/** Ejecuta un archivo .sql sentencia por sentencia. */
function instalador_sql(PDO $pdo, string $archivo): void
{
    $lineas = array_filter(
        preg_split('/\R/', (string)file_get_contents($archivo)) ?: [],
        static fn($l) => !str_starts_with(trim($l), '--')
    );
    foreach (preg_split('/;\s*[\r\n]+/', implode("\n", $lineas)) ?: [] as $sentencia) {
        if (trim($sentencia) !== '') {
            $pdo->exec($sentencia);
        }
    }
}
