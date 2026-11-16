<?php
/**
 * Parcial: dibuja los campos de un formulario a partir de su definición.
 * Variables: $campos, $valores, $errores
 */
$tiposInput = ['text' => 'text', 'tel' => 'tel', 'email' => 'email', 'number' => 'number', 'date' => 'date', 'password' => 'password'];
foreach ($campos as $nombre => $c):
    $tipo = $c['tipo'] ?? 'text';
    $idCampo = 'campo_' . $nombre;
    $valor = array_key_exists($nombre, $valores) ? $valores[$nombre] : ($c['defecto'] ?? '');
    if ($tipo === 'password') {
        $valor = '';   // nunca se vuelve a mostrar una clave
    }
    $error = $errores[$nombre] ?? null;
    $ayuda = $c['ayuda'] ?? null;
    $describe = trim(($ayuda ? "ayuda_$nombre " : '') . ($error ? "error_$nombre" : ''));
    $ancho = $tipo === 'textarea' || !empty($c['ancho']) || ($tipo === 'text' && ($c['max'] ?? 0) >= 150);
    $attrs = ($error ? ' aria-invalid="true"' : '')
        . ($describe !== '' ? ' aria-describedby="' . e($describe) . '"' : '')
        . (!empty($c['requerido']) ? ' required' : '');
?>
    <div class="campo<?= $error ? ' campo-error' : '' ?><?= $ancho ? ' campo--ancho' : '' ?>">
        <label for="<?= e($idCampo) ?>">
            <?= e($c['etiqueta'] ?? $nombre) ?><?= !empty($c['requerido']) ? ' <span class="req" aria-hidden="true">*</span><span class="solo-lectores"> (obligatorio)</span>' : '' ?>
        </label>

        <?php if ($tipo === 'textarea'): ?>
            <textarea id="<?= e($idCampo) ?>" name="<?= e($nombre) ?>" rows="<?= (int)($c['filas'] ?? 6) ?>"
                      maxlength="<?= (int)($c['max'] ?? 20000) ?>"<?= $attrs ?>><?= e($valor) ?></textarea>

        <?php elseif ($tipo === 'select'): ?>
            <select id="<?= e($idCampo) ?>" name="<?= e($nombre) ?>"<?= $attrs ?>>
                <option value="">Seleccione…</option>
                <?php foreach ($c['opciones'] as $clave => $texto): ?>
                    <option value="<?= e($clave) ?>"<?= (string)$valor === (string)$clave ? ' selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>

        <?php else: ?>
            <input id="<?= e($idCampo) ?>" name="<?= e($nombre) ?>" type="<?= e($tiposInput[$tipo] ?? 'text') ?>"
                   value="<?= e($valor) ?>"
                   <?php if ($tipo === 'number'): ?>inputmode="numeric" min="<?= e($c['min'] ?? '') ?>" max="<?= e($c['max'] ?? '') ?>"<?php endif; ?>
                   <?php if ($tipo === 'date'): ?>max="<?= !empty($c['noFuturo']) ? e(date('Y-m-d')) : '' ?>"<?php endif; ?>
                   <?php if (in_array($tipo, ['text', 'tel', 'email', 'password'], true)): ?>maxlength="<?= (int)($c['max'] ?? 255) ?>"<?php endif; ?>
                   <?php if (!empty($c['autocomplete'])): ?>autocomplete="<?= e($c['autocomplete']) ?>"<?php endif; ?>
                   <?= $attrs ?>>
        <?php endif; ?>

        <?php if ($ayuda): ?><p class="ayuda" id="ayuda_<?= e($nombre) ?>"><?= e($ayuda) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-texto" id="error_<?= e($nombre) ?>"><?= icono('alerta', '', 18) ?><span><?= e($error) ?></span></p><?php endif; ?>
    </div>
<?php endforeach; ?>
