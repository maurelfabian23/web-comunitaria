<?php
/** @var string $contenido  @var Usuario $usuario  @var array $flashes  @var ?string $tituloPagina */
$rutaActual = (string)($_GET['r'] ?? 'inicio/index');
$modulo = explode('/', $rutaActual)[0];
$publicos = (array)config('publico', []);
$nombreSitio = (string)config('app.nombre');

// Un enlace se muestra si su módulo es público o si hay sesión iniciada.
$visible = static function (?string $mod) use ($publicos, $usuario): bool {
    return $mod === null || in_array($mod, $publicos, true) || !$usuario->esVisitante();
};
$activo = static function (string $ruta) use ($rutaActual): bool {
    return $ruta === $rutaActual || ($ruta === 'inicio/index' && $rutaActual === '');
};

// [ruta, texto, módulo requerido]
$principales = [
    ['inicio/index', 'Inicio', 'inicio'],
];
$comunidad = [
    ['historia/index', 'Historia', 'historia'],
    ['infraestructura/index', 'Infraestructura', 'infraestructura'],
    ['organizaciones/index', 'Organizaciones', 'organizaciones'],
    ['emprendimientos/index', 'Emprendimientos', 'emprendimientos'],
];
$resto = [
    ['censo/estadisticas', 'Estadísticas', null],
    ['noticias/index', 'Noticias', 'noticias'],
    ['repositorio/index', 'Documentos', 'repositorio'],
    ['repositorio/galeria', 'Galería', 'repositorio'],
    ['busqueda/index', 'Buscar', 'busqueda'],
];
$comunidad = array_values(array_filter($comunidad, static fn($e) => $visible($e[2])));
$grupoActivo = false;
foreach ($comunidad as $e) {
    $grupoActivo = $grupoActivo || $activo($e[0]);
}

$enlace = static function (array $e) use ($activo): string {
    return '<li><a href="' . e(url($e[0])) . '"' . ($activo($e[0]) ? ' aria-current="page"' : '') . '>' . e($e[1]) . '</a></li>';
};

/** Bloque de cuenta (se dibuja dos veces: arriba en escritorio y dentro del menú en móvil). */
$cuenta = static function (string $variante) use ($usuario): void { ?>
    <div class="cuenta cuenta--<?= e($variante) ?>">
        <?php if ($usuario->esVisitante()): ?>
            <a class="btn btn-claro" href="<?= e(url('auth/login')) ?>">Ingresar</a>
            <a class="btn btn-secundario" href="<?= e(url('auth/registro')) ?>">Registrarme</a>
        <?php else: ?>
            <a class="cuenta-usuario" href="<?= e(url('auth/cuenta')) ?>">
                <span class="cuenta-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(trim($usuario->nombre()), 0, 1))) ?></span>
                <span class="cuenta-datos"><span class="cuenta-nombre"><?= e($usuario->nombre()) ?></span><span class="cuenta-rol"><?= e($usuario->etiquetaRol()) ?></span></span>
            </a>
            <form method="post" action="<?= e(url('auth/salir')) ?>" class="form-en-linea">
                <?= Csrf::campo() ?>
                <button class="btn btn-claro" type="submit">Salir</button>
            </form>
        <?php endif; ?>
    </div>
<?php };
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1B3B6F">
    <meta name="description" content="Sitio web comunitario de la <?= e($nombreSitio) ?>: historia, estadísticas, infraestructura, emprendimientos y documentos.">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
    <title><?= $tituloPagina ? e($tituloPagina) . ' · ' : '' ?><?= e($nombreSitio) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <?php /* Los scripts viven en <head>: la navegación sin recarga reemplaza el <body> y no debe tocarlos.
             app.js va primero: su confirmación de formularios debe correr antes que la de navegacion.js. */ ?>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
    <script src="<?= e(asset('js/navegacion.js')) ?>" defer></script>
</head>
<body>
<div id="anuncio" class="solo-lectores" role="status" aria-live="polite" aria-atomic="true"></div>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
    <input type="checkbox" id="menu-toggle" class="menu-check" aria-label="Abrir o cerrar el menú">

    <div class="cabecera-tope">
        <div class="fila">
            <a class="marca" href="<?= e(url('inicio/index')) ?>">
                <img class="marca-logo" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="48" height="48">
                <span class="marca-texto">
                    <strong>Urb. José Antonio Anzoátegui</strong>
                    <small>Barcelona, Estado Anzoátegui</small>
                </span>
            </a>
            <?php $cuenta('tope'); ?>
            <label for="menu-toggle" class="menu-boton"><?= icono('menu') ?><span>Menú</span></label>
        </div>
    </div>

    <nav class="menu" aria-label="Principal">
        <div class="fila">
            <ul>
                <?php foreach ($principales as $e) { if ($visible($e[2])) echo $enlace($e); } ?>

                <?php if ($comunidad): ?>
                    <li class="grupo<?= $grupoActivo ? ' grupo--activo' : '' ?>">
                        <span class="grupo-titulo">Comunidad</span>
                        <button type="button" class="grupo-boton" aria-haspopup="true">Comunidad <?= icono('chevron', '', 16) ?></button>
                        <ul class="submenu">
                            <?php foreach ($comunidad as $e) echo $enlace($e); ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php foreach ($resto as $e) { if ($visible($e[2])) echo $enlace($e); } ?>

                <?php if ($usuario->puede('censo.gestionar')): ?>
                    <li><a href="<?= e(url('censo/index')) ?>"<?= $modulo === 'censo' && $rutaActual !== 'censo/estadisticas' ? ' aria-current="page"' : '' ?>>Censo</a></li>
                <?php endif; ?>
                <?php if ($usuario->puede('usuarios.gestionar')): ?>
                    <li><a href="<?= e(url('admin/index')) ?>"<?= $modulo === 'admin' ? ' aria-current="page"' : '' ?>>Administración</a></li>
                <?php endif; ?>
            </ul>
            <?php $cuenta('menu'); ?>
        </div>
    </nav>
</header>

<main id="contenido" class="contenedor" tabindex="-1">
    <?php foreach ($flashes as $f): ?>
        <div class="aviso aviso-<?= e($f['tipo']) ?>" role="<?= $f['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($f['mensaje']) ?>
        </div>
    <?php endforeach; ?>

    <?= $contenido ?>
</main>

<footer class="pie">
    <div class="fila pie-fila">
        <div class="pie-identidad">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="44" height="44">
            <div>
                <p><strong><?= e($nombreSitio) ?></strong></p>
                <p><?= e((string)config('app.ubicacion')) ?></p>
            </div>
        </div>
        <div>
            <h2>Enlaces</h2>
            <ul>
                <li><a href="<?= e(url('inicio/index')) ?>">Inicio</a></li>
                <li><a href="<?= e(url('censo/estadisticas')) ?>">Estadísticas de la comunidad</a></li>
                <?php if ($visible('busqueda')): ?><li><a href="<?= e(url('busqueda/index')) ?>">Buscar en el sitio</a></li><?php endif; ?>
                <?php if ($usuario->esVisitante()): ?><li><a href="<?= e(url('auth/registro')) ?>">Crear una cuenta</a></li><?php endif; ?>
            </ul>
        </div>
        <div>
            <h2>Proyecto</h2>
            <p>Proyecto socio integrador de la Universidad Politécnica Territorial «José Antonio Anzoátegui».</p>
        </div>
    </div>
    <div class="pie-base"><div class="fila">Memoria y datos de la comunidad, a salvo y al alcance de todos.</div></div>
</footer>
</body>
</html>
