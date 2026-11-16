<?php /** @var array $items @var int $total @var string $q @var int $pagina @var int $porPagina */ ?>
<p class="migas"><a href="<?= e(url('admin/index')) ?>">&larr; Administración</a></p>
<h1>Bitácora de actividad</h1>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta('admin/bitacora') ?>
    <label class="solo-lectores" for="q">Buscar en la bitácora</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Usuario, acción o detalle…" maxlength="100">
    <button class="btn" type="submit">Buscar</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">No hay registros.</p>
<?php else: ?>
    <p class="conteo"><?= (int)$total ?> registro<?= $total === 1 ? '' : 's' ?></p>
    <table class="tabla-responsive">
        <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($items as $b): ?>
            <tr>
                <td data-label="Fecha"><?= e(fecha($b['fecha'], true)) ?></td>
                <td data-label="Usuario"><?= e($b['usuario'] ?? 'Visitante') ?></td>
                <td data-label="Acción"><?= e($b['accion']) ?><?= $b['entidad'] ? ' · ' . e($b['entidad']) : '' ?></td>
                <td data-label="Detalle"><?= e($b['detalle'] ?? '') ?></td>
                <td data-label="IP"><?= e($b['ip'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= paginacion($total, $pagina, $porPagina, 'admin/bitacora', array_filter(['q' => $q], 'strlen')) ?>
<?php endif; ?>
