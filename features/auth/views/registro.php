<?php
/** @var array $valores @var array $errores */
$campos = [
    'nombre' => ['etiqueta' => 'Nombre y apellido', 'tipo' => 'text', 'formato' => 'nombre', 'palabras' => 2, 'requerido' => true, 'max' => 100, 'autocomplete' => 'name',
                 'ayuda' => 'Se escribe con mayúscula inicial automáticamente. Ejemplo: María Pérez.'],
    'cedula' => ['etiqueta' => 'Cédula de identidad', 'tipo' => 'cedula', 'requerido' => true, 'max' => 15,
                 'ayuda' => 'Elige V (venezolano) o E (extranjero) y escribe solo números. Ejemplo: 12345678'],
    'correo' => ['etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'requerido' => true, 'max' => 100, 'autocomplete' => 'email'],
    'clave' => ['etiqueta' => 'Clave', 'tipo' => 'password', 'requerido' => true, 'max' => 72, 'autocomplete' => 'new-password',
                'ayuda' => 'Mínimo ' . (int)config('seguridad.clave_min', 8) . ' caracteres.'],
    'clave2' => ['etiqueta' => 'Repite la clave', 'tipo' => 'password', 'requerido' => true, 'max' => 72, 'autocomplete' => 'new-password'],
    'preguntaSeguridad' => ['etiqueta' => 'Pregunta de seguridad', 'tipo' => 'select', 'requerido' => true,
                            'opciones' => array_combine(AuthService::PREGUNTAS, AuthService::PREGUNTAS)],
    'respuestaSeguridad' => ['etiqueta' => 'Respuesta de seguridad', 'tipo' => 'text', 'requerido' => true, 'max' => 100,
                             'ayuda' => 'Te servirá para recuperar tu clave si la olvidas. No distingue mayúsculas ni acentos.'],
];
?>
<section class="tarjeta-centrada">
    <h1>Crear cuenta</h1>
    <p>Con una cuenta podrás ver los documentos reservados a vecinos registrados. Tus datos no se publican.</p>

    <?php if ($errores): ?><div class="aviso aviso-error" role="alert">Revisa los campos marcados.</div><?php endif; ?>

    <form method="post" action="<?= e(url('auth/registrar')) ?>" class="formulario">
        <?= Csrf::campo() ?>
        <div class="trampa" aria-hidden="true">
            <label for="sitio_web">No llenes este campo</label>
            <input id="sitio_web" name="sitio_web" type="text" tabindex="-1" autocomplete="off">
        </div>
        <?php
        $todos = $campos;
        $grupos = [
            'Tus datos'             => ['nombre', 'cedula', 'correo'],
            'Tu acceso'             => ['clave', 'clave2'],
            'Si olvidas tu clave'   => ['preguntaSeguridad', 'respuestaSeguridad'],
        ];
        foreach ($grupos as $titulo => $claves):
            $campos = array_intersect_key($todos, array_flip($claves)); ?>
            <fieldset class="grupo-campos">
                <legend><?= e($titulo) ?></legend>
                <?php include ROOT . '/core/views/crud/_campos.php'; ?>
            </fieldset>
        <?php endforeach; ?>
        <button class="btn btn-bloque" type="submit">Crear mi cuenta</button>
    </form>

    <p class="enlaces-secundarios">¿Ya tienes cuenta? <a href="<?= e(url('auth/login')) ?>">Ingresar</a></p>
</section>
