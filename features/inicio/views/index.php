<?php /** @var array $totales @var array $noticias @var array $accesos @var Usuario $usuario */ ?>
<section class="portada">
    <div class="portada-contenido">
        <h1><?= e((string)config('app.nombre')) ?></h1>
        <p class="portada-ubicacion"><?= e((string)config('app.ubicacion')) ?></p>
        <p class="portada-texto">El lugar donde guardamos y consultamos la memoria, los datos y las noticias de nuestra comunidad.</p>

        <form class="busqueda busqueda-portada" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
            <?= campo_ruta('busqueda/index') ?>
            <label class="solo-lectores" for="q">Buscar en el sitio</label>
            <input id="q" type="search" name="q" placeholder="¿Qué estás buscando?" maxlength="100" minlength="2" required>
            <button class="btn btn-secundario" type="submit"><?= icono('buscar') ?> Buscar</button>
        </form>
    </div>
    <img class="portada-logo" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="150" height="150">
</section>

<?php if ((int)$totales['familias'] > 0): ?>
    <ul class="cifras">
        <li class="cifra">
            <span class="cifra-ico"><?= icono('casa', '', 26) ?></span>
            <div><span class="cifra-numero"><?= number_format((int)$totales['familias'], 0, ',', '.') ?></span><span class="cifra-texto">familias</span></div>
        </li>
        <li class="cifra">
            <span class="cifra-ico"><?= icono('personas', '', 26) ?></span>
            <div><span class="cifra-numero"><?= number_format((int)$totales['habitantes'], 0, ',', '.') ?></span><span class="cifra-texto">habitantes</span></div>
        </li>
    </ul>
<?php endif; ?>

<h2>¿Qué quieres consultar?</h2>
<ul class="accesos">
    <?php foreach ($accesos as [$ruta, $titulo, $texto, $icono]): ?>
        <li>
            <a class="acceso" href="<?= e(url($ruta)) ?>">
                <span class="acceso-ico"><?= icono($icono, '', 26) ?></span>
                <span class="acceso-texto"><strong><?= e($titulo) ?></strong><span><?= e($texto) ?></span></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($noticias): ?>
    <section>
        <div class="encabezado-pagina">
            <h2>Últimas noticias</h2>
            <a class="btn btn-claro" href="<?= e(url('noticias/index')) ?>">Ver todas</a>
        </div>
        <ul class="tarjetas">
            <?php foreach ($noticias as $n): ?>
                <li class="tarjeta tarjeta--<?= $n['tipo'] === 'Comunicado' ? 'alerta' : 'info' ?>">
                    <a href="<?= e(url('noticias/ver', ['id' => $n['idNoticia']])) ?>">
                        <h3><?= e($n['titulo']) ?></h3>
                        <p class="insignias"><span class="insignia"><?= e($n['tipo']) ?></span></p>
                        <p class="tarjeta-extracto"><?= e(texto_corto($n['contenido'], 120)) ?></p>
                        <p class="tarjeta-fecha"><?= e(fecha($n['fechaPublicacion'])) ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($usuario->esVisitante()): ?>
    <section class="invitacion">
        <h2>¿Eres vecino de la urbanización?</h2>
        <p>Crea tu cuenta gratis para ver los documentos reservados a los vecinos registrados.</p>
        <a class="btn btn-secundario" href="<?= e(url('auth/registro')) ?>">Crear mi cuenta</a>
    </section>
<?php endif; ?>
