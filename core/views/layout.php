<?php
/** @var string $contenido  @var Usuario $usuario  @var array $flashes  @var ?string $tituloPagina */
$rutaActual = (string)($_GET['r'] ?? 'inicio/index');
$modulo = explode('/', $rutaActual)[0];

$enlaces = [
    ['inicio/index', 'Inicio', 'inicio'],
    ['historia/index', 'Historia', 'historia'],
    ['censo/estadisticas', 'Estadísticas', null],
    ['infraestructura/index', 'Infraestructura', 'infraestructura'],
    ['organizaciones/index', 'Organizaciones', 'organizaciones'],
    ['emprendimientos/index', 'Emprendimientos', 'emprendimientos'],
    ['noticias/index', 'Noticias', 'noticias'],
    ['repositorio/index', 'Documentos', 'repositorio'],
    ['repositorio/galeria', 'Galería', null],
    ['busqueda/index', 'Buscar', 'busqueda'],
];
$publicos = (array)config('publico', []);
$esActivo = static function (string $ruta) use ($rutaActual): bool {
    return $ruta === $rutaActual || ($ruta === 'inicio/index' && $rutaActual === '');
};
$nombreSitio = (string)config('app.nombre');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1B3B6F">
    <meta name="description" content="Sitio web comunitario de la <?= e($nombreSitio) ?>: historia, estadísticas, infraestructura, emprendimientos y documentos.">
    <title><?= $tituloPagina ? e($tituloPagina) . ' · ' : '' ?><?= e($nombreSitio) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
    <div class="cabecera-fila">
        <a class="marca" href="<?= e(url('inicio/index')) ?>">
            <span class="marca-nombre">Urb. José Antonio Anzoátegui</span>
        </a>
        <input type="checkbox" id="menu-toggle" class="menu-check" aria-label="Abrir o cerrar el menú">
        <label for="menu-toggle" class="menu-boton"><span>Menú</span></label>

        <nav class="menu" aria-label="Principal">
            <ul>
                <?php foreach ($enlaces as [$ruta, $texto, $mod]): ?>
                    <?php if ($mod !== null && !in_array($mod, $publicos, true) && $usuario->esVisitante()) continue; ?>
                    <li><a href="<?= e(url($ruta)) ?>"<?= $esActivo($ruta) ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a></li>
                <?php endforeach; ?>

                <?php if ($usuario->puede('censo.gestionar')): ?>
                    <li><a href="<?= e(url('censo/index')) ?>"<?= $esActivo('censo/index') ? ' aria-current="page"' : '' ?>>Censo</a></li>
                <?php endif; ?>
                <?php if ($usuario->puede('usuarios.gestionar')): ?>
                    <li><a href="<?= e(url('admin/index')) ?>"<?= $modulo === 'admin' ? ' aria-current="page"' : '' ?>>Administración</a></li>
                <?php endif; ?>
            </ul>

            <div class="menu-cuenta">
                <?php if ($usuario->esVisitante()): ?>
                    <a class="btn btn-claro" href="<?= e(url('auth/login')) ?>">Ingresar</a>
                    <a class="btn btn-secundario" href="<?= e(url('auth/registro')) ?>">Registrarme</a>
                <?php else: ?>
                    <a class="menu-usuario" href="<?= e(url('auth/cuenta')) ?>">
                        <?= e($usuario->nombre()) ?> <small>(<?= e($usuario->etiquetaRol()) ?>)</small>
                    </a>
                    <form method="post" action="<?= e(url('auth/salir')) ?>" class="form-en-linea">
                        <?= Csrf::campo() ?>
                        <button class="btn btn-claro" type="submit">Salir</button>
                    </form>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<main id="contenido" class="contenedor">
    <?php foreach ($flashes as $f): ?>
        <div class="aviso aviso-<?= e($f['tipo']) ?>" role="<?= $f['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($f['mensaje']) ?>
        </div>
    <?php endforeach; ?>

    <?= $contenido ?>
</main>

<footer class="pie">
    <p><strong><?= e($nombreSitio) ?></strong><br><?= e((string)config('app.ubicacion')) ?></p>
</footer>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
