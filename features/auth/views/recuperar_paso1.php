<?php /** @var ?string $error @var array $valores */ ?>
<section class="tarjeta-centrada">
    <h1>Recuperar mi clave</h1>
    <p>Paso 1 de 2. Escribe tu cédula y el correo con el que te registraste.</p>

    <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/recuperarVerificar')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <?php
        $campos = [
            'cedula' => ['etiqueta' => 'Cédula', 'tipo' => 'cedula', 'requerido' => true, 'max' => 15],
            'correo' => ['etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'requerido' => true, 'max' => 100, 'autocomplete' => 'email'],
        ];
        $errores = [];
        include ROOT . '/core/views/crud/_campos.php';
        ?>
        <button class="btn btn-bloque" type="submit">Continuar</button>
    </form>

    <p class="enlaces-secundarios"><a href="<?= e(url('auth/login')) ?>">Volver a ingresar</a></p>
    <p class="ayuda">¿No recuerdas tus datos? Un administrador puede restablecer tu clave.</p>
</section>
