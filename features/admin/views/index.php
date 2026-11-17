<?php
/** @var array $porRol @var array $roles @var int $familias @var int $documentos @var ?array $ultimoRespaldo @var ?array $ultimoIntento @var bool $vencido @var array $actividad */
$totalUsuarios = array_sum($porRol);
$fallo = $ultimoIntento && $ultimoIntento['estado'] === 'Fallido';
?>
<h1>Administración</h1>

<?php if (!$ultimoRespaldo): ?>
    <div class="aviso aviso-alerta">Todavía no hay ningún respaldo. <a href="<?= e(url('admin/respaldos')) ?>">Crea el primero ahora.</a></div>
<?php elseif ($vencido || $fallo): ?>
    <div class="aviso aviso-alerta">
        <?= $fallo ? 'El último intento de respaldo falló.' : 'El respaldo semanal está vencido.' ?>
        <a href="<?= e(url('admin/respaldos')) ?>">Revisar respaldos</a>
    </div>
<?php endif; ?>

<ul class="cifras cifras--3">
    <li class="cifra"><span class="cifra-ico"><?= icono('usuario', '', 26) ?></span><div><span class="cifra-numero"><?= (int)$totalUsuarios ?></span><span class="cifra-texto">usuarios registrados</span></div></li>
    <li class="cifra"><span class="cifra-ico"><?= icono('casa', '', 26) ?></span><div><span class="cifra-numero"><?= $familias ?></span><span class="cifra-texto">familias en el censo</span></div></li>
    <li class="cifra"><span class="cifra-ico"><?= icono('documento', '', 26) ?></span><div><span class="cifra-numero"><?= $documentos ?></span><span class="cifra-texto">documentos</span></div></li>
</ul>

<ul class="accesos accesos--3">
    <li><a class="acceso" href="<?= e(url('admin/usuarios')) ?>"><span class="acceso-ico"><?= icono('personas', '', 26) ?></span><span class="acceso-texto"><strong>Usuarios y perfiles</strong><span>Asignar voceros, activar o desactivar cuentas, restablecer claves.</span></span></a></li>
    <li><a class="acceso" href="<?= e(url('admin/respaldos')) ?>"><span class="acceso-ico"><?= icono('respaldo', '', 26) ?></span><span class="acceso-texto"><strong>Respaldos</strong><span>
        <?= $ultimoRespaldo ? 'Último: ' . e(fecha($ultimoRespaldo['fecha'], true)) : 'Sin respaldos todavía' ?></span></span></a></li>
    <li><a class="acceso" href="<?= e(url('admin/bitacora')) ?>"><span class="acceso-ico"><?= icono('documento', '', 26) ?></span><span class="acceso-texto"><strong>Bitácora de actividad</strong><span>Quién hizo qué y cuándo.</span></span></a></li>
</ul>

<div class="paneles-2">
    <section class="panel-datos">
        <h2>Usuarios por perfil</h2>
        <ul class="lista-simple">
            <?php foreach ($roles as $clave => $texto): ?>
                <li><?= e($texto) ?>: <strong><?= (int)($porRol[$clave] ?? 0) ?></strong></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel-datos">
        <h2>Actividad reciente</h2>
        <?php if (!$actividad): ?>
            <p class="vacio">Sin actividad registrada.</p>
        <?php else: ?>
            <ol class="actividad">
                <?php foreach ($actividad as $a): ?>
                    <li><time datetime="<?= e((string)$a['fecha']) ?>"><?= e(fecha($a['fecha'], true)) ?></time>
                        <span><?= bitacora_frase($a) ?></span></li>
                <?php endforeach; ?>
            </ol>
            <p class="actividad-mas"><a href="<?= e(url('admin/bitacora')) ?>">Ver toda la bitácora &rarr;</a></p>
        <?php endif; ?>
    </section>
</div>
