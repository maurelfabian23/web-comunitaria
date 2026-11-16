<?php /** @var ?string $error @var array $valores */ ?>
<section class="tarjeta-centrada">
    <h1>Recuperar mi clave</h1>
    <p>Paso 1 de 2. Escribe tu cédula y el correo con el que te registraste.</p>

    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/recuperarVerificar')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <div class="campo">
            <label for="cedula">Cédula</label>
            <input id="cedula" name="cedula" type="text" value="<?= e($valores['cedula'] ?? '') ?>" required maxlength="15" autofocus>
        </div>
        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input id="correo" name="correo" type="email" value="<?= e($valores['correo'] ?? '') ?>" required maxlength="100" autocomplete="email">
        </div>
        <button class="btn btn-bloque" type="submit">Continuar</button>
    </form>

    <p class="enlaces-secundarios"><a href="<?= e(url('auth/login')) ?>">Volver a ingresar</a></p>
    <p class="ayuda">¿No recuerdas tus datos? Un administrador puede restablecer tu clave.</p>
</section>
