<?php
/** @var array $items @var int $total @var string $q @var string $tipo @var array $tipos @var int $pagina @var int $porPagina @var bool $puedeGestionar */
?>
<div class="encabezado-pagina">
    <h1>Documentos</h1>
    <div class="acciones">
        <?php if ($puedeGestionar): ?>
            <a class="btn" href="<?= e(url('repositorio/documentoNuevo')) ?>">+ Subir documento</a>
        <?php endif; ?>
        <a class="btn btn-claro" href="<?= e(url('repositorio/galeria')) ?>">Ver galería</a>
    </div>
</div>
<p>Actas, comunicados e informes de la comunidad.</p>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta('repositorio/index') ?>
    <label class="solo-lectores" for="q">Buscar documentos</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar documentos…" maxlength="100">
    <label class="solo-lectores" for="tipoDocumento">Tipo</label>
    <select id="tipoDocumento" name="tipoDocumento">
        <option value="">Todos los tipos</option>
        <?php foreach ($tipos as $clave => $texto): ?>
            <option value="<?= e($clave) ?>"<?= $tipo === $clave ? ' selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Buscar</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">No hay documentos<?= ($q !== '' || $tipo !== '') ? ' que coincidan con la búsqueda' : ' todavía' ?>.</p>
<?php else: ?>
    <p class="conteo"><?= (int)$total ?> documento<?= $total === 1 ? '' : 's' ?></p>
    <ul class="tarjetas">
        <?php foreach ($items as $d):
            $verEnLinea = in_array($d['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true); ?>
            <li class="tarjeta tarjeta-fija">
                <h2><?= e($d['titulo']) ?></h2>
                <p class="insignias">
                    <span class="insignia"><?= e($d['tipoDocumento']) ?></span>
                    <?php if ((int)$d['publico'] !== 1): ?><span class="insignia insignia-alerta">Solo registrados</span><?php endif; ?>
                </p>
                <?php if (!empty($d['descripcion'])): ?><p class="tarjeta-extracto"><?= e($d['descripcion']) ?></p><?php endif; ?>
                <p class="tarjeta-fecha"><?= e(fecha($d['fechaCarga'])) ?> · <?= e(strtoupper(pathinfo($d['nombreOriginal'], PATHINFO_EXTENSION))) ?> · <?= e(bytes_legibles((int)$d['tamano'])) ?></p>
                <div class="acciones">
                    <?php if ($verEnLinea): ?>
                        <a class="btn" data-sin-boost href="<?= e(url('repositorio/documentoArchivo', ['id' => $d['idDocumento']])) ?>">Ver</a>
                    <?php endif; ?>
                    <a class="btn btn-claro" data-sin-boost href="<?= e(url('repositorio/documentoArchivo', ['id' => $d['idDocumento'], 'descargar' => 1])) ?>">Descargar</a>
                    <?php if ($puedeGestionar): ?>
                        <form method="post" action="<?= e(url('repositorio/documentoEliminar')) ?>" class="form-en-linea"
                              data-confirmar="¿Eliminar este documento? Esta acción no se puede deshacer.">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$d['idDocumento'] ?>">
                            <button class="btn btn-alerta" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?= paginacion($total, $pagina, $porPagina, 'repositorio/index', array_filter(['q' => $q, 'tipoDocumento' => $tipo], 'strlen')) ?>
<?php endif; ?>
