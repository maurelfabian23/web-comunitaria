<?php /** @var Usuario $usuario @var ?string $error */ ?>
<h1>Mi cuenta</h1>

<dl class="datos">
    <div class="dato"><dt>Nombre</dt><dd><?= e($usuario->nombre()) ?></dd></div>
    <div class="dato"><dt>Correo</dt><dd><?= e($usuario->correo()) ?></dd></div>
    <div class="dato"><dt>Perfil</dt><dd><?= e($usuario->etiquetaRol()) ?></dd></div>
</dl>

<section class="tarjeta-centrada">
    <h2>Cambiar mi clave</h2>
    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/cambiarClave')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <div class="campo">
            <label for="actual">Clave actual</label>
            <input id="actual" name="actual" type="password" required maxlength="72" autocomplete="current-password">
        </div>
        <div class="campo">
            <label for="clave">Clave nueva</label>
            <input id="clave" name="clave" type="password" required maxlength="72" autocomplete="new-password">
        </div>
        <div class="campo">
            <label for="clave2">Repite la clave nueva</label>
            <input id="clave2" name="clave2" type="password" required maxlength="72" autocomplete="new-password">
        </div>
        <button class="btn" type="submit">Guardar clave nueva</button>
    </form>
</section>
