<?php
/** @var array $familia @var int $id @var array $campos @var array $valores @var array $errores */
?>
<p class="migas"><a href="<?= e(url('censo/ver', ['id' => $familia['idCenso']])) ?>">&larr; <?= e($familia['nombreFamilia']) ?></a></p>
<h1><?= $id > 0 ? 'Editar persona' : 'Agregar persona' ?></h1>

<form method="post" action="<?= e(url('censo/personaGuardar')) ?>" class="formulario formulario--ancho">
    <?= Csrf::campo() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <input type="hidden" name="idCenso" value="<?= (int)$familia['idCenso'] ?>">

    <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">Revisa los campos marcados: hay datos que corregir.</div>
    <?php endif; ?>

    <div class="campos-2">
        <?php include ROOT . '/core/views/crud/_campos.php'; ?>
    </div>

    <div class="acciones">
        <button class="btn" type="submit">Guardar</button>
        <a class="btn btn-claro" href="<?= e(url('censo/ver', ['id' => $familia['idCenso']])) ?>">Cancelar</a>
    </div>
</form>
