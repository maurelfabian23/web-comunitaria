<?php
/** @var array $def @var int $id @var array $campos @var array $valores @var array $errores @var string $tituloFormulario @var string $accion @var string $cancelar */
?>
<h1><?= e($tituloFormulario) ?></h1>

<form method="post" action="<?= e($accion) ?>" class="formulario">
    <?= Csrf::campo() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">Revisa los campos marcados: hay datos que corregir.</div>
    <?php endif; ?>

    <?php include ROOT . '/core/views/crud/_campos.php'; ?>

    <div class="acciones">
        <button class="btn" type="submit">Guardar</button>
        <a class="btn btn-claro" href="<?= e($cancelar) ?>">Cancelar</a>
    </div>
</form>
