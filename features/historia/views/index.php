<?php /** @var array $def @var array $items @var bool $puedeGestionar */ ?>
<div class="encabezado-pagina">
    <h1>Reseña histórica</h1>
    <?php if ($puedeGestionar): ?>
        <a class="btn" href="<?= e(url('historia/nuevo')) ?>">+ <?= e($def['etiquetaNuevo']) ?></a>
    <?php endif; ?>
</div>

<?php if (!$items): ?>
    <p class="vacio">La reseña histórica todavía no ha sido cargada.</p>
<?php else: ?>
    <div class="relato">
        <?php foreach ($items as $n => $seccion): ?>
            <section class="relato-seccion<?= !empty($seccion['imagen']) ? ' relato-seccion--figura' : '' ?>">
                <h2><?= e($seccion['titulo']) ?></h2>
                <?php if (!empty($seccion['imagen'])):
                    // Archivos fijos en assets/img/historia/: <base>-800.jpg y, si existe, <base>-1200.jpg.
                    $base = preg_replace('/[^a-z0-9_-]/i', '', (string)$seccion['imagen']);
                    $chica = 'img/historia/' . $base . '-800.jpg';
                    $grande = 'img/historia/' . $base . '-1200.jpg';
                    $medidas = is_file(ROOT . '/assets/' . $chica) ? getimagesize(ROOT . '/assets/' . $chica) : false;
                    if ($medidas): ?>
                    <figure class="relato-figura">
                        <img src="<?= e(asset($chica)) ?>"
                             <?php if (is_file(ROOT . '/assets/' . $grande)): ?>srcset="<?= e(asset($chica)) ?> 800w, <?= e(asset($grande)) ?> 1200w" sizes="(min-width: 860px) 380px, 100vw"<?php endif; ?>
                             width="<?= (int)$medidas[0] ?>" height="<?= (int)$medidas[1] ?>"
                             alt="<?= e($seccion['imagenAlt'] ?? '') ?>"
                             decoding="async"<?= $n > 0 ? ' loading="lazy"' : '' ?>>
                        <?php if (!empty($seccion['imagenPie'])): ?><figcaption><?= e($seccion['imagenPie']) ?></figcaption><?php endif; ?>
                    </figure>
                <?php endif; endif; ?>
                <div class="relato-texto">
                    <?= parrafos($seccion['contenido']) ?>
                </div>
                <?php if ($puedeGestionar): ?>
                    <p class="acciones-menores">
                        <a href="<?= e(url('historia/editar', ['id' => $seccion['idResena']])) ?>">Editar esta sección</a>
                    </p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
