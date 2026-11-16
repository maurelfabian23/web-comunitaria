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

<ul class="cifras">
    <li class="cifra"><span class="cifra-numero"><?= (int)$totalUsuarios ?></span><span class="cifra-texto">usuarios registrados</span></li>
    <li class="cifra"><span class="cifra-numero"><?= $familias ?></span><span class="cifra-texto">familias en el censo</span></li>
    <li class="cifra"><span class="cifra-numero"><?= $documentos ?></span><span class="cifra-texto">documentos</span></li>
</ul>

<ul class="accesos">
    <li><a class="acceso" href="<?= e(url('admin/usuarios')) ?>"><strong>Usuarios y perfiles</strong><span>Asignar voceros, activar o desactivar cuentas, restablecer claves.</span></a></li>
    <li><a class="acceso" href="<?= e(url('admin/respaldos')) ?>"><strong>Respaldos</strong><span>
        <?= $ultimoRespaldo ? 'Último: ' . e(fecha($ultimoRespaldo['fecha'], true)) : 'Sin respaldos todavía' ?></span></a></li>
    <li><a class="acceso" href="<?= e(url('admin/bitacora')) ?>"><strong>Bitácora de actividad</strong><span>Quién hizo qué y cuándo.</span></a></li>
</ul>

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
        <ul class="lista-simple">
            <?php foreach ($actividad as $a): ?>
                <li><small><?= e(fecha($a['fecha'], true)) ?></small> — <strong><?= e($a['usuario'] ?? 'Visitante') ?></strong>:
                    <?= e($a['accion']) ?><?= $a['entidad'] ? ' · ' . e($a['entidad']) : '' ?><?= $a['detalle'] ? ' (' . e(texto_corto($a['detalle'], 60)) . ')' : '' ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
