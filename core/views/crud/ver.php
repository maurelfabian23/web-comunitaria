<?php
/** @var array $def @var array $item @var bool $puedeGestionar */
$campos = $def['campos'];
$titulo = $def['tarjeta']['titulo'];
?>
<p class="migas"><a href="<?= e(url($feature . '/index')) ?>"><?= icono('volver', '', 18) ?>&nbsp;<?= e($def['plural']) ?></a></p>

<article class="ficha">
    <div class="ficha-cabecera">
        <h1><?= e($item[$titulo]) ?></h1>
        <?php if ($puedeGestionar): ?>
            <div class="acciones">
                <a class="btn" href="<?= e(url($feature . '/editar', ['id' => $item[$def['pk']]])) ?>"><?= icono('editar') ?> Editar</a>
                <form method="post" action="<?= e(url($feature . '/eliminar')) ?>" class="form-en-linea"
                      data-confirmar="¿Seguro que deseas eliminar este registro? Esta acción no se puede deshacer.">
                    <?= Csrf::campo() ?>
                    <input type="hidden" name="id" value="<?= (int)$item[$def['pk']] ?>">
                    <button class="btn btn-alerta" type="submit"><?= icono('borrar') ?> Eliminar</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <dl class="datos">
        <?php foreach ($campos as $nombre => $c):
            if ($nombre === $titulo) continue;
            $v = $item[$nombre] ?? null;
            if ($v === null || $v === '') continue;
            $tipo = $c['tipo'] ?? 'text'; ?>
            <div class="dato<?= $tipo === 'textarea' ? ' dato-ancho' : '' ?>">
                <dt><?= e($c['etiqueta'] ?? $nombre) ?></dt>
                <dd>
                    <?php if ($tipo === 'textarea'): ?>
                        <?= parrafos((string)$v) ?>
                    <?php elseif ($tipo === 'select'): ?>
                        <?= e($c['opciones'][$v] ?? $v) ?>
                    <?php elseif ($tipo === 'date'): ?>
                        <?= e(fecha($v)) ?>
                    <?php else: ?>
                        <?= e($v) ?>
                    <?php endif; ?>
                </dd>
            </div>
        <?php endforeach; ?>
        <?php if (!empty($def['fecha']) && !empty($item[$def['fecha']])): ?>
            <div class="dato"><dt>Fecha</dt><dd><?= e(fecha($item[$def['fecha']])) ?></dd></div>
        <?php endif; ?>
    </dl>
</article>
