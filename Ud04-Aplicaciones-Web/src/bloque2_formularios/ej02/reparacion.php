<?php
declare(strict_types=1);

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function campoTexto(array $fuente, string $clave, string $defecto = ''): string
{
    if (!isset($fuente[$clave]) || !is_string($fuente[$clave])) {
        return $defecto;
    }
    return $fuente[$clave];
}

$equiposPermitidos = [
    'portatil' => 'Portátil',
    'sobremesa' => 'Sobremesa',
    'impresora' => 'Impresora',
];

$urgenciasPermitidas = [
    'normal' => 'Normal',
    'urgente' => 'Urgente',
];

$equipo = '';
$averia = '';
$urgencia = '';
$errores = [];
$valido = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipoRecibido = campoTexto($_POST, 'equipo');
    $averia = trim(campoTexto($_POST, 'averia'));
    $urgenciaRecibida = campoTexto($_POST, 'urgencia');

    // Validación de equipo
    if ($equipoRecibido === '') {
        $errores['equipo'] = 'Debes seleccionar un equipo.';
    } elseif (!array_key_exists($equipoRecibido, $equiposPermitidos)) {
        $errores['equipo'] = 'El equipo seleccionado no es válido.';
    } else {
        $equipo = $equipoRecibido;
    }

    // Validación de avería
    $longitudAveria = mb_strlen($averia, 'UTF-8');
    if ($averia === '') {
        $errores['averia'] = 'La descripción de la avería es obligatoria.';
    } elseif ($longitudAveria < 15 || $longitudAveria > 500) {
        $errores['averia'] = 'La descripción debe tener entre 15 y 500 caracteres.';
    }

    // Validación de urgencia
    if ($urgenciaRecibida === '') {
        $errores['urgencia'] = 'Debes indicar el nivel de urgencia.';
    } elseif (!array_key_exists($urgenciaRecibida, $urgenciasPermitidas)) {
        $errores['urgencia'] = 'El nivel de urgencia seleccionado no es válido.';
    } else {
        $urgencia = $urgenciaRecibida;
    }

    if (empty($errores)) {
        $valido = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ejercicio 2 - Solicitud de reparación</title>
</head>
<body>
    <h1>Solicitud de reparación de equipos</h1>

    <?php if ($valido): ?>
        <section>
            <h2>Solicitud comprobada</h2>
            <ul>
                <li><strong>Equipo:</strong> <?= e($equiposPermitidos[$equipo]) ?></li>
                <li><strong>Avería:</strong> <?= nl2br(e($averia)) ?></li>
                <li><strong>Urgencia:</strong> <?= e($urgenciasPermitidas[$urgencia]) ?></li>
            </ul>
            <p><em>Aviso: No se ha guardado ni enviado la solicitud de reparación.</em></p>
        </section>
    <?php endif; ?>

    <form method="post" action="">
        <div>
            <label for="equipo">Equipo:</label><br>
            <select id="equipo" name="equipo" required>
                <option value="">Selecciona un equipo</option>
                <?php foreach ($equiposPermitidos as $valor => $etiqueta): ?>
                    <option value="<?= e($valor) ?>" <?= $equipo === $valor ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['equipo'])): ?>
                <p><?= e($errores['equipo']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="averia">Avería:</label><br>
            <textarea id="averia" name="averia" rows="5" cols="50" required minlength="15" maxlength="500"><?= e($averia) ?></textarea>
            <?php if (isset($errores['averia'])): ?>
                <p><?= e($errores['averia']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <fieldset>
                <legend>Urgencia:</legend>
                <?php foreach ($urgenciasPermitidas as $valor => $etiqueta): ?>
                    <label>
                        <input type="radio" name="urgencia" value="<?= e($valor) ?>" <?= $urgencia === $valor ? 'checked' : '' ?> required>
                        <?= e($etiqueta) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <?php if (isset($errores['urgencia'])): ?>
                <p><?= e($errores['urgencia']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <button type="submit">Comprobar solicitud</button>
        </div>
    </form>
</body>
</html>
