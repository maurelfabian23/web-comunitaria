<?php
/**
 * Funciones auxiliares globales (vistas y controladores).
 */

/** Lee un valor de configuración con notación de puntos: config('db.host'). */
function config(string $clave, $defecto = null)
{
    static $cfg = null;
    if ($cfg === null) {
        // Se carga en una función anónima para que las variables de config.php no pisen las de esta función.
        $cfg = (static function (): array {
            return require ROOT . '/config/config.php';
        })();
    }
    $valor = $cfg;
    foreach (explode('.', $clave) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $defecto;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

/** Escapa texto para HTML (usar SIEMPRE al imprimir datos en las vistas). */
function e($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $cfg = (string)config('app.url_base', '');
        if ($cfg !== '') {
            $base = rtrim($cfg, '/');
        } else {
            $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $base = ($dir === '/' || $dir === '.' || $dir === '\\') ? '' : rtrim($dir, '/');
        }
    }
    return $base;
}

/** Construye la URL de una ruta: url('censo/ver', ['id' => 3]). */
function url(string $ruta = 'inicio/index', array $params = []): string
{
    $consulta = http_build_query(['r' => $ruta] + $params);
    return base_url() . '/index.php?' . str_replace('%2F', '/', $consulta);
}

/** URL de un recurso estático, con versión para evitar caché obsoleta. */
function asset(string $ruta): string
{
    $archivo = ROOT . '/assets/' . $ruta;
    $version = is_file($archivo) ? filemtime($archivo) : 1;
    return base_url() . '/assets/' . $ruta . '?v=' . $version;
}

function ip_cliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Formatea una fecha de MySQL como dd/mm/aaaa (o con hora). */
function fecha($valor, bool $conHora = false): string
{
    if (!$valor) {
        return '';
    }
    $t = strtotime((string)$valor);
    return $t === false ? '' : date($conHora ? 'd/m/Y H:i' : 'd/m/Y', $t);
}

function texto_corto(?string $texto, int $max = 140): string
{
    $texto = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$texto)));
    if (mb_strlen($texto) <= $max) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $max - 1)) . '…';
}

/** Convierte texto plano en párrafos HTML seguros (líneas en blanco separan párrafos). */
function parrafos(?string $texto): string
{
    $salida = '';
    foreach (preg_split('/\R{2,}/u', trim((string)$texto)) ?: [] as $parrafo) {
        if (trim($parrafo) !== '') {
            $salida .= '<p>' . nl2br(e(trim($parrafo))) . '</p>';
        }
    }
    return $salida;
}

function bytes_legibles(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    }
    return $bytes . ' B';
}

/** Controles de paginación accesibles. */
function paginacion(int $total, int $pagina, int $porPagina, string $ruta, array $params = []): string
{
    $paginas = (int)ceil($total / max(1, $porPagina));
    if ($paginas <= 1) {
        return '';
    }
    $html = '<nav class="paginacion" aria-label="Paginación">';
    if ($pagina > 1) {
        $html .= '<a class="btn btn-claro" rel="prev" href="' . e(url($ruta, $params + ['p' => $pagina - 1])) . '">&larr; Anterior</a>';
    }
    $html .= '<span class="paginacion-info">Página ' . $pagina . ' de ' . $paginas . '</span>';
    if ($pagina < $paginas) {
        $html .= '<a class="btn btn-claro" rel="next" href="' . e(url($ruta, $params + ['p' => $pagina + 1])) . '">Siguiente &rarr;</a>';
    }
    return $html . '</nav>';
}

/** Icono del sprite assets/img/iconos.svg (decorativo: lleva aria-hidden). */
function icono(string $nombre, string $clase = '', int $tam = 20): string
{
    return '<svg class="ico' . ($clase !== '' ? ' ' . e($clase) : '') . '" width="' . $tam . '" height="' . $tam
        . '" aria-hidden="true" focusable="false"><use href="' . e(asset('img/iconos.svg')) . '#' . e($nombre) . '"/></svg>';
}

/** Campo oculto "r" para formularios GET (la ruta viaja en la query string). */
function campo_ruta(string $ruta): string
{
    return '<input type="hidden" name="r" value="' . e($ruta) . '">';
}

/**
 * Frase legible para una fila de la bitácora, en HTML ya escapado.
 * Ej.: «<strong>Ana</strong> creó noticia «Jornada de limpieza»».
 */
function bitacora_frase(array $fila): string
{
    static $verbos = [
        'crear' => 'creó', 'editar' => 'editó', 'eliminar' => 'eliminó', 'exportar' => 'exportó',
        'registro' => 'se registró', 'instalacion' => 'instaló el sistema', 'login' => 'inició sesión',
        'login_fallido' => 'intento de ingreso fallido', 'clave_cambiada' => 'cambió su clave',
        'clave_restablecida' => 'recuperó su clave', 'restablecer_clave' => 'restableció la clave de',
        'cambiar_rol' => 'cambió el perfil de', 'activar' => 'activó la cuenta de',
        'desactivar' => 'desactivó la cuenta de', 'respaldo' => 'generó un respaldo',
        'descargar_respaldo' => 'descargó el respaldo',
    ];
    static $entidades = [
        'historia' => 'reseña histórica', 'censo' => 'familia del censo', 'censo_persona' => 'persona del censo',
        'infraestructura' => 'obra de infraestructura', 'emprendimientos' => 'emprendimiento',
        'organizaciones' => 'organización', 'noticias' => 'noticia', 'documento' => 'documento',
        'multimedia' => 'foto o video', 'usuarios' => 'usuario',
    ];
    // Acciones cuyo verbo ya nombra el objeto: no se repite la entidad.
    static $sinEntidad = ['registro', 'instalacion', 'login', 'login_fallido', 'clave_cambiada', 'clave_restablecida',
        'restablecer_clave', 'cambiar_rol', 'activar', 'desactivar', 'respaldo', 'descargar_respaldo'];

    $accion = (string)($fila['accion'] ?? '');
    $entidad = (string)($fila['entidad'] ?? '');
    $detalle = trim((string)($fila['detalle'] ?? ''));
    $quien = $fila['usuario'] ?? (str_starts_with($accion, 'respaldo') ? 'Sistema' : 'Visitante');

    $texto = '<strong>' . e($quien) . '</strong> ' . e($verbos[$accion] ?? str_replace('_', ' ', $accion));
    if ($entidad !== '' && !in_array($accion, $sinEntidad, true)) {
        $texto .= ' ' . e($entidades[$entidad] ?? $entidad);
    }
    if ($detalle !== '') {
        $texto .= ' «' . e(texto_corto($detalle, 70)) . '»';
    }
    return $texto;
}
