<?php
/** @var array $items @var int $total @var string $q @var int $pagina @var int $porPagina @var bool $puedeGestionar */
?>
<div class="encabezado-pagina">
    <h1>Galería</h1>
    <div class="acciones">
        <?php if ($puedeGestionar): ?>
            <a class="btn" href="<?= e(url('repositorio/multimediaNuevo')) ?>">+ Agregar foto o video</a>
        <?php endif; ?>
        <a class="btn btn-claro" href="<?= e(url('repositorio/index')) ?>">Ver documentos</a>
    </div>
</div>
<p>Fotos y videos de la vida en la urbanización. Los videos se cargan solo cuando los reproduces, para ahorrar tus datos.</p>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta('repositorio/galeria') ?>
    <label class="solo-lectores" for="q">Buscar en la galería</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar en la galería…" maxlength="100">
    <button class="btn" type="submit">Buscar</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">No hay fotos ni videos<?= $q !== '' ? ' que coincidan con la búsqueda' : ' todavía' ?>.</p>
<?php else: ?>
    <ul class="galeria">
        <?php foreach ($items as $m): ?>
            <li class="galeria-item">
                <?php if ($m['tipoArchivo'] === 'Imagen'): ?>
                    <a data-sin-boost href="<?= e(url('repositorio/multimediaArchivo', ['id' => $m['idMultimedia']])) ?>">
                        <img src="<?= e(url('repositorio/multimediaArchivo', ['id' => $m['idMultimedia'], 'mini' => 1])) ?>"
                             alt="<?= e($m['titulo']) ?>" loading="lazy" decoding="async">
                    </a>
                <?php else: ?>
                    <video controls preload="none" playsinline aria-label="<?= e($m['titulo']) ?>">
                        <source src="<?= e(url('repositorio/multimediaArchivo', ['id' => $m['idMultimedia']])) ?>" type="<?= e($m['mime']) ?>">
                        Tu navegador no puede reproducir este video.
                    </video>
                <?php endif; ?>
                <div class="galeria-pie">
                    <strong><?= e($m['titulo']) ?></strong>
                    <?php if (!empty($m['descripcion'])): ?><span><?= e($m['descripcion']) ?></span><?php endif; ?>
                    <small><?= e(fecha($m['fechaCarga'])) ?> · <?= e(bytes_legibles((int)$m['tamano'])) ?></small>
                    <?php if ($puedeGestionar): ?>
                        <form method="post" action="<?= e(url('repositorio/multimediaEliminar')) ?>" class="form-en-linea"
                              data-confirmar="¿Eliminar este archivo de la galería?">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$m['idMultimedia'] ?>">
                            <button class="btn btn-alerta" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?= paginacion($total, $pagina, $porPagina, 'repositorio/galeria', array_filter(['q' => $q], 'strlen')) ?>
<?php endif; ?>
