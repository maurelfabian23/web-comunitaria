<?php
/** @var array $def @var int $id @var array $campos @var array $valores @var array $errores @var string $tituloFormulario @var string $accion @var string $cancelar */
?>
<h1><?= e($tituloFormulario) ?></h1>

<form method="post" action="<?= e($accion) ?>" class="formulario formulario--ancho">
    <?= Csrf::campo() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">Revisa los campos marcados: hay datos que corregir.</div>
    <?php endif; ?>

    <div class="campos-2">
        <?php include ROOT . '/core/views/crud/_campos.php'; ?>
    </div>

    <div class="acciones">
        <button class="btn" type="submit"><?= icono('ok') ?> Guardar</button>
        <a class="btn btn-claro" href="<?= e($cancelar) ?>">Cancelar</a>
    </div>
</form>
