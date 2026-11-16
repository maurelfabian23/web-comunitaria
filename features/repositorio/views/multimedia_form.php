<?php /** @var array $campos @var array $valores @var array $errores @var int $limiteImagen @var int $limiteVideo */ ?>
<p class="migas"><a href="<?= e(url('repositorio/galeria')) ?>">&larr; Galería</a></p>
<h1>Agregar foto o video</h1>

<form method="post" action="<?= e(url('repositorio/multimediaGuardar')) ?>" class="formulario" enctype="multipart/form-data">
    <?= Csrf::campo() ?>

    <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">Revisa los campos marcados. Si ya habías elegido un archivo, vuelve a seleccionarlo.</div>
    <?php endif; ?>

    <?php include ROOT . '/core/views/crud/_campos.php'; ?>

    <div class="campo<?= isset($errores['archivo']) ? ' campo-error' : '' ?>">
        <label for="archivo">Foto o video <span class="req" title="Obligatorio">*</span></label>
        <input id="archivo" name="archivo" type="file" required aria-describedby="ayuda_archivo"
               accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
        <p class="ayuda" id="ayuda_archivo">
            Fotos JPG, PNG o WebP (hasta <?= e(bytes_legibles($limiteImagen)) ?>) y videos MP4 o WebM (hasta <?= e(bytes_legibles($limiteVideo)) ?>).
            Las fotos se reducen automáticamente y se les quita la ubicación GPS.
            Evita publicar fotos de menores sin autorización de sus representantes.
        </p>
        <?php if (isset($errores['archivo'])): ?><p class="error-texto"><?= e($errores['archivo']) ?></p><?php endif; ?>
    </div>

    <div class="acciones">
        <button class="btn" type="submit">Agregar a la galería</button>
        <a class="btn btn-claro" href="<?= e(url('repositorio/galeria')) ?>">Cancelar</a>
    </div>
</form>
