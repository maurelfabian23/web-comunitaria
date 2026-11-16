<?php
/** @var array $items @var int $total @var string $q @var string $rolFiltro @var array $roles @var int $pagina @var int $porPagina @var Usuario $usuario */
?>
<p class="migas"><a href="<?= e(url('admin/index')) ?>">&larr; Administración</a></p>
<h1>Usuarios</h1>
<p>El registro es abierto: toda cuenta nueva comienza como <strong>Consultor</strong>. Aquí asignas a los voceros comunales.</p>

<form class="busqueda" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
    <?= campo_ruta('admin/usuarios') ?>
    <label class="solo-lectores" for="q">Buscar</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, cédula o correo…" maxlength="100">
    <label class="solo-lectores" for="rol">Perfil</label>
    <select id="rol" name="rol">
        <option value="">Todos los perfiles</option>
        <?php foreach ($roles as $clave => $texto): ?>
            <option value="<?= e($clave) ?>"<?= $rolFiltro === $clave ? ' selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Buscar</button>
</form>

<?php if (!$items): ?>
    <p class="vacio">No se encontraron usuarios.</p>
<?php else: ?>
    <p class="conteo"><?= (int)$total ?> usuario<?= $total === 1 ? '' : 's' ?></p>
    <ul class="tarjetas">
        <?php foreach ($items as $u):
            $esYo = (int)$u['idUsuario'] === $usuario->id(); ?>
            <li class="tarjeta tarjeta-fija">
                <h2><?= e($u['nombre']) ?><?= $esYo ? ' (tú)' : '' ?></h2>
                <p class="insignias">
                    <span class="insignia"><?= e($roles[$u['rol']] ?? $u['rol']) ?></span>
                    <?php if ((int)$u['activo'] !== 1): ?><span class="insignia insignia-alerta">Desactivada</span><?php endif; ?>
                </p>
                <p class="tarjeta-linea"><?= e($u['cedula']) ?> · <?= e($u['correo']) ?></p>
                <p class="tarjeta-fecha">Registrado el <?= e(fecha($u['fechaRegistro'])) ?></p>

                <?php if (!$esYo): ?>
                    <form method="post" action="<?= e(url('admin/usuarioRol')) ?>" class="formulario-en-linea">
                        <?= Csrf::campo() ?>
                        <input type="hidden" name="id" value="<?= (int)$u['idUsuario'] ?>">
                        <label class="solo-lectores" for="rol_<?= (int)$u['idUsuario'] ?>">Perfil de <?= e($u['nombre']) ?></label>
                        <select id="rol_<?= (int)$u['idUsuario'] ?>" name="rol">
                            <?php foreach ($roles as $clave => $texto): ?>
                                <option value="<?= e($clave) ?>"<?= $u['rol'] === $clave ? ' selected' : '' ?>><?= e($texto) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-secundario" type="submit">Cambiar perfil</button>
                    </form>
                    <div class="acciones">
                        <form method="post" action="<?= e(url('admin/usuarioEstado')) ?>" class="form-en-linea"
                              data-confirmar="<?= (int)$u['activo'] === 1 ? '¿Desactivar la cuenta de ' . e($u['nombre']) . '? No podrá ingresar.' : '¿Activar la cuenta de ' . e($u['nombre']) . '?' ?>">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['idUsuario'] ?>">
                            <button class="btn btn-claro" type="submit"><?= (int)$u['activo'] === 1 ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                        <form method="post" action="<?= e(url('admin/usuarioClave')) ?>" class="form-en-linea"
                              data-confirmar="¿Generar una clave temporal para <?= e($u['nombre']) ?>? Su clave actual dejará de funcionar.">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['idUsuario'] ?>">
                            <button class="btn btn-claro" type="submit">Restablecer clave</button>
                        </form>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?= paginacion($total, $pagina, $porPagina, 'admin/usuarios', array_filter(['q' => $q, 'rol' => $rolFiltro], 'strlen')) ?>
<?php endif; ?>
