<?php
/**
 * Estadísticas públicas del censo. Solo cifras agregadas: nunca nombres, direcciones ni teléfonos.
 * @var array $totales @var array $viviendas @var array $documentacion @var array $etiquetasDoc
 * @var array $edades @var array $etiquetasEdad @var array $sexos @var int $personasCensadas
 */
$familias = (int)$totales['familias'];
$habitantes = (int)$totales['habitantes'];
$totalEdades = array_sum($edades);
$totalSexos = array_sum($sexos);
$nf = static fn($n) => number_format((int)$n, 0, ',', '.');
$pct = static fn($parte, $todo) => $todo > 0 ? round($parte * 100 / $todo) : 0;
$pl = static fn($n, $singular, $plural) => ((int)$n === 1 ? $singular : $plural);
?>
<div class="encabezado-pagina"><h1>Estadísticas de la comunidad</h1></div>
<p>Resumen del censo poblacional de la urbanización. Son cifras generales: no se publican datos personales de ninguna familia.</p>

<?php if ($familias === 0): ?>
    <p class="vacio">El censo todavía está en proceso de carga. Pronto verás aquí las cifras de la comunidad.</p>
<?php else: ?>
    <ul class="cifras">
        <li class="cifra"><span class="cifra-ico"><?= icono('casa', '', 26) ?></span><div><span class="cifra-numero"><?= $nf($familias) ?></span><span class="cifra-texto"><?= $pl($familias, 'familia registrada', 'familias registradas') ?></span></div></li>
        <li class="cifra"><span class="cifra-ico"><?= icono('personas', '', 26) ?></span><div><span class="cifra-numero"><?= $nf($habitantes) ?></span><span class="cifra-texto"><?= $pl($habitantes, 'habitante', 'habitantes') ?></span></div></li>
    </ul>

    <section class="panel-datos">
        <h2>Por tipo de vivienda</h2>
        <ul class="barras barras--azul">
            <?php foreach ($viviendas as $v): ?>
                <li>
                    <label for="viv_<?= e($v['tipoVivienda']) ?>">
                        <?= e($v['tipoVivienda'] === 'Tetra' ? 'Tetras' : 'Edificios') ?>:
                        <strong><?= $nf($v['familias']) ?></strong> <?= $pl($v['familias'], 'familia', 'familias') ?>, <strong><?= $nf($v['habitantes']) ?></strong> <?= $pl($v['habitantes'], 'habitante', 'habitantes') ?>
                    </label>
                    <progress id="viv_<?= e($v['tipoVivienda']) ?>" value="<?= (int)$v['familias'] ?>" max="<?= $familias ?>"><?= $pct($v['familias'], $familias) ?>%</progress>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel-datos">
        <h2>Situación del documento de propiedad</h2>
        <ul class="barras">
            <?php foreach ($documentacion as $d): ?>
                <li>
                    <label for="doc_<?= e($d['situacionDocumental']) ?>">
                        <?= e($etiquetasDoc[$d['situacionDocumental']] ?? $d['situacionDocumental']) ?>:
                        <strong><?= $nf($d['familias']) ?></strong> <?= $pl($d['familias'], 'familia', 'familias') ?> (<?= $pct($d['familias'], $familias) ?>%)
                    </label>
                    <progress id="doc_<?= e($d['situacionDocumental']) ?>" value="<?= (int)$d['familias'] ?>" max="<?= $familias ?>"></progress>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel-datos">
        <h2>Habitantes por edad</h2>
        <?php if ($totalEdades === 0): ?>
            <p class="vacio">Aún no hay personas registradas con su fecha de nacimiento.</p>
        <?php else: ?>
            <ul class="barras barras--medio">
                <?php foreach ($etiquetasEdad as $clave => $texto): ?>
                    <li>
                        <label for="edad_<?= e($clave) ?>">
                            <?= e($texto) ?>: <strong><?= $nf($edades[$clave]) ?></strong> (<?= $pct($edades[$clave], $totalEdades) ?>%)
                        </label>
                        <progress id="edad_<?= e($clave) ?>" value="<?= (int)$edades[$clave] ?>" max="<?= $totalEdades ?>"></progress>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($totalSexos > 0): ?>
                <p>
                    Mujeres: <strong><?= $pct($sexos['Femenino'] ?? 0, $totalSexos) ?>%</strong> ·
                    Hombres: <strong><?= $pct($sexos['Masculino'] ?? 0, $totalSexos) ?>%</strong>
                </p>
            <?php endif; ?>
            <p class="ayuda">
                Calculado con las <?= $nf($personasCensadas) ?> personas registradas hasta ahora
                (<?= $pct($personasCensadas, $habitantes) ?>% de los habitantes). Las cifras mejoran a medida que avanza el censo.
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>
