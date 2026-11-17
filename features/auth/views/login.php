<?php /** @var string $identificador @var ?string $error */ ?>
<section class="tarjeta-centrada">
    <h1>Ingresar</h1>
    <p>Ingresa con tu cédula o tu correo. No necesitas cuenta para consultar la información pública del sitio.</p>

    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/entrar')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <div class="campo">
            <label for="identificador">Cédula o correo</label>
            <input id="identificador" name="identificador" type="text" value="<?= e($identificador) ?>"
                   autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="100" autofocus
                   placeholder="12345678 o nombre@correo.com" data-formato="identificador">
        </div>
        <div class="campo">
            <label for="clave">Clave</label>
            <input id="clave" name="clave" type="password" autocomplete="current-password" required maxlength="72">
        </div>
        <button class="btn btn-bloque" type="submit">Ingresar</button>
    </form>

    <p class="enlaces-secundarios">
        <a href="<?= e(url('auth/recuperar')) ?>">Olvidé mi clave</a> ·
        <a href="<?= e(url('auth/registro')) ?>">Crear una cuenta</a>
    </p>
</section>
