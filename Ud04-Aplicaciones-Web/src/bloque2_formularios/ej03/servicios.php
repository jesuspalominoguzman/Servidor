<?php
declare(strict_types=1);

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$catalogo = [
    'limpieza'  => ['nombre' => 'Limpieza interna',        'precio' => 20],
    'sistema'   => ['nombre' => 'Instalación del sistema', 'precio' => 35],
    'copia'     => ['nombre' => 'Copia de seguridad',      'precio' => 25],
    'seguridad' => ['nombre' => 'Revisión de seguridad',   'precio' => 15],
];

$serviciosSeleccionados = [];
$acepta = false;
$errores = [];
$valido = false;
$total = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validación de servicios[]
    if (!isset($_POST['servicios'])) {
        $errores['servicios'] = 'Debes elegir al menos un servicio.';
    } elseif (!is_array($_POST['servicios'])) {
        $errores['servicios'] = 'El formato de los servicios enviados no es válido.';
    } else {
        $hayInvalido = false;
        $validos = [];

        foreach ($_POST['servicios'] as $item) {
            if (!is_string($item) || !array_key_exists($item, $catalogo)) {
                $hayInvalido = true;
            } else {
                $validos[] = $item;
            }
        }

        // Conservamos solo las selecciones válidas y sin duplicados
        $serviciosSeleccionados = array_values(array_unique($validos));

        if ($hayInvalido) {
            $errores['servicios'] = 'Se ha detectado un servicio no permitido. Envío rechazado.';
        } elseif (empty($serviciosSeleccionados)) {
            $errores['servicios'] = 'Debes elegir al menos un servicio.';
        }
    }

    // Validación de acepta (solo valor exacto '1')
    if (isset($_POST['acepta']) && is_string($_POST['acepta']) && $_POST['acepta'] === '1') {
        $acepta = true;
    } else {
        $errores['acepta'] = 'Es obligatorio aceptar las condiciones de la solicitud.';
    }

    if (empty($errores)) {
        $valido = true;
        foreach ($serviciosSeleccionados as $clave) {
            $total += $catalogo[$clave]['precio'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ejercicio 3 - Configura tus servicios</title>
</head>
<body>
    <h1>Configura tus servicios informáticos</h1>

    <?php if ($valido): ?>
        <section>
            <h2>Resumen de servicios seleccionados</h2>
            <ul>
                <?php foreach ($serviciosSeleccionados as $clave): ?>
                    <li>
                        <?= e($catalogo[$clave]['nombre']) ?>:
                        <?= e((string) $catalogo[$clave]['precio']) ?> €
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><strong>Total: <?= e((string) $total) ?> €</strong></p>
            <p><em>Aviso: No se ha realizado ninguna contratación real.</em></p>
        </section>
    <?php endif; ?>

    <form method="post" action="">
        <fieldset>
            <legend>Elige los servicios:</legend>
            <?php foreach ($catalogo as $clave => $datos): ?>
                <div>
                    <label>
                        <input
                            type="checkbox"
                            name="servicios[]"
                            value="<?= e($clave) ?>"
                            <?= in_array($clave, $serviciosSeleccionados, true) ? 'checked' : '' ?>
                        >
                        <?= e($datos['nombre']) ?> (<?= e((string) $datos['precio']) ?> €)
                    </label>
                </div>
            <?php endforeach; ?>
            <?php if (isset($errores['servicios'])): ?>
                <p><?= e($errores['servicios']) ?></p>
            <?php endif; ?>
        </fieldset>

        <div>
            <label>
                <input type="checkbox" name="acepta" value="1" <?= $acepta ? 'checked' : '' ?> required>
                He leído las condiciones de la solicitud
            </label>
            <?php if (isset($errores['acepta'])): ?>
                <p><?= e($errores['acepta']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <button type="submit">Calcular presupuesto</button>
        </div>
    </form>
</body>
</html>
