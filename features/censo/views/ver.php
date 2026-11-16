<?php
/** @var array $def @var array $familia @var array $personas @var array $condiciones */
$idCenso = (int)$familia['idCenso'];
$registradas = count($personas);
$declaradas = (int)$familia['cantidadMiembros'];
?>
<p class="migas"><a href="<?= e(url('censo/index')) ?>">&larr; Censo poblacional</a></p>

<article class="ficha">
    <h1><?= e($familia['nombreFamilia']) ?></h1>

    <dl class="datos">
        <div class="dato"><dt>Vivienda</dt>
            <dd><?= e($def['campos']['tipoVivienda']['opciones'][$familia['tipoVivienda']] ?? $familia['tipoVivienda']) ?>
                <?= e($familia['edificio']) ?>, apartamento/módulo <?= e($familia['apartamento']) ?></dd></div>
        <div class="dato"><dt>Miembros declarados</dt><dd><?= $declaradas ?></dd></div>
        <?php if (!empty($familia['telefonoContacto'])): ?>
            <div class="dato"><dt>Teléfono</dt><dd><?= e($familia['telefonoContacto']) ?></dd></div>
        <?php endif; ?>
        <?php if (!empty($familia['direccion'])): ?>
            <div class="dato"><dt>Punto de referencia</dt><dd><?= e($familia['direccion']) ?></dd></div>
        <?php endif; ?>
        <div class="dato"><dt>Documento de propiedad</dt>
            <dd><?= e($def['campos']['situacionDocumental']['opciones'][$familia['situacionDocumental']] ?? '') ?></dd></div>
        <?php if (!empty($familia['observaciones'])): ?>
            <div class="dato"><dt>Observaciones</dt><dd><?= parrafos($familia['observaciones']) ?></dd></div>
        <?php endif; ?>
        <div class="dato"><dt>Registrada el</dt><dd><?= e(fecha($familia['fechaRegistro'])) ?></dd></div>
    </dl>

    <div class="acciones">
        <a class="btn" href="<?= e(url('censo/editar', ['id' => $idCenso])) ?>">Editar familia</a>
        <form method="post" action="<?= e(url('censo/eliminar')) ?>" class="form-en-linea"
              data-confirmar="¿Eliminar a esta familia y TODAS sus personas del censo? Esta acción no se puede deshacer.">
            <?= Csrf::campo() ?>
            <input type="hidden" name="id" value="<?= $idCenso ?>">
            <button class="btn btn-alerta" type="submit">Eliminar familia</button>
        </form>
    </div>
</article>

<section class="ficha">
    <div class="encabezado-pagina">
        <h2>Personas (<?= $registradas ?> de <?= $declaradas ?>)</h2>
        <a class="btn btn-secundario" href="<?= e(url('censo/personaNueva', ['censo' => $idCenso])) ?>">+ Agregar persona</a>
    </div>

    <?php if ($registradas < $declaradas): ?>
        <div class="aviso aviso-alerta">Faltan <?= $declaradas - $registradas ?> persona(s) por registrar para completar esta familia.</div>
    <?php elseif ($registradas > $declaradas): ?>
        <div class="aviso aviso-alerta">Hay más personas registradas (<?= $registradas ?>) que miembros declarados (<?= $declaradas ?>). Actualiza la cantidad de miembros.</div>
    <?php endif; ?>

    <?php if (!$personas): ?>
        <p class="vacio">Todavía no se han registrado personas de esta familia.</p>
    <?php else: ?>
        <table class="tabla-responsive">
            <thead>
                <tr><th>Nombre</th><th>Edad</th><th>Sexo</th><th>Parentesco</th><th>Cédula</th><th>Condición</th><th><span class="solo-lectores">Acciones</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($personas as $p): ?>
                <tr>
                    <td data-label="Nombre"><?= e($p['nombre']) ?></td>
                    <td data-label="Edad"><?= (int)$p['edad'] ?> años</td>
                    <td data-label="Sexo"><?= e($p['sexo']) ?></td>
                    <td data-label="Parentesco"><?= e($p['parentesco']) ?></td>
                    <td data-label="Cédula"><?= e($p['cedula'] ?: '—') ?></td>
                    <td data-label="Condición"><?= e($condiciones[$p['condicionEspecial']] ?? $p['condicionEspecial']) ?></td>
                    <td class="celda-acciones">
                        <a class="btn btn-claro" href="<?= e(url('censo/personaEditar', ['id' => $p['idPersona']])) ?>">Editar</a>
                        <form method="post" action="<?= e(url('censo/personaEliminar')) ?>" class="form-en-linea"
                              data-confirmar="¿Eliminar a <?= e($p['nombre']) ?> del censo?">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['idPersona'] ?>">
                            <button class="btn btn-alerta" type="submit">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
