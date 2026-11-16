<?php /** @var string $pregunta @var ?string $error */ ?>
<section class="tarjeta-centrada">
    <h1>Recuperar mi clave</h1>
    <p>Paso 2 de 2. Responde tu pregunta de seguridad y elige una clave nueva.</p>

    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/recuperarRestablecer')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <div class="campo">
            <label for="respuesta"><?= e($pregunta) ?></label>
            <input id="respuesta" name="respuesta" type="text" required maxlength="100" autocomplete="off" autofocus>
        </div>
        <div class="campo">
            <label for="clave">Clave nueva</label>
            <input id="clave" name="clave" type="password" required maxlength="72" autocomplete="new-password">
            <p class="ayuda">Mínimo <?= (int)config('seguridad.clave_min', 8) ?> caracteres.</p>
        </div>
        <div class="campo">
            <label for="clave2">Repite la clave nueva</label>
            <input id="clave2" name="clave2" type="password" required maxlength="72" autocomplete="new-password">
        </div>
        <button class="btn btn-bloque" type="submit">Cambiar mi clave</button>
    </form>
</section>
