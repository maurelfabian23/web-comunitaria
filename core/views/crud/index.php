<?php
/** @var array $def @var array $items @var string $q @var array $filtros @var int $pagina @var int $total @var int $porPagina @var bool $puedeGestionar */
$t = $def['tarjeta'];
$campos = $def['campos'];
?>
<div class="encabezado-pagina">
    <h1><?= e($def['plural']) ?></h1>
    <?php if ($puedeGestionar): ?>
        <div class="acciones">
            <a class="btn" href="<?= e(url($feature . '/nuevo')) ?>"><?= icono('mas') ?> <?= e($def['etiquetaNuevo']) ?></a>
            <?php foreach ($def['extras'] ?? [] as [$textoExtra, $rutaExtra, $paramsExtra]): ?>
                <a class="btn btn-claro" data-sin-boost href="<?= e(url($rutaExtra, $paramsExtra)) ?>"><?= icono('descargar') ?> <?= e($textoExtra) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta($feature . '/index') ?>
    <label class="solo-lectores" for="q">Buscar</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar…" maxlength="100">
    <?php foreach ($def['filtros'] ?? [] as $campoFiltro): ?>
        <label class="solo-lectores" for="f_<?= e($campoFiltro) ?>"><?= e($campos[$campoFiltro]['etiqueta']) ?></label>
        <select id="f_<?= e($campoFiltro) ?>" name="<?= e($campoFiltro) ?>">
            <option value=""><?= e($campos[$campoFiltro]['etiqueta']) ?>: todos</option>
            <?php foreach ($campos[$campoFiltro]['opciones'] as $clave => $texto): ?>
                <option value="<?= e($clave) ?>"<?= (($filtros[$campoFiltro] ?? '') === (string)$clave) ? ' selected' : '' ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endforeach; ?>
    <button class="btn" type="submit"><?= icono('buscar') ?> Buscar</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">No hay registros<?= ($q !== '' || $filtros) ? ' que coincidan con la búsqueda' : ' todavía' ?>.</p>
<?php else: ?>
    <p class="conteo"><?= (int)$total ?> resultado<?= $total === 1 ? '' : 's' ?></p>
    <ul class="tarjetas">
        <?php foreach ($items as $item):
            // Franja de color de la tarjeta según un campo (p. ej. el estado): ok / info / alerta
            $acento = '';
            if (!empty($def['acento'])) {
                $acento = $def['acento']['mapa'][$item[$def['acento']['campo']] ?? ''] ?? '';
            } ?>
            <li class="tarjeta<?= $acento !== '' ? ' tarjeta--' . e($acento) : '' ?>">
                <a href="<?= e(url($feature . '/ver', ['id' => $item[$def['pk']]])) ?>">
                    <h2><?= e($item[$t['titulo']]) ?></h2>
                    <?php if (!empty($t['insignias'])): ?>
                        <p class="insignias">
                            <?php foreach ($t['insignias'] as $campoInsignia):
                                $v = $item[$campoInsignia] ?? '';
                                if ($v === '' || $v === null) continue; ?>
                                <span class="insignia"><?= e($campos[$campoInsignia]['opciones'][$v] ?? $v) ?></span>
                            <?php endforeach; ?>
                        </p>
                    <?php endif; ?>
                    <?php foreach ($t['lineas'] ?? [] as $campoLinea):
                        if (empty($item[$campoLinea])) continue; ?>
                        <p class="tarjeta-linea"><strong><?= e($campos[$campoLinea]['etiqueta']) ?>:</strong> <?= e($item[$campoLinea]) ?></p>
                    <?php endforeach; ?>
                    <?php if (!empty($t['extracto']) && !empty($item[$t['extracto']])): ?>
                        <p class="tarjeta-extracto"><?= e(texto_corto($item[$t['extracto']], 140)) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($def['fecha']) && !empty($item[$def['fecha']])): ?>
                        <p class="tarjeta-fecha"><?= e(fecha($item[$def['fecha']])) ?></p>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <?= paginacion($total, $pagina, $porPagina, $feature . '/index', array_filter(['q' => $q] + $filtros, 'strlen')) ?>
<?php endif; ?>
