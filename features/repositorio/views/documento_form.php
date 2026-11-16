<?php /** @var array $campos @var array $valores @var array $errores @var int $limite */ ?>
<p class="migas"><a href="<?= e(url('repositorio/index')) ?>">&larr; Documentos</a></p>
<h1>Subir documento</h1>

<form method="post" action="<?= e(url('repositorio/documentoGuardar')) ?>" class="formulario" enctype="multipart/form-data">
    <?= Csrf::campo() ?>

    <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">Revisa los campos marcados. Si ya habías elegido un archivo, vuelve a seleccionarlo.</div>
    <?php endif; ?>

    <?php include ROOT . '/core/views/crud/_campos.php'; ?>

    <div class="campo<?= isset($errores['archivo']) ? ' campo-error' : '' ?>">
        <label for="archivo">Archivo <span class="req" title="Obligatorio">*</span></label>
        <input id="archivo" name="archivo" type="file" required aria-describedby="ayuda_archivo"
               accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.jpg,.jpeg,.png">
        <p class="ayuda" id="ayuda_archivo">PDF, Word, Excel, TXT, JPG o PNG. Máximo <?= e(bytes_legibles($limite)) ?>.</p>
        <?php if (isset($errores['archivo'])): ?><p class="error-texto"><?= e($errores['archivo']) ?></p><?php endif; ?>
    </div>

    <div class="campo campo-casilla">
        <input id="publico" name="publico" type="checkbox" value="1" <?= (!$valores || isset($valores['publico'])) ? 'checked' : '' ?>>
        <label for="publico">Visible para todos (si lo desmarcas, solo lo verán los usuarios registrados)</label>
    </div>

    <div class="acciones">
        <button class="btn" type="submit">Subir documento</button>
        <a class="btn btn-claro" href="<?= e(url('repositorio/index')) ?>">Cancelar</a>
    </div>
</form>
