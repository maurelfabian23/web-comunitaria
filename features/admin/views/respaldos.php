<?php
/** @var array $items @var ?int $proximo @var bool $vencido @var int $dias @var bool $zip */
?>
<p class="migas"><a href="<?= e(url('admin/index')) ?>">&larr; Administración</a></p>
<h1>Respaldos</h1>

<p>
    Cada respaldo contiene toda la base de datos<?= $zip ? ' y los archivos subidos (documentos y galería)' : '' ?>.
    <?= $dias > 0
        ? 'El sistema crea uno automáticamente cada ' . $dias . ' días' . ($proximo ? ' (próximo: ' . e(date('d/m/Y', $proximo)) . ')' : '') . '.'
        : 'El respaldo automático está desactivado.' ?>
</p>

<?php if ($vencido): ?>
    <div class="aviso aviso-alerta">El respaldo automático está vencido. Crea uno manual ahora.</div>
<?php endif; ?>

<div class="aviso aviso-info">
    <strong>Recomendación:</strong> descarga los respaldos con regularidad y guárdalos en otro lugar (tu computadora, un pendrive, la nube).
    Un respaldo que solo vive en este mismo servidor se perdería junto con él.
</div>

<form method="post" action="<?= e(url('admin/respaldoCrear')) ?>" class="form-en-linea">
    <?= Csrf::campo() ?>
    <button class="btn btn-secundario" type="submit">Crear respaldo ahora</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">Todavía no hay respaldos.</p>
<?php else: ?>
    <table class="tabla-responsive">
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Estado</th><th>Tamaño</th><th><span class="solo-lectores">Descargar</span></th></tr></thead>
        <tbody>
        <?php foreach ($items as $r): ?>
            <tr>
                <td data-label="Fecha"><?= e(fecha($r['fecha'], true)) ?></td>
                <td data-label="Tipo"><?= e($r['tipoRespaldo'] === 'Manual' ? 'Manual' : 'Automático') ?></td>
                <td data-label="Estado">
                    <?php if ($r['estado'] === 'Exitoso'): ?>
                        <span class="insignia insignia-ok">Exitoso</span>
                    <?php else: ?>
                        <span class="insignia insignia-alerta">Fallido</span>
                    <?php endif; ?>
                </td>
                <td data-label="Tamaño"><?= $r['estado'] === 'Exitoso' ? e(bytes_legibles((int)$r['tamano'])) : '—' ?></td>
                <td class="celda-acciones">
                    <?php if ($r['disponible']): ?>
                        <a class="btn btn-claro" data-sin-boost href="<?= e(url('admin/respaldoDescargar', ['id' => $r['idRespaldo']])) ?>">Descargar</a>
                    <?php elseif ($r['estado'] === 'Exitoso'): ?>
                        <small>Archivo ya eliminado</small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
