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
    $formato = $tipo === 'text' ? ($c['formato'] ?? null) : null;
    // Atributos que repiten en el navegador las reglas de core/Formato.php (el servidor siempre vuelve a validar).
    $extra = '';
    if ($formato === 'nombre') {
        $extra = ' data-formato="nombre" autocapitalize="words" pattern="[A-Za-zÀ-ÖØ-öø-ÿ\' \-]+" title="Solo letras, sin números ni símbolos"';
    } elseif ($formato === 'titulo') {
        $extra = ' data-formato="titulo" autocapitalize="words"';
    } elseif ($formato === 'codigo') {
        $extra = ' data-formato="codigo" autocapitalize="characters" pattern="[A-Za-z0-9À-ÖØ-öø-ÿ \-\/.]+" title="Solo letras, números y guiones"';
    } elseif ($tipo === 'tel') {
        $extra = ' data-formato="telefono" inputmode="tel" pattern="[0-9+ \(\)\-]{10,18}" placeholder="0414-1234567" title="11 dígitos, por ejemplo 0414-1234567"';
    } elseif ($tipo === 'email') {
        $extra = ' data-formato="correo" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="nombre@correo.com"';
    }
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

        <?php elseif ($tipo === 'cedula'):
            // Selector V/E + solo números. Acepta el valor guardado ("V-12345678") o lo que se envió.
            $guardado = (string)$valor;
            $letra = strtoupper((string)($valores[$nombre . '_tipo'] ?? ''));
            if (preg_match('/^([VE])-?(\d+)$/i', $guardado, $m)) {
                $letra = strtoupper($m[1]);
                $guardado = $m[2];
            }
            $letra = $letra === 'E' ? 'E' : 'V'; ?>
            <div class="campo-cedula">
                <select name="<?= e($nombre) ?>_tipo" aria-label="Nacionalidad: V venezolano, E extranjero">
                    <option value="V"<?= $letra === 'V' ? ' selected' : '' ?>>V</option>
                    <option value="E"<?= $letra === 'E' ? ' selected' : '' ?>>E</option>
                </select>
                <input id="<?= e($idCampo) ?>" name="<?= e($nombre) ?>" type="text" value="<?= e($guardado) ?>"
                       data-formato="cedula" inputmode="numeric" pattern="[0-9]{5,9}" maxlength="9" placeholder="12345678"
                       title="Solo números, de 5 a 9 dígitos"<?php if (!empty($c['autocomplete'])): ?> autocomplete="<?= e($c['autocomplete']) ?>"<?php endif; ?><?= $attrs ?>>
            </div>

        <?php else: ?>
            <input id="<?= e($idCampo) ?>" name="<?= e($nombre) ?>" type="<?= e($tiposInput[$tipo] ?? 'text') ?>"
                   value="<?= e($valor) ?>"
                   <?php if ($tipo === 'number'): ?>inputmode="numeric" min="<?= e($c['min'] ?? '') ?>" max="<?= e($c['max'] ?? '') ?>"<?php endif; ?>
                   <?php if ($tipo === 'date'): ?>max="<?= !empty($c['noFuturo']) ? e(date('Y-m-d')) : '' ?>"<?php endif; ?>
                   <?php if (in_array($tipo, ['text', 'tel', 'email', 'password'], true)): ?>maxlength="<?= (int)($c['max'] ?? 255) ?>"<?php endif; ?>
                   <?php if (!empty($c['autocomplete'])): ?>autocomplete="<?= e($c['autocomplete']) ?>"<?php endif; ?>
                   <?= $extra . $attrs ?>>
        <?php endif; ?>

        <?php if ($ayuda): ?><p class="ayuda" id="ayuda_<?= e($nombre) ?>"><?= e($ayuda) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-texto" id="error_<?= e($nombre) ?>"><?= icono('alerta', '', 18) ?><span><?= e($error) ?></span></p><?php endif; ?>
    </div>
<?php endforeach; ?>
