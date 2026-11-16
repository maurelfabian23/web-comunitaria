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
        <?php foreach ($items as $seccion): ?>
            <section class="relato-seccion">
                <h2><?= e($seccion['titulo']) ?></h2>
                <?= parrafos($seccion['contenido']) ?>
                <?php if ($puedeGestionar): ?>
                    <p class="acciones-menores">
                        <a href="<?= e(url('historia/editar', ['id' => $seccion['idResena']])) ?>">Editar esta sección</a>
                    </p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
