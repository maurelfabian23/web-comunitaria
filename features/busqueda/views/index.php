<?php /** @var string $q @var array $grupos @var int $total */ ?>
<h1>Buscar</h1>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta('busqueda/index') ?>
    <label class="solo-lectores" for="q">Buscar en el sitio</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Escribe al menos 2 letras…" maxlength="100" required minlength="2" autofocus>
    <button class="btn" type="submit">Buscar</button>
</form>

<?php if ($q === ''): ?>
    <p>Busca por nombre de un negocio, un documento, una noticia, un lugar de la urbanización…</p>
<?php elseif (mb_strlen($q) < 2): ?>
    <p class="vacio">Escribe al menos 2 letras para buscar.</p>
<?php elseif ($total === 0): ?>
    <p class="vacio">No encontramos resultados para «<?= e($q) ?>». Prueba con otra palabra.</p>
<?php else: ?>
    <p class="conteo"><?= (int)$total ?> resultado<?= $total === 1 ? '' : 's' ?> para «<?= e($q) ?>»</p>
    <?php foreach ($grupos as $g): ?>
        <section class="panel-datos">
            <h2><?= e($g['titulo']) ?></h2>
            <ul class="resultados">
                <?php foreach ($g['items'] as $it): ?>
                    <li>
                        <a href="<?= e($it['url']) ?>"<?= strpos($it['url'], 'documentoArchivo') !== false ? ' data-sin-boost' : '' ?>><strong><?= e($it['titulo']) ?></strong></a>
                        <?php if ($it['extracto'] !== ''): ?><span><?= e($it['extracto']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
